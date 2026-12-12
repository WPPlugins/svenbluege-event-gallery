<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Administrator\Library\Report;

use Svenbluege\Component\Eventgallery\Administrator\Library\Event\EventListData;
use Svenbluege\Component\Eventgallery\Administrator\Library\File\FileListData;
use Svenbluege\Component\Eventgallery\Site\Library\Container;

defined('ABSPATH') || exit;

/**
 * What a row of the image reports shows besides the columns of its report: the thumbnail of the
 * image, the name of the image with its event, and the page of the image on the site. A row is
 * one of ImageReportListQuery: file_id, file_published and folder_id are NULL for what was
 * deleted since. See documentation_internal/concepts/image-reports.md, "The list".
 */
final class ImageReportListData
{
    /** The width the list asks for; the cell shows the thumbnail at 64 x 48. */
    public const THUMB_WIDTH = 104;

    /** The thumbnail of the reported image, or an empty string while it does not exist. */
    public static function thumbnail(object $item): string
    {
        return empty($item->file_id) ? '' : FileListData::thumbnail((string) $item->folder, (string) $item->file, self::THUMB_WIDTH);
    }

    /**
     * "Event / file", with the title of the event in the language of the backend while the event
     * exists (its column holds every language), else its folder name.
     */
    public static function name(object $item): string
    {
        $event = empty($item->folder_id) ? (string) $item->folder : EventListData::titleOf((string) $item->folder);

        return $event . ' / ' . (string) $item->file;
    }

    /**
     * The page of the image on the site, non-SEF below the root of the site. Only a published
     * image of an existing event has one, and only a platform which names the root: on WordPress
     * an image has an address only below a page which places it.
     *
     * @param string|null $root the root of the site with its slash at the end; null for none
     */
    public static function siteLink(object $item, ?string $root): string
    {
        if ($root === null || $root === '' || empty($item->file_id) || (int) $item->file_published !== 1 || empty($item->folder_id)) {
            return '';
        }

        return $root . 'index.php?option=com_eventgallery&view=singleimage&folder=' . rawurlencode((string) $item->folder)
            . '&file=' . rawurlencode((string) $item->file);
    }

    /** Whether visitors can report images (Options, *Image Reporting*). */
    public static function reportingOn(): bool
    {
        return (int) Container::settings()->all()->get('use_image_reporting', 0) === 1;
    }
}
