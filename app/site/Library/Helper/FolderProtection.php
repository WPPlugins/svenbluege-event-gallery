<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Helper;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\Folder;

defined('ABSPATH') || exit;

/**
 * The password lock of an event: the question whether the visitor unlocked an event
 * (Folder::isAccessible() asks it here) and the one way to unlock one with a password. What
 * the visitor unlocked is kept by the platform - the visitor state port
 * (Port\VisitorStateInterface), one signed cookie - and a page which shows an event
 * unlocked tells the request that no cache may keep it (Port\ApplicationInterface).
 */
class FolderProtection
{
    /**
     * The events the visitor unlocked, as a text two visitors share when they unlocked the
     * same events in the same order: what a cache of markup varies by (a module).
     *
     * @return string the JSON of the list of their names; '' when the visitor unlocked none
     */
    public static function getUnlockedFoldersJSON() {
        $events = Container::visitorState()->unlockedEvents();

        return $events === [] ? '' : json_encode($events);
    }

    /**
     * Whether the event has no password, or the visitor entered it before. The
     * read only check; nothing is counted.
     *
     * An event has a password when the stored value is not the empty text, as
     * Folder::hasPassword() says it: NULL and '' are none, `0` is one (ticket 1993; until then
     * empty() made an event with the password `0` an event without a lock).
     *
     * @param Folder|null $folder
     * @return bool
     */
    public static function isUnlocked($folder) {
        if (!is_object($folder) || (string) $folder->getPassword() === '') {
            return true;
        }

        $unlocked = Container::visitorState()->hasUnlocked((string) $folder->getFolderName(), (string) $folder->getPassword());

        // A page which shows the event unlocked shows what only this visitor may see - the event
        // page, an image of it, a list with its cover, a module, a tag of an article: no page for
        // a page cache, which would serve it to the next visitor without the password.
        // A locked event looks the same to every visitor who did not unlock it.
        if ($unlocked) {
            Container::application()->doNotCache();
        }

        return $unlocked;
    }

    /**
     * returns true if the folder is unlocked. If a password is given we try to unlock
     * the folder. If the password is wrong or the folder is locked false is returned.
     *
     * @param Folder $folder  a folder object
     * @param string $password a password
     * @return boolean
     */
    public static function isAccessAllowed($folder, $password = "")
    {
        // return true because the folder has no password or is already unlocked.
        if (self::isUnlocked($folder)) {
            return true;
        }

        // No password is the read only check the modules and the content plugin do. There
        // is nothing to guess, so it costs no attempt.
        if (!self::isPasswordEntered($password)) {
            return false;
        }

        /**
         * The attempt is taken before the password is compared, so requests which arrive
         * together count each other instead of all slipping through on the same counter.
         * It is given back further down when the password turns out to be right.
         *
         * This sits behind the check above on purpose: a visitor who already unlocked this
         * event keeps their access even while the limit is in effect.
         */
        if (!PasswordAttemptLimit::reserveAttempt()) {
            return false;
        }

        // does the entered password matches?
        if (hash_equals((string)$folder->getPassword(), (string)$password)) {

            PasswordAttemptLimit::releaseAttempt();

            // remember that we unlocked this folder, with the password it has: a state which
            // leaves the server is bound to it
            Container::visitorState()->unlock((string) $folder->getFolderName(), (string) $folder->getPassword());

            return true;
        }

        return false;
    }

    /**
     * Whether a request carries a password: anything but nothing. Nothing is the empty text a
     * request without the field is read as, and null, false and the empty list. `0` is a
     * password a visitor entered like any other - empty(), which every place asked until
     * ticket 1993, calls it nothing, so the form of an event with the password `0` could not
     * open it and a wrong `0` cost no attempt.
     *
     * The controllers and the views which carry a password from the request to the lock ask
     * here, so that all of them and the lock mean the same.
     *
     * @param mixed $password what the request holds under the name of the password field
     * @return bool
     */
    public static function isPasswordEntered($password): bool
    {
        return $password !== null && $password !== false && $password !== '' && $password !== [];
    }

}
