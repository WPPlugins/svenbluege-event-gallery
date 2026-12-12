<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Page;

use Svenbluege\Component\Eventgallery\Site\Library\Access\ImageAccess;
use Svenbluege\Component\Eventgallery\Site\Library\Access\Reason;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FolderFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\FolderProtection;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\PasswordAttemptLimit;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\Route;

defined('ABSPATH') || exit;

/**
 * A password entered on the event access page (EventAccessPage): what it opens, and where the
 * visitor goes with it. It is what Site\Controller\EventaccessController::submit() of the
 * Joomla component decided, as a class which names no platform.
 *
 * What is the page's is here: the limit of the attempts, which events a password opens, the
 * unlocking, what the chooser will offer, and the answer - where the visitor goes and the
 * sentence he is told. What is the form handling of a platform stays with its shell, which
 * calls this class in two steps:
 *
 *     $entry = new EventAccessEntry();
 *     // 1. the form token of the platform; a refused one ends the request here
 *     $entry->startOver();
 *     // 2. the form of the platform and its captcha; a refused one ends the request here and
 *     //    costs no attempt - it never reached the password
 *     $answer = $entry->enter($passwordAsItWasTyped, $addressOfTheLandingPage);
 *     // 3. tell the visitor the sentence of the answer and send him where it says
 *
 * The password is taken as it was typed, unfiltered: a password may hold anything, and a
 * filter which strips `<` would make a right password a wrong one.
 */
final class EventAccessEntry
{
    /** @var callable(mixed): array */
    private $events;

    /**
     * @param null|callable(mixed): array $events the events a password opens, as objects of
     *        the kind Folder; without it eventsOf()
     */
    public function __construct(?callable $events = null)
    {
        $this->events = $events ?? [self::class, 'eventsOf'];
    }

    /**
     * A form was sent: the chooser offers nothing any more, whatever comes of the form, so a
     * stale chooser never shows up again.
     */
    public function startOver(): void
    {
        Container::visitorState()->keepMatchedEvents([]);
    }

    /**
     * Takes the password, unlocks every event which uses it and says where the visitor goes.
     *
     * - The limit of the attempts is reached: back to the landing page with the sentence
     *   which says so. Nothing is compared.
     * - The password opens no event: back to the landing page with the sentence of a wrong
     *   password. The attempt stays used up.
     * - It opens one event: the attempt is given back, the event is unlocked, and the
     *   visitor goes to its page.
     * - It opens several: all of them are unlocked - the visitor knows the password of each,
     *   so there is nothing to hold back -, their names are kept for the chooser, and the
     *   visitor goes to the landing page with the layout `choose`. The chooser is the next
     *   request, so a reload does not send the password again.
     *
     * @param mixed  $password    what the form held under the name of the password field
     * @param string $landingPage the internal address of the landing page the visitor came from
     */
    public function enter(mixed $password, string $landingPage): FormAnswer
    {
        // The attempt is taken before anything is compared, so a burst of parallel requests
        // counts itself instead of passing the same counter one after the other.
        if (!PasswordAttemptLimit::reserveAttempt()) {
            return FormAnswer::refused(Redirect::to($landingPage), Container::translator()->t('COM_EVENTGALLERY_PASSWORD_TOO_MANY_ATTEMPTS'));
        }

        $folders = ($this->events)($password);

        if (count($folders) == 0) {
            // the attempt stays used up
            return FormAnswer::refused(Redirect::to($landingPage), Container::translator()->t('COM_EVENTGALLERY_PASSWORD_FORM_ERROR'));
        }

        // Released before the loop below, not after: unlocking an event reserves and releases
        // an attempt of its own, and a request only ever holds one reservation at a time.
        PasswordAttemptLimit::releaseAttempt();

        // Nothing stops two events from sharing a password, so all of them are unlocked.
        foreach ($folders as $folder) {
            FolderProtection::isAccessAllowed($folder, $password);
        }

        if (count($folders) == 1) {
            return FormAnswer::accepted(Redirect::to(Route::createEventRoute(
                $folders[0]->getFolderName(),
                $folders[0]->getTags(),
                $folders[0]->getCategoryId()
            )));
        }

        // More than one event uses this password: the names are kept, and the visitor picks
        // on the next request.
        $names = [];
        foreach ($folders as $folder) {
            $names[] = $folder->getFolderName();
        }
        Container::visitorState()->keepMatchedEvents($names);

        return FormAnswer::accepted(Redirect::to($landingPage . '&layout=' . EventAccessPage::CHOOSE));
    }

    /**
     * Every event the visitor may see and which is protected by exactly this password.
     *
     * The lock (FolderProtection::isAccessAllowed()) is not asked to find them on purpose: it
     * counts every mismatch as an attempt, so asking it once per event would cost one attempt
     * per event of the site for a single password.
     *
     * Whether the visitor may see an event is asked before the password is compared (the
     * access policy, whose refusal for the lock is the one this page exists for). An event
     * the visitor must not see - not published, limited to other user groups - is no
     * candidate at all, so its password can never be probed here.
     *
     * @param mixed $password the password the visitor entered; only a text which is not
     *                        empty finds anything (`0` is one)
     * @param iterable|null $candidates the events the password is compared with, for a
     *                        platform which cannot show every event of the table (the
     *                        WordPress plugin: an event of a storage it does not hold, an
     *                        event no page shows). Each of them is asked what every event is
     *                        asked. Without it every event of the site; nothing is read from
     *                        it for a password which finds nothing anyway
     * @return array the matching events (Folder[]), may be empty
     */
    public static function eventsOf(mixed $password, ?iterable $candidates = null): array
    {
        $matches = [];

        if (!is_string($password) || strlen($password) == 0) {
            return $matches;
        }

        $access = ImageAccess::getInstance();

        foreach ($candidates ?? FolderFactory::getInstance()->getAllFolders() as $folder) {
            if (!is_object($folder) || !$folder->hasPassword()) {
                continue;
            }

            $decision = $access->canSee($folder);
            if (!$decision->allowed && !$decision->because(Reason::LOCKED)) {
                continue;
            }

            if (hash_equals((string) $folder->getPassword(), $password)) {
                $matches[] = $folder;
            }
        }

        return $matches;
    }
}
