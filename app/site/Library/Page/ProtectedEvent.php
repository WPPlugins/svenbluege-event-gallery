<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Page;

use Svenbluege\Component\Eventgallery\Site\Library\Common\CookieVisitorState;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Port\DocumentInterface;

defined('ABSPATH') || exit;

/**
 * The rules for a page of a protected event: it tells a search engine nothing to keep, and no
 * cache keeps it (decisions/event-protection.md).
 *
 * An event is protected when it has a password, or when not everybody may see it - limited to
 * user groups by its own setting or by the default of the site (is()). Every page which shows
 * something of such an event says `noindex, follow` (ROBOTS), whoever asks and whatever the
 * placement says about robots - the menu item of Joomla, the words of a plugin for search
 * engines on WordPress:
 *
 * - the page of the event, in every layout and on every page of its paging (EventPage);
 * - the page of an image of it (ImagePage);
 * - its password form (PasswordPage) - which says it for every event: a form is never a page
 *   for a search engine, and it does not ask whether the event has a password.
 *
 * The assemblers say it as the last word of their head about robots (tell()), behind the
 * robots of the placement: a head is applied order for order, and the last order holds.
 *
 * **`follow`, not `nofollow`.** The links of such a page lead to the pages of the site around
 * it - the list, the menu, the page of an image -, and each of those says for itself whether
 * it is for a search engine. It is what the page a shared link opens always said, and what
 * the password form and the page of a protected image said on WordPress before the rule was
 * one. The event access page stays `noindex, nofollow` (EventAccessPage): it shows nothing of
 * an event.
 *
 * **No cache keeps such a page** (shown()), locked or unlocked, for a guest and for a member: a
 * page cache which kept the password form would show it to who unlocked the event, and one
 * which kept the unlocked page would show it to everybody. The page of the event, of an image
 * of it and its password form say so; a list of events and a tag in an article show the same
 * to everybody and stay pages for a cache.
 *
 * **What the rule leaves alone.** The canonical address is the platform's: Joomla names it
 * itself, WordPress names the address of the page, and a plugin for search engines prints
 * none for a page which says `noindex`. The title, the description and the Open Graph tags of
 * a page of a visitor who is in stay: a crawler is never in, so they are told to nobody but
 * who may read the page. What a visitor who is not in gets tells nothing of the event's text:
 * the password form has the description of its placement or none, the page of a refused
 * visitor a title of its own (AccessGate).
 */
final class ProtectedEvent
{
    /** What a page of a protected event says to a search engine. */
    public const ROBOTS = 'noindex, follow';

    /**
     * Whether the event is protected: it has a password, or not everybody may see it.
     *
     * @param object $event the event (Folder\Folder), or what stands in for one
     */
    public static function is(object $event): bool
    {
        return $event->hasPassword() || !$event->isPublicVisible();
    }

    /**
     * A page of the event is being shown to a visitor who may see it. When the event is
     * protected no cache keeps the answer, and when the visitor unlocked it with its password
     * what he carries is renewed (Common\CookieVisitorState::renew()): he is using it.
     *
     * @param object $event the event (Folder\Folder), or what stands in for one
     */
    public static function shown(object $event): void
    {
        if (!self::is($event)) {
            return;
        }

        Container::application()->doNotCache();

        $state = Container::visitorState();
        if ($state instanceof CookieVisitorState
            && $event->hasPassword()
            && $state->hasUnlocked((string) $event->getFolderName(), (string) $event->getPassword())) {
            $state->renew();
        }
    }

    /**
     * Tells the head of a page which shows this event that it is nothing for a search engine,
     * when the event is protected; a page of any other event is told nothing.
     */
    public static function tell(DocumentInterface $head, object $event): void
    {
        if (self::is($event)) {
            $head->setMeta('robots', self::ROBOTS);
        }
    }
}
