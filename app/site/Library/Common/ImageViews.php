<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Common;

use Svenbluege\Component\Eventgallery\Site\Library\Access\ImageAccess;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FileFactory;
use Svenbluege\Component\Eventgallery\Site\Library\File\File;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\AttemptLimit;

defined('ABSPATH') || exit;

/**
 * The counter of the views of an image: the one rule for which request adds one to the
 * column `hits` of an image, asked by the address of each platform - the task `hit.count` of
 * the site and the route of the API application on Joomla, `Rest\HitRoute` of the WordPress
 * plugin (concepts/image-views.md).
 *
 * The script of the bundle sends the request when the lightbox shows an image and when the
 * video of the page of an image starts (EventgalleryBehavior.js): a POST with the body
 * `{"id": <number of the image>}` to the address the page hands it in its inline data
 * (View\PageAssets, `trackImageHitsUrl`).
 *
 * **A view is counted** when
 *
 * 1. the body is one object with the one member `id`, a whole number above 0 (as a number, or
 *    in digits as the lightbox reads it from an attribute), in at most BODY bytes;
 * 2. the request was made by a page of this site, or by no browser
 *    (Port\CsrfInterface::fromThisSite(), Common\RequestOrigin);
 * 3. the sender may see the image on the site (Access\ImageAccess::canSee()): a published image of a
 *    published event, for his user groups, and unlocked by him where the event has a
 *    password. It is the rule of the page of an image; the cover of an event a visitor is not
 *    in is counted for nobody, and who manages Event Gallery counts no image a visitor cannot
 *    see;
 * 4. the origin of the request (its IP address) did not count this image within the hour
 *    (Helper\AttemptLimit::countOnce(), a row in the table of the attempts): a script which
 *    sends the request again and again adds one view an hour.
 *
 * **The answer** is a status and no body: 400 for a body which is not (1), and 204 for every
 * body which is - whether a view was counted or not. The answer is the same for every number,
 * so it does not say which numbers are images, which are published and which stand behind a
 * lock.
 */
final class ImageViews
{
    /** The longest body a request may have, in bytes: `{"id":<a number of the column>}` with room to spare. */
    public const BODY = 64;

    /** The status of a request whose body names an image, counted or not. */
    public const TAKEN = 204;

    /** The status of a request whose body names nothing. */
    public const MALFORMED = 400;

    /**
     * Counts one view of the image a body names, when its sender may count it.
     *
     * @param string $body the body of the request as it came
     *
     * @return int the status of the answer, TAKEN or MALFORMED; the answer has no body
     */
    public static function count(string $body): int
    {
        $id = self::idOf($body);
        if ($id === null) {
            return self::MALFORMED;
        }

        try {
            if (Container::csrf()->fromThisSite()) {
                $image = FileFactory::getInstance()->getFileById($id);
                // the hour of the origin last: a view which is refused spends nothing
                if ($image instanceof File && ImageAccess::getInstance()->canSee($image)->allowed && AttemptLimit::countOnce('view:' . $id)) {
                    $image->countHit();
                }
            }
        } catch (\Throwable $problem) {
            // an image of a kind the platform does not carry, a row without its event: not counted
        }

        return self::TAKEN;
    }

    /**
     * The number of the image a body names; null for every body which is not one object with
     * the one member `id`, a whole number above 0.
     */
    public static function idOf(string $body): ?int
    {
        if ($body === '' || \strlen($body) > self::BODY) {
            return null;
        }
        $read = json_decode($body, true);
        if (!\is_array($read) || array_keys($read) !== ['id']) {
            return null;
        }
        $id = $read['id'];
        if (\is_string($id) && preg_match('/^[1-9][0-9]{0,17}$/', $id)) {
            $id = (int) $id;
        }

        return \is_int($id) && $id > 0 ? $id : null;
    }
}
