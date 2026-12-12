<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Administrator\Library\Downloadlog;

use Svenbluege\Component\Eventgallery\Administrator\Library\Event\EventListData;
use Svenbluege\Component\Eventgallery\Administrator\Library\File\FileListData;
use Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main;

defined('ABSPATH') || exit;

/**
 * What a row of the download log shows besides the columns of its entry: the thumbnail of the
 * image and the event. A row is one of DownloadlogListQuery: folder_id and file_id are NULL for an
 * event or an image which was deleted since. See documentation_internal/concepts/download-log.md,
 * "The list".
 */
final class DownloadlogListData
{
    /** The width the list asks for; the cell shows the thumbnail at 64 x 48. */
    public const THUMB_WIDTH = 104;

    /** The thumbnail of the image of an entry, or an empty string while it does not exist. */
    public static function thumbnail(object $item): string
    {
        return empty($item->file_id) ? '' : FileListData::thumbnail((string) $item->folder, (string) $item->file, self::THUMB_WIDTH);
    }

    /** The title of the event in the language of the backend while it exists, else its folder name. */
    public static function event(object $item): string
    {
        return empty($item->folder_id) ? (string) $item->folder : EventListData::titleOf((string) $item->folder);
    }

    /** Whether downloads are logged (Options, *Use Download Log*). */
    public static function loggingOn(): bool
    {
        return (bool) Main::getInstance()->getGeneral()->isDownloadLogEnabled();
    }
}
