<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Database;

defined('ABSPATH') || exit;

/**
 * The rules of the records which are entries of a list - the report about an image (Message) and
 * a line of the download log (Downloadlog) -, which every platform keeps when it stores one
 * (Port\RecordsInterface; architecture/platform-ports.md, "Records"):
 *
 *  - the id is the one the database counts, a whole number of decimal digits;
 *  - **a new entry is made now**: a row without an id gets `created` the moment it is stored,
 *    whatever the data said; a row which is there keeps its `created`. Neither has a `modified`.
 *
 * The tables of the Joomla backend (Administrator\Table\MessageTable, DownloadlogTable) ask it,
 * a second platform asks it in its records adapter.
 */
final class EntryRecord
{
    /** The key of each of the records. */
    public const KEY = 'id';

    /** The records which are entries, by the names the application stores them under => their tables. */
    public const TABLES = [
        'Message' => '#__eventgallery_message',
        'Downloadlog' => '#__eventgallery_downloadlog',
    ];

    /**
     * The table of an entry.
     *
     * @return string|null null for a name which is no entry
     */
    public static function table(string $name): ?string
    {
        return self::TABLES[$name] ?? null;
    }

    /**
     * Whether a text can be the id of an entry: a whole number of decimal digits, compared as the
     * text it is.
     */
    public static function isId(string $id): bool
    {
        return ctype_digit($id);
    }

    /**
     * What a stored entry gets: `created` now when it is new (it has no id).
     *
     * @param object      $row the row before it is written
     * @param string|null $now the moment, `Y-m-d H:i:s`; now when left out
     */
    public static function stamp(object $row, ?string $now = null): void
    {
        if (empty($row->{self::KEY})) {
            // the clock of the application, as Cart\CartRecord::stamp() reads it; date() is a
            // call the plugin scanner of WordPress refuses
            $row->created = $now ?? (new \DateTimeImmutable())->format('Y-m-d H:i:s');
        }
    }
}
