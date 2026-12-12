<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Port;

defined('ABSPATH') || exit;

/**
 * What the application remembers about a visitor who did not sign in, from one request to the
 * next: which events he unlocked with their password, and which cart is his - and how it
 * recognises where he comes from, for the limit of the attempts at a form which can be guessed.
 *
 * On both platforms it is one signed cookie which the visitor carries (Common\CookieVisitorState
 * over Common\VisitorStateCookie); the platform hands it the cookie, a secret and the address of
 * the request (Port\VisitorCookieInterface). The port is asked what the application wants to
 * know and is no store of keys and values: a state which leaves the server binds an unlocked
 * event to the password it was unlocked with (decisions/visitor-state.md).
 *
 * The lock of an event is Helper\FolderProtection, the limit of the attempts Helper\AttemptLimit
 * and the cart Manager\CartManager; nothing else asks this port.
 */
interface VisitorStateInterface
{
    /**
     * Whether the visitor unlocked the event.
     *
     * @param string $event    the name of the event, its folder: a text, compared as a text.
     *                         The event `1` is not the event `01`, `1.0` or `1e0`, which a
     *                         loose comparison of PHP calls equal
     * @param string $password the password the event has now, never an empty one. The state
     *                         answers for this password only, so that a new password locks
     *                         the event again
     */
    public function hasUnlocked(string $event, string $password): bool;

    /**
     * Remembers that the visitor unlocked the event. Only the lock calls it, after the
     * password the visitor entered was compared with the one of the event.
     *
     * @param string $event    the name of the event, its folder
     * @param string $password the password of the event, which the visitor entered
     */
    public function unlock(string $event, string $password): void;

    /**
     * @return string[] the names of the events the state holds as unlocked, in the order they
     *                  were unlocked. What a cache of markup varies by; whether one of them is
     *                  still unlocked is asked with hasUnlocked()
     */
    public function unlockedEvents(): array;

    /**
     * The events the password opened which the visitor entered last on the event access page,
     * when it opened more than one: what the chooser of that page offers on the next request.
     * A list the visitor may have had for a while - the page asks again for each of them
     * whether the visitor may see it.
     *
     * @return array<int, mixed> the names of the events as they were kept; an empty list when
     *                           nothing is kept
     */
    public function matchedEvents(): array;

    /**
     * Replaces the events the chooser of the event access page offers. Only the entry of a
     * password on that page calls it (Page\EventAccessEntry), after the events were unlocked.
     *
     * @param string[] $events the names of the events; an empty list forgets them
     */
    public function keepMatchedEvents(array $events): void;

    /**
     * The owner of the cart of a guest: the id his cart is kept under. Made when the visitor
     * has none, and kept from then on, so that the next request finds the same cart. Asked by
     * whatever shows or changes the cart, never for a page a cache may keep.
     *
     * @return string an id nobody guesses, the same for every request of the visitor
     */
    public function cartOwner(): string;

    /**
     * The owner of the cart of a guest when the visitor has one, and nothing when he has none:
     * cartOwner() without making one. What only reads the cart asks this, so that a look at an
     * empty cart makes no owner, sends no cookie and leaves the page of everybody alike.
     *
     * @return string|null the id of cartOwner(); null for a visitor who never had a cart made
     */
    public function knownCartOwner(): ?string;

    /**
     * A key for where the request comes from (its origin, the IP address), for the limit of the
     * attempts: the same for every request from one IP address, another one for every form, and
     * of no use outside this site - a hash with a secret of the installation, never the IP
     * address itself, which the application does not get to see.
     *
     * @param string $context the name of the form
     * @return string|null null for a state which counts no attempt
     */
    public function originKey(string $context): ?string;

    /**
     * A key for the network an IPv6 address belongs to, its first 48 bits, for the limit of the
     * attempts: what a customer of a provider gets at most, so who changes his /64 inside it
     * still counts against one budget. Made like originKey(), with another hash.
     *
     * @param string $context the name of the form
     * @return string|null null for an IPv4 address, for a request without an address and for a
     *                     state which counts no attempt
     */
    public function networkKey(string $context): ?string;

    /**
     * The user signed out: the state forgets the events he unlocked, the chooser and the owner
     * of his cart, and the browser loses the cookie. The cart itself stays in the database,
     * and nobody finds it again.
     */
    public function forget(): void;
}
