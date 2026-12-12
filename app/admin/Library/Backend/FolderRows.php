<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Administrator\Library\Backend;

use Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FolderTypeFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\AddResult;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\Folder;

defined('ABSPATH') || exit;

/**
 * The events of a maintenance screen, as its item list wants them.
 *
 * Sync Database and the Thumbnail Generator list the same events and let them be searched,
 * filtered and ordered by the same things, so they describe an event the same way. A row carries
 * what the events list shows of an event - its localized name, the folder it lives in and its
 * date - plus the storage it comes from (the same name the events list gives as the source of an
 * event, so the filter reads the same on both screens), whether the database knows it, and the
 * raw date the list is ordered by.
 *
 * Shared code: the date is written by the dates port with the format key of the language
 * (DATE_FORMAT_LC3), the null date is the one of the database of the container. The JSON is the
 * one Helper\BatchrunHelper::folderRows() wrote before, byte for byte.
 */
final class FolderRows
{
    /** The format of the date of a row: a key of the language, as the events list writes a date. */
    public const DATE_FORMAT = 'DATE_FORMAT_LC3';

    /**
     * @param AddResult[]   $newFolders      what the storage has and the database does not
     * @param iterable|null $existingFolders the events the database knows (Folder)
     *
     * @return array<int, array<string, mixed>>
     */
    public static function of(array $newFolders, $existingFolders): array
    {
        $rows = [];

        foreach ($newFolders as $newFolder) {
            $rows[] = [
                'foldername' => $newFolder->foldername,
                // the database does not know this folder yet, so it has neither a name nor a
                // date of its own; the row falls back to the folder name
                'name' => '',
                'date' => '',
                'datetext' => '',
                'error' => $newFolder->error,
                // no plain folder name: no event to tick, the end of a run names it
                'skipped' => $newFolder->isSkipped(),
                'isNew' => true,
                'foldertype' => $newFolder->getFoldertype(),
                'storage' => self::storageName($newFolder->getFoldertype()),
            ];
        }

        if (is_iterable($existingFolders)) {
            foreach ($existingFolders as $folder) {
                /** @var Folder $folder */
                $date = $folder->getDate();

                $rows[] = [
                    'foldername' => $folder->getFolderName(),
                    'name' => $folder->getDisplayName(),
                    // the raw value stays, because the list is ordered by it - "01 October
                    // 2013" would order by the name of the month
                    'date' => self::hasDate($date) ? $date : '',
                    'datetext' => self::dateText($date),
                    'error' => null,
                    'skipped' => false,
                    'isNew' => false,
                    'foldertype' => $folder->getFolderType()->getId(),
                    'storage' => $folder->getFolderType()->getDisplayName(),
                ];
            }
        }

        return $rows;
    }

    /**
     * Whether that is a date somebody set.
     *
     * The column is `datetime DEFAULT NULL`, but `LocalFolder::addNewFolder()` writes an empty
     * string when the folder name carries no date, so a row can hold the null date of the
     * database as well as null.
     */
    private static function hasDate($date): bool
    {
        if (empty($date)) {
            return false;
        }

        $nullDate = Container::get(DatabaseInterface::class)->getNullDate();

        return $date !== $nullDate && strpos((string) $date, '0000-00-00') !== 0;
    }

    /**
     * The event date, written the way the events list writes it. The formatting belongs to the
     * server and not to the browser: the value is stored in UTC and only the server knows the
     * time zone of the user and the date format of their language. The empty case never
     * reaches the dates port - an empty input means "now" to the date class of Joomla.
     */
    private static function dateText($date): string
    {
        if (!self::hasDate($date)) {
            return '';
        }

        return Container::dates()->format((string) $date, self::DATE_FORMAT);
    }

    /** @return string the display name of that kind of storage */
    private static function storageName($foldertype): string
    {
        $type = FolderTypeFactory::getInstance()->getFolderTypeById($foldertype);

        return $type ? $type->getDisplayName() : '';
    }
}
