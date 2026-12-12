<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Common;

use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Port\LoggerInterface;
use Svenbluege\Component\Eventgallery\Site\Library\Port\VisitorCookieInterface;
use Svenbluege\Component\Eventgallery\Site\Library\Port\VisitorStateInterface;

defined('ABSPATH') || exit;

/**
 * The state of a visitor on both platforms: one signed cookie, which holds the events he
 * unlocked and the owner of his cart (Common\VisitorStateCookie has the value,
 * decisions/visitor-state.md the reasons). The platform hands in the cookie, the secret, the
 * address and the bound (Port\VisitorCookieInterface); the rest is here.
 *
 * **How long it lasts: the browser session.** Three things end what a visitor carries:
 *
 * - **the browser**: the cookie has no expiry and is gone when the browser session ends;
 * - **a new password** of the event, for that event and for everybody: the proof in the value
 *   is the one of the old password. A new secret of the site ends every value;
 * - **a day nobody used it** (MAX_IDLE): for a value which no browser ends - copied out of a
 *   browser, of a browser which restores its sessions, of a phone which is never closed. The
 *   value is written anew while the visitor uses it - a page of an event he unlocked
 *   (renew()), his cart (cartOwner()) -, so who is looking is never asked again in the middle
 *   of his visit, however long it lasts.
 *
 * **It is sent only when the state changes**: an event was unlocked, the chooser of the event
 * access page got its events, a cart was made. A visitor who did neither gets no cookie - not
 * for a look at a locked event, not for a wrong password. The one other moment is the renewal:
 * the same state with a new moment, at most once in an hour (RENEWALS), on a page no cache
 * keeps. An answer which sends the cookie is kept out of every cache: a cache would hand the
 * cookie to the next visitor.
 *
 * **One cookie per answer.** A password of the event access page which opens several events
 * changes the state once per event and once more for the chooser. An answer carries the last
 * value alone: the cookie it set before is taken out of its headers again (withdraw()).
 *
 * **The attempts** at a form are not kept here: the cookie would have to be set for a visitor
 * who got a password wrong, and who guesses drops it. The limit rests on the table of the
 * attempts and the key of the address alone (Helper\AttemptLimit, originKey()).
 */
final class CookieVisitorState implements VisitorStateInterface
{
    /**
     * How long a value counts which nobody uses, in seconds: a day, from the last time the
     * visitor unlocked something, looked at an event he unlocked or used his cart. Not less -
     * the longest pause inside one visit is a night -, and not more - on a computer several
     * people use, the next day is somebody else.
     */
    public const MAX_IDLE = 86400;

    /**
     * The part of the bound after which a use writes the value anew: a twenty-fourth, an hour
     * of a day. A value ends between twenty-three and twenty-four hours after the last use.
     */
    public const RENEWALS = 24;

    private ?VisitorStateCookie $state = null;

    /** The fingerprint of the state the visitor has in his cookie: what was read, or sent last. */
    private string $sent = '';

    /**
     * @param VisitorCookieInterface $cookie what the platform hands in
     * @param \Closure|null          $clock  fn (): int the current moment; time() when none is given
     */
    public function __construct(private readonly VisitorCookieInterface $cookie, private readonly ?\Closure $clock = null)
    {
    }

    public function hasUnlocked(string $event, string $password): bool
    {
        return $this->state()->hasUnlocked($event, $password);
    }

    public function unlock(string $event, string $password): void
    {
        $this->state()->unlock($event, $password);
        $this->send();
    }

    /**
     * The visitor is using what he carries: a page of an event he unlocked is shown to him.
     * When the value is older than a part of the bound (RENEWALS), it is sent again with the
     * current moment, so that it ends MAX_IDLE after his last use and not in the middle of his
     * visit. Nothing happens for a visitor without a cookie, for a young value, without a bound,
     * and after the answer began - the value he has stays good until its own end.
     */
    public function renew(): void
    {
        $state = $this->state();
        $bound = $this->cookie->maxIdle();
        if ($state->isEmpty() || $bound <= 0 || $state->issuedAt() <= 0) {
            return;
        }
        if ($this->now() - $state->issuedAt() < intdiv($bound, self::RENEWALS)) {
            return;
        }

        $this->send(true);
    }

    public function unlockedEvents(): array
    {
        return $this->state()->unlockedEvents();
    }

    public function matchedEvents(): array
    {
        return $this->state()->matchedEvents();
    }

    public function keepMatchedEvents(array $events): void
    {
        $this->state()->keepMatchedEvents($events);
        $this->send();
    }

    /**
     * The owner of the cart, made and sent when the visitor has none; using the cart renews
     * the value.
     */
    public function cartOwner(): string
    {
        $state = $this->state();
        if ($state->cartOwner() !== '') {
            $this->renew();

            return $state->cartOwner();
        }

        $owner = $state->makeCartOwner();
        $this->send();

        return $owner;
    }

    /**
     * The owner of the cart the visitor carries, without making one: nothing is sent for a
     * visitor without a cart. Reading his cart is using it, so a known owner renews the value
     * like cartOwner().
     */
    public function knownCartOwner(): ?string
    {
        $state = $this->state();
        if ($state->cartOwner() === '') {
            return null;
        }

        $this->renew();

        return $state->cartOwner();
    }

    /**
     * A hash of the form and of the IP address of the request, keyed with the secret of the
     * site. An IPv4 address counts as itself. An IPv6 address counts as its network of 64 bits:
     * a provider hands a customer at least that many addresses, and each of them would be a
     * visitor with attempts of his own. A request without an address the platform knows shares
     * one key with every other such request: the limit holds for all of them together, never
     * for none.
     */
    public function originKey(string $context): ?string
    {
        return hash_hmac('sha256', 'address|' . $context . '|' . self::networkOf($this->cookie->address()), $this->cookie->secret());
    }

    /**
     * A hash of the form and of the first 48 bits of an IPv6 address, keyed with the secret of
     * the site: who rotates over the /64 networks of his /48 counts against one budget there
     * too. Nothing for an IPv4 address and for a request without an address - originKey()
     * counts them already.
     */
    public function networkKey(string $context): ?string
    {
        $network = self::networkOf($this->cookie->address(), 6);
        if (!str_ends_with($network, '/48')) {
            return null;
        }

        return hash_hmac('sha256', 'network|' . $context . '|' . $network, $this->cookie->secret());
    }

    /**
     * The user signed out: the state of the request is the empty one, and the cookie is
     * removed when the visitor brought one. A cookie this answer set already is taken out of
     * its headers; a visitor without a cookie is sent nothing. After the answer began the
     * cookie stays with the browser, and the log says so.
     */
    public function forget(): void
    {
        $hadCookie = $this->cookie->value() !== '';
        $this->state = VisitorStateCookie::read('', $this->cookie->secret(), $this->now());
        $this->sent = $this->state->fingerprint();

        self::withdraw($this->cookie->name());
        if (!$hadCookie) {
            return;
        }

        Container::application()->doNotCache();
        if ($this->cookie->send('')) {
            return;
        }

        Container::logger()->log(
            LoggerInterface::GENERAL,
            LoggerInterface::WARNING,
            'The cookie which keeps the unlocked events and the cart of a visitor could not be removed at the sign-out: the page had begun.'
        );
    }

    /**
     * What an address counts as: an IPv4 address as itself (also one written as IPv6,
     * ::ffff:192.0.2.1), an IPv6 address as its first bytes (8, a /64; 6, a /48), anything
     * else as `unknown`.
     */
    private static function networkOf(string $address, int $bytes = 8): string
    {
        $address = trim($address);
        if (filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
            return $address;
        }
        if (filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) === false) {
            return 'unknown';
        }

        $packed = (string) inet_pton($address);
        if (\strlen($packed) !== 16) {
            return 'unknown';
        }
        if (str_starts_with($packed, str_repeat("\0", 10) . "\xff\xff")) {
            return (string) inet_ntop(substr($packed, 12));
        }

        return bin2hex(substr($packed, 0, $bytes)) . '/' . ($bytes * 8);
    }

    private function now(): int
    {
        return $this->clock !== null ? (int) ($this->clock)() : time();
    }

    /**
     * The state of the request: what the cookie holds, read once, and what changed since.
     */
    private function state(): VisitorStateCookie
    {
        if ($this->state === null) {
            $this->state = VisitorStateCookie::read($this->cookie->value(), $this->cookie->secret(), $this->now(), $this->cookie->maxIdle());
            $this->sent = $this->state->fingerprint();
        }

        return $this->state;
    }

    /**
     * Takes the cookie of this name out of the headers of the answer, when the answer set it
     * already: the state changed again, and the cookie which follows is the one to keep. The
     * cookies of everybody else stay, in their order.
     */
    private static function withdraw(string $name): void
    {
        if (headers_sent()) {
            return;
        }

        $others = [];
        $ours = false;
        foreach (headers_list() as $line) {
            if (stripos($line, 'Set-Cookie:') !== 0) {
                continue;
            }
            $cookie = ltrim(substr($line, \strlen('Set-Cookie:')));
            if (str_starts_with($cookie, $name . '=')) {
                $ours = true;
            } else {
                $others[] = $cookie;
            }
        }
        if (!$ours) {
            return;
        }

        header_remove('Set-Cookie');
        foreach ($others as $cookie) {
            header('Set-Cookie: ' . $cookie, false);
        }
    }

    /**
     * Sends the cookie when the state is another one than the visitor has. A state which holds
     * nothing is never sent: who has no cookie gets none.
     *
     * After the answer began no cookie can be set: the event is unlocked, the cart is found for
     * the rest of this request, and not with the next. That is a mistake of who called so late
     * - a password is taken before a page prints -, and the log says so.
     *
     * @param bool $again the same state with the current moment (renew()): sent although the
     *                    visitor has it, and nothing is lost when it cannot be sent
     */
    private function send(bool $again = false): void
    {
        $state = $this->state();
        if (!$again && $state->fingerprint() === $this->sent) {
            return;
        }

        $value = $state->write($this->now());
        if ($value === '') {
            return;
        }

        // An answer which sets this cookie is for this visitor alone: a cache which kept it
        // would hand the cookie to the next one.
        Container::application()->doNotCache();

        self::withdraw($this->cookie->name());
        if ($this->cookie->send($value)) {
            // write() may have forgotten the oldest events: this is what the visitor has now
            $this->sent = $state->fingerprint();

            return;
        }
        if ($again) {
            // the value he has is good until its own end
            return;
        }

        Container::logger()->log(
            LoggerInterface::GENERAL,
            LoggerInterface::WARNING,
            'The cookie which keeps an unlocked event or the cart of a visitor could not be set: the page had begun. It is lost with the next request.'
        );
    }
}
