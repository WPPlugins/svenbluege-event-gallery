<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Common;

defined('ABSPATH') || exit;

/**
 * What a visitor unlocked and which cart is his, as a text the visitor carries: the value of
 * one signed cookie, the state of a visitor on both platforms (Common\CookieVisitorState). It
 * knows no platform: the secret and the clock are handed in.
 *
 * The value (decisions/visitor-state.md has the reasons):
 *
 *     2.<issued>.<entry>-<entry>.<matched>-<matched>.<cart>.<signature>
 *     2.1791806400.9f2c...e1wedding-0a77...3c2024_2d10.0-1.5d0e...77.6b1f...
 *
 * | Field     | What it is                                                                     |
 * |-----------|--------------------------------------------------------------------------------|
 * | version   | `2`. A value of another version is no state                                    |
 * | issued    | the moment the value was written, Unix time in digits                          |
 * | entries   | the unlocked events, the oldest first, joined by `-`. An entry is a proof of   |
 * |           | 24 hex digits and the name of the event, every byte which is no letter or      |
 * |           | digit of ASCII written as `_` and two hex digits                               |
 * | matched   | the events the chooser of the event access page offers: positions in the       |
 * |           | entries, joined by `-`; empty for none                                         |
 * | cart      | the owner of the cart of a guest, 32 hex digits; empty for none                |
 * | signature | HMAC-SHA256 over everything in front of its dot, 64 hex digits                 |
 *
 * So the value consists of letters, digits, `.`, `-` and `_`, which a cookie carries as they
 * are.
 *
 * - **The proof** of an entry is a keyed hash of the name of the event and of the password it
 *   was unlocked with. An event is unlocked only while the proof is the one of its current
 *   password: a new password locks it again for everybody. The hash is keyed with a secret of
 *   the site, so the value says nothing about a password to who reads it - it cannot be tried
 *   against a list of words without that secret.
 * - **The signature** says that this site wrote the value. A value which fails - cut, changed
 *   in any field, signed with another secret, of another version, too long, too old, from a
 *   clock ahead of ours - is no state at all: read() answers the empty state and never an
 *   error. The signature is compared in constant time, before anything of the value is read.
 * - **The names** are compared as texts, byte for byte: the event `1` is not the event `01`
 *   or `1e0` (ticket 1992), `Wedding` is not `wedding`.
 * - **The owner of the cart** is a random id which this class makes (makeCartOwner()): the
 *   cart of a guest is a row of the database under it. The signature keeps a visitor from
 *   choosing the id of another visitor's cart.
 * - **The size.** A cookie has about 4 KB with its name. A value is never longer than
 *   MAX_LENGTH: when it would be, the events which were unlocked first are forgotten - the
 *   visitor enters their password again - and writing never fails. The owner of the cart is
 *   never forgotten.
 * - **The age.** A value older than the age the platform allows is no state. The cookie
 *   itself ends with the browser session; this is the bound for a value which no browser
 *   ends - one which was copied, one of a browser which restores its sessions or is never
 *   closed. The class says when a value was written (issuedAt()), and who reads it decides
 *   what that means: Common\CookieVisitorState writes the value anew while the visitor uses
 *   it, so the age is the time since he last did (decisions/visitor-state.md).
 */
final class VisitorStateCookie
{
    /** The version of the format, its first field. */
    public const VERSION = '2';

    /** The longest value write() makes, and the longest read() looks at, in bytes. */
    public const MAX_LENGTH = 3072;

    /** How far the clock which wrote a value may be ahead of the one which reads it, in seconds. */
    public const CLOCK_SKEW = 60;

    /** The length of a proof, in hex digits (96 bits). */
    private const PROOF_LENGTH = 24;

    /** The length of the signature, in hex digits. */
    private const SIGNATURE_LENGTH = 64;

    /** The length of the owner of a cart, in hex digits (128 bits). */
    private const CART_OWNER_LENGTH = 32;

    private const ALPHABET = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789._-';

    /** @var array<int, array{0: string, 1: string}> the unlocked events as [name, proof], the oldest first */
    private array $entries = [];

    /** @var string[] the names of the events of the chooser, each one a name of $entries */
    private array $matched = [];

    /** @var string the owner of the cart of the visitor; '' for none */
    private string $cartOwner = '';

    /** @var int the moment the value of this state was written, Unix time; 0 for a state no value holds */
    private int $issued = 0;

    private string $signingKey;

    private string $proofKey;

    /**
     * @param string $secret a secret of the site which nobody outside of it knows; a state
     *                       written with another one is no state
     */
    private function __construct(string $secret)
    {
        // two keys, so that a signature is never a proof and a proof never a signature
        $this->signingKey = hash_hmac('sha256', 'eventgallery visitor state: signature', $secret, true);
        $this->proofKey = hash_hmac('sha256', 'eventgallery visitor state: proof', $secret, true);
    }

    /**
     * The state a value holds; the empty state for a value this class did not write with this
     * secret, or which is too old. Never an error, whatever the value is.
     *
     * @param mixed  $value  what the visitor sent
     * @param string $secret the secret of the site
     * @param int    $now    the current moment, Unix time
     * @param int    $maxAge how old a value may be, in seconds; 0 for any age
     */
    public static function read($value, string $secret, int $now, int $maxAge = 0): self
    {
        $state = new self($secret);

        if (!is_string($value) || $value === '' || strlen($value) > self::MAX_LENGTH
            || strspn($value, self::ALPHABET) !== strlen($value)) {
            return $state;
        }

        // the signature first, over the bytes as they came: nothing else is looked at before
        $dot = strrpos($value, '.');
        if ($dot === false || strlen($value) - $dot - 1 !== self::SIGNATURE_LENGTH) {
            return $state;
        }
        $signed = substr($value, 0, $dot);
        if (!hash_equals($state->signatureOf($signed), substr($value, $dot + 1))) {
            return $state;
        }

        $fields = explode('.', $signed);
        if (count($fields) !== 5 || $fields[0] !== self::VERSION || !preg_match('/^[0-9]{1,12}$/D', $fields[1])) {
            return $state;
        }

        $issued = (int) $fields[1];
        if ($issued > $now + self::CLOCK_SKEW || ($maxAge > 0 && $now - $issued > $maxAge)) {
            return $state;
        }

        $entries = [];
        foreach ($fields[2] === '' ? [] : explode('-', $fields[2]) as $entry) {
            if (!preg_match('/^([0-9a-f]{' . self::PROOF_LENGTH . '})((?:[A-Za-z0-9]|_[0-9a-f]{2})*)$/D', $entry, $parts)) {
                return $state;
            }
            $entries[] = [self::unescaped($parts[2]), $parts[1]];
        }

        $matched = [];
        foreach ($fields[3] === '' ? [] : explode('-', $fields[3]) as $position) {
            if (!preg_match('/^[0-9]{1,4}$/D', $position) || !isset($entries[(int) $position])) {
                return $state;
            }
            $matched[] = $entries[(int) $position][0];
        }

        if (!preg_match('/^(?:[0-9a-f]{' . self::CART_OWNER_LENGTH . '})?$/D', $fields[4])) {
            return $state;
        }

        $state->entries = $entries;
        $state->matched = $matched;
        $state->cartOwner = $fields[4];
        $state->issued = $issued;

        return $state;
    }

    /**
     * The value which holds this state; '' for a state which holds nothing - a visitor who
     * unlocked nothing and has no cart carries nothing.
     *
     * When the value would be longer than MAX_LENGTH the events which were unlocked first are
     * left out, and this state forgets them too, so that what it answers in this request is
     * what the visitor brings back with the next.
     *
     * @param int $now the current moment, Unix time
     */
    public function write(int $now): string
    {
        while (!$this->isEmpty()) {
            $entries = [];
            foreach ($this->entries as [$name, $proof]) {
                $entries[] = $proof . self::escaped($name);
            }
            $positions = [];
            foreach ($this->matched as $name) {
                $positions[] = $this->position($name);
            }

            $signed = self::VERSION . '.' . max(0, $now) . '.' . implode('-', $entries) . '.' . implode('-', $positions) . '.' . $this->cartOwner;
            if (strlen($signed) + 1 + self::SIGNATURE_LENGTH <= self::MAX_LENGTH || $this->entries === []) {
                $this->issued = max(0, $now);

                return $signed . '.' . $this->signatureOf($signed);
            }

            // too long: the event which was unlocked first goes, also from the chooser
            $dropped = array_shift($this->entries)[0];
            $this->matched = array_values(array_filter($this->matched, static fn (string $name): bool => $name !== $dropped));
        }

        return '';
    }

    /**
     * Whether the state holds the event as unlocked with this password.
     *
     * @param string $event    the name of the event, compared as a text
     * @param string $password the password the event has now; the empty text unlocks nothing
     */
    public function hasUnlocked(string $event, string $password): bool
    {
        if ($password === '') {
            return false;
        }

        $position = $this->position($event);

        return $position !== null && hash_equals($this->proofOf($event, $password), $this->entries[$position][1]);
    }

    /**
     * Holds the event as unlocked with this password, as the newest entry. An event which was
     * held with another password is held with this one.
     */
    public function unlock(string $event, string $password): void
    {
        if ($password === '') {
            return;
        }

        $position = $this->position($event);
        if ($position !== null) {
            if (hash_equals($this->proofOf($event, $password), $this->entries[$position][1])) {
                return;
            }
            array_splice($this->entries, $position, 1);
        }

        $this->entries[] = [$event, $this->proofOf($event, $password)];
    }

    /**
     * @return string[] the names of the events the state holds, in the order they were
     *                  unlocked - also of one whose password changed since
     */
    public function unlockedEvents(): array
    {
        return array_column($this->entries, 0);
    }

    /**
     * @return string[] the names of the events of the chooser
     */
    public function matchedEvents(): array
    {
        return $this->matched;
    }

    /**
     * Replaces the events of the chooser. Only an event the state holds as unlocked is kept:
     * the chooser offers what the visitor just unlocked, and asks the lock for each of them
     * again, so a name which is not unlocked would be left out there anyway. That is why the
     * value needs no second list of names.
     *
     * @param array<int, mixed> $events names of events; what is no text counts for nothing
     */
    public function keepMatchedEvents(array $events): void
    {
        $matched = [];
        foreach ($events as $event) {
            if (is_string($event) && $this->position($event) !== null && !in_array($event, $matched, true)) {
                $matched[] = $event;
            }
        }

        $this->matched = $matched;
    }

    /**
     * @return string the owner of the cart of the visitor; '' when he has none
     */
    public function cartOwner(): string
    {
        return $this->cartOwner;
    }

    /**
     * The owner of the cart of the visitor, made when he has none: 128 random bits, which
     * nobody guesses.
     */
    public function makeCartOwner(): string
    {
        if ($this->cartOwner === '') {
            $this->cartOwner = bin2hex(random_bytes(intdiv(self::CART_OWNER_LENGTH, 2)));
        }

        return $this->cartOwner;
    }

    /**
     * The moment the value of this state was written: the one it was read from, or the one
     * write() made since. 0 for a state no value holds - the empty state of a value which
     * failed, and a state which was never written.
     *
     * @return int Unix time
     */
    public function issuedAt(): int
    {
        return $this->issued;
    }

    /**
     * Whether the state holds nothing - no unlocked event, no cart: no cookie is written for it.
     */
    public function isEmpty(): bool
    {
        return $this->entries === [] && $this->cartOwner === '';
    }

    /**
     * What tells two states apart: the entries with their proofs, the chooser and the owner of
     * the cart. A cookie is written only when it changed.
     */
    public function fingerprint(): string
    {
        return hash('sha256', serialize([$this->entries, $this->matched, $this->cartOwner]));
    }

    /**
     * @return int|null where the event stands in the entries; the name is compared as a text
     */
    private function position(string $event): ?int
    {
        foreach ($this->entries as $position => $entry) {
            if ($entry[0] === $event) {
                return $position;
            }
        }

        return null;
    }

    /**
     * The length of the name stands in front of it, so that no name and password share their
     * hash with another pair (`a` with `b:c` and `a:b` with `c`).
     */
    private function proofOf(string $event, string $password): string
    {
        return substr(hash_hmac('sha256', strlen($event) . ':' . $event . ':' . $password, $this->proofKey), 0, self::PROOF_LENGTH);
    }

    private function signatureOf(string $signed): string
    {
        return hash_hmac('sha256', $signed, $this->signingKey);
    }

    private static function escaped(string $name): string
    {
        return (string) preg_replace_callback('/[^A-Za-z0-9]/', static fn (array $byte): string => '_' . bin2hex($byte[0]), $name);
    }

    private static function unescaped(string $name): string
    {
        return (string) preg_replace_callback('/_([0-9a-f]{2})/', static fn (array $byte): string => (string) hex2bin($byte[1]), $name);
    }
}
