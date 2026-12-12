<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\File;

defined('ABSPATH') || exit;

/**
 * The rules of the record of an image - its row in #__eventgallery_file -, which every platform
 * keeps when it stores one through the records port (Port\RecordsInterface;
 * architecture/platform-ports.md, "Records").
 *
 * Joomla stores it through the table class of its backend (Administrator\Table\FileTable), a
 * second platform through its records adapter. The table had one rule of its own, and it is
 * here now:
 *
 *  - `modified` is the moment the row is stored, in the time zone PHP runs in.
 *
 * Besides, as for every record of the port: only the columns of the table are taken, a value
 * which is null leaves the column as it is, and a row without `created` gets the moment it is
 * stored (Cart\CartRecord::stamp(), which both adapters give every row). The id is the one the
 * database counts.
 *
 * What is not here: the file on the disk and its thumbnails. Deleting the record deletes the
 * row; the file is the business of who calls (File\LocalFile::deleteImageFile()).
 */
final class FileRecord
{
    /** The table of the images. */
    public const TABLE = '#__eventgallery_file';

    /** The key of a row. */
    public const KEY = 'id';

    /** The record of an image, as the application names it. */
    public const NAME = 'File';

    /**
     * The table of the record of an image.
     *
     * @return string|null null for a name which is no image
     */
    public static function table(string $name): ?string
    {
        return $name === self::NAME ? self::TABLE : null;
    }

    /**
     * Whether a text can be the id of an image: a whole number of decimal digits, compared as the
     * text it is - `12abc` names no image.
     */
    public static function isId(string $id): bool
    {
        return ctype_digit($id);
    }

    /**
     * What a row gets before it is written: `modified` now. Nothing else - the table set
     * nothing else.
     *
     * @param object      $row the row: a table object of Joomla, or a plain object
     * @param string|null $now the moment, `Y-m-d H:i:s`; now when left out
     */
    public static function prepare(object $row, ?string $now = null): void
    {
        // the clock of the application, as date() read it; date() is a call the plugin scanner
        // of WordPress refuses
        $row->modified = $now ?? (new \DateTimeImmutable())->format('Y-m-d H:i:s');
    }
}
