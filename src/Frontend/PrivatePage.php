<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Frontend;

use Svenbluege\Component\Eventgallery\Site\Library\Common\CookieVisitorState;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FolderFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\Folder;
use Svenbluege\Component\Eventgallery\Site\Library\Page\ProtectedEvent;
use Svenbluege\Eventgallery\WordPress\Addresses\PageRequest;

defined('ABSPATH') || exit;

/**
 * No page of an event with a password or for some roles is ever kept by a page cache
 * (decision D17 of the maintainer; source/documentation_internal/decisions/wordpress-visitor-state.md,
 * "A protected page tells every cache not to keep it").
 *
 * On Joomla only the page of a visitor who unlocked an event is kept out of the page cache:
 * the lock says so when it answers "unlocked" (Helper\FolderProtection), and the session
 * cookie of Joomla keeps the stored page of a guest away from who has a session. A page cache
 * of WordPress knows nothing of the cookie of Event Gallery. With the rule of Joomla it keeps
 * the locked page, and hands it to the visitor who just entered the password - he cannot get
 * in; or, asked first by a visitor who unlocked, it would keep his page for everybody. So on
 * WordPress every view of a protected event says "do not keep me", locked or unlocked, for a
 * guest and for a member.
 *
 * It is said twice. For every request whose address names an event - below a placement page,
 * or the page of one event - on `wp`, before anything is printed, so that the headers go out
 * too (register()). And by whoever shows a protected event anywhere else, with ofEvent().
 *
 * A content tag is no such view: a shortcode shows the locked placeholder of a protected
 * event to everybody, also to who unlocked it (Access\ImageAccess::canShowInArticle()), so
 * the page of an article stays a page for a cache. A list of events shows the locked cover.
 *
 * **The same request keeps the unlock of a visitor alive.** What a visitor unlocked ends
 * with his browser session, and for a value no browser ends after a day in which he looked
 * at none of it (Common\CookieVisitorState::MAX_IDLE). A request whose address names an
 * event he unlocked is such a look: the state is told (renew()), here, because this is the
 * one place which knows that a page of a protected event is being shown, before anything is
 * printed - and the answer is one no cache keeps anyway. A thumbnail, a tag in a text and a
 * route of the REST API are no such look.
 */
final class PrivatePage
{
    public static function register(): void
    {
        // behind Addresses\PageRequest::decide() (1), which reads the request
        add_action('wp', [self::class, 'ofTheRequest'], 2);
    }

    /**
     * The request of the site: when its address names a protected event, no cache keeps the
     * answer - whatever the page then shows of it: the event, an image, the password form, a
     * refusal.
     */
    public static function ofTheRequest(): void
    {
        $request = PageRequest::current();
        if ($request === null || $request->folder() === '' || $request->namesAnotherEvent()) {
            // also nothing for an event below the page of another one: that address is not
            // found, and says the same about every name (PageRequest::namesAnotherEvent())
            return;
        }

        try {
            $event = FolderFactory::getInstance()->getFolder($request->folder());
        } catch (\Throwable $error) {
            // an event which cannot be read cannot be called public
            Container::application()->doNotCache();

            return;
        }

        if (self::ofEvent($event)) {
            self::isLookedAt($event);
        }
    }

    /**
     * A page of a protected event is being shown: when the visitor unlocked it, what he
     * carries is renewed. Asked of the state itself and not of the lock, which would count
     * nothing but tells the request things of its own; the state of another platform or of a
     * test has nothing to renew.
     */
    private static function isLookedAt(Folder $event): void
    {
        try {
            $state = Container::visitorState();
            if ($state instanceof CookieVisitorState
                && $event->hasPassword()
                && $state->hasUnlocked((string) $event->getFolderName(), (string) $event->getPassword())) {
                $state->renew();
            }
        } catch (\Throwable $error) {
            // a value which is not renewed ends a day after it was written: nothing to fail a page for
        }
    }

    /**
     * Tells the request that no cache may keep it when the event is protected. Whoever shows
     * a page of an event calls it, as early as it knows the event.
     *
     * @param mixed $event the event (Folder), or what the factory answered for none
     *
     * @return bool whether the event is protected
     */
    public static function ofEvent($event): bool
    {
        if (!$event instanceof Folder || !self::isProtected($event)) {
            return false;
        }

        Container::application()->doNotCache();

        return true;
    }

    /**
     * An event with a password, or one which not everybody may see: limited to roles by its
     * own setting or by the default of the site - the one question of shared code, which also
     * makes every page of such an event say `noindex` (Page\ProtectedEvent).
     */
    public static function isProtected(Folder $event): bool
    {
        return ProtectedEvent::is($event);
    }
}
