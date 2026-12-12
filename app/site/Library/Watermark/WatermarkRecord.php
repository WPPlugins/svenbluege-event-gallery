<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Watermark;

use Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Database\CopyName;

defined('ABSPATH') || exit;

/**
 * The rules of the record of a watermark: what its row in #__eventgallery_watermark gets
 * whoever stores it, on every platform (architecture/platform-ports.md, "Records"). Joomla
 * stores it through the table class of its backend (Administrator\Table\WatermarkTable) and the
 * model of the form (Administrator\Model\WatermarkModel), which ask these rules; a second
 * platform asks them in the generic save path of its records adapter (table(), isId(),
 * prepare()).
 *
 *  - `modified` is the moment the row is stored, in the time zone PHP runs in, as the table
 *    wrote it with date().
 *  - A row which names no position (`ordering`) goes behind the last watermark.
 *  - A copy (Save as Copy) is named "Logo (2)" - the first such name no watermark has
 *    (Database\CopyName) -, starts unpublished and not as the default, and goes behind the
 *    last.
 *  - One watermark at most is the default; none is a valid state.
 *
 * `created` is set by nothing, as before. See documentation_internal/concepts/watermarks.md.
 */
final class WatermarkRecord
{
    /** The table of the watermarks. */
    public const TABLE = '#__eventgallery_watermark';

    /** The key of a row. */
    public const KEY = 'id';

    /** The record of a watermark, by the name the application stores it under => its table. */
    public const TABLES = ['Watermark' => self::TABLE];

    /**
     * The table of the record of a name.
     *
     * @return string|null null for a name which is no watermark
     */
    public static function table(string $name): ?string
    {
        return self::TABLES[$name] ?? null;
    }

    /**
     * Whether a text can be the id of a watermark: a whole number of decimal digits, which the
     * database counts.
     */
    public static function isId(string $id): bool
    {
        return ctype_digit($id);
    }

    /**
     * What a row gets before it is written: the moment it is stored, and a position behind the
     * last watermark when it names none.
     *
     * @param object      $row  the row: a table object of Joomla, or a plain object
     * @param callable    $next fn (): int - the position behind the last watermark; asked only
     *                          for a row which names no position (next())
     * @param string|null $now  the moment, `Y-m-d H:i:s`; now when left out
     */
    public static function prepare(object $row, callable $next, ?string $now = null): void
    {
        // the clock of the application, as Folder\FolderRecord reads it; date() is a call the
        // plugin scanner of WordPress refuses
        $row->modified = $now ?? (new \DateTimeImmutable())->format('Y-m-d H:i:s');

        if (empty($row->ordering)) {
            $row->ordering = (int) $next();
        }
    }

    /**
     * The position behind the last watermark: the highest one plus one, 1 for the first.
     */
    public static function next(): int
    {
        $db = Container::get(DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->select('MAX(' . $db->quoteName('ordering') . ')')
            ->from($db->quoteName(self::TABLE));

        return (int) $db->setQuery($query)->loadResult() + 1;
    }

    /**
     * The data of a watermark saved as a copy: a name of its own, unpublished, not the default,
     * and no position, so that prepare() puts it behind the last.
     *
     * @param array<string, mixed> $data  the posted fields of the form
     * @param string[]             $names the names of the watermarks there are (names())
     * @return array<string, mixed>
     */
    public static function copy(array $data, array $names): array
    {
        $data['name'] = CopyName::nameOfACopy((string) ($data['name'] ?? ''), $names);
        $data['published'] = 0;
        $data['default'] = 0;
        $data['ordering'] = null;

        return $data;
    }

    /**
     * The names of the watermarks there are.
     *
     * @return string[]
     */
    public static function names(): array
    {
        $db = Container::get(DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->select($db->quoteName('name'))
            ->from($db->quoteName(self::TABLE));

        return array_map('strval', (array) $db->setQuery($query)->loadColumn());
    }

    /**
     * Makes one watermark the default, or none: every default is cleared first.
     *
     * @param int|null $id the watermark, null for no default
     */
    public static function makeDefault(?int $id): void
    {
        $db = Container::get(DatabaseInterface::class);

        $db->setQuery($db->getQuery(true)
            ->update($db->quoteName(self::TABLE))
            ->set($db->quoteName('default') . ' = 0'))
            ->execute();

        if ($id === null) {
            return;
        }

        $db->setQuery($db->getQuery(true)
            ->update($db->quoteName(self::TABLE))
            ->set($db->quoteName('default') . ' = 1')
            ->where($db->quoteName(self::KEY) . ' = :id')
            ->bind(':id', $id))
            ->execute();
    }
}
