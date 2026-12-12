<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Helper;

use Svenbluege\Component\Eventgallery\Site\Library\Access\ImageAccess;
use Svenbluege\Component\Eventgallery\Site\Library\Configuration\EventsList;
use Svenbluege\Component\Eventgallery\Site\Library\File\File;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\Folder;

defined('ABSPATH') || exit;

/**
 * The cover of an event in a list of events or categories: whether the lists show the locked
 * image instead of the first image, and the proportions of what they show. One decision for
 * the cover snippet (event/inc/event_cover) and for the rows of the events image list, which
 * need the proportions of the cover before the snippet prints it.
 */
final class EventCover
{
    /**
     * Whether the lists show the locked image in place of the cover of the event. Two reasons,
     * either is enough:
     *
     * - the event is locked for the visitor and the option of the list says to hide the cover
     *   of a password protected or a user group protected event;
     * - the visitor would not get the cover: the access policy refuses him its thumbnail
     *   (ImageAccess::canSeeThumbnail(), the question the thumbnail routes ask). That is the
     *   first image of an event which keeps him out - a password he did not enter, user groups
     *   he is not in - unless it is the main image of the event, which stands for it in the
     *   lists also then. The routes answer such an address with "not found", which a page
     *   shows as a broken image, so the list prints the locked image itself, with its
     *   proportions and its size: the lock of a list is its markup, and no list relies on
     *   what a route answers. Until 2026-10-13 the routes sent a refused visitor to the locked
     *   image, the list printed the tag of the first image, and the lock arrived in the box
     *   of another picture.
     *
     * The policy is asked for the visitor of the request, so the list and the route agree for
     * everybody: who unlocked the event, is in its groups or manages Event Gallery gets the
     * cover from both.
     *
     * @param Folder $event
     * @param EventsList $options the options of the events list
     * @param File|null $cover the image the list would show: the first image of the event
     *                         (Folder::getFiles(0, 1, 1)), null for an event without one
     * @return bool
     */
    public static function isLocked(Folder $event, EventsList $options, ?File $cover): bool
    {
        if (($options->doHideMainImageForPasswordProtectedEvent() && !$event->isAccessible())
            || ($options->doHideMainImageForUserGroupProtectedEvent() && !$event->isVisible())) {
            return true;
        }

        return $cover !== null && !ImageAccess::getInstance()->canSeeThumbnail($cover)->allowed;
    }

    /**
     * The proportions of the cover as the lists show it: the locked image is a square, else
     * the proportions of the first image (1.5 without one).
     *
     * @param File|null $file the first image of the event
     * @param bool $locked whether the lists show the locked image
     * @return float width divided by height
     */
    public static function aspectRatio(?File $file, bool $locked): float
    {
        if ($locked) {
            return 1;
        }

        return $file !== null ? $file->getAspectRatio() : 1.5;
    }
}
