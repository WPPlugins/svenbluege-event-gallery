<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Format;

use Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface;
use Svenbluege\Eventgallery\Vendor\Joomla\Database\ParameterType;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Database\CopyName;

defined('ABSPATH') || exit;

/**
 * The rules of the record of a format: what its row in #__eventgallery_imagetype gets whoever
 * stores it, on every platform (architecture/platform-ports.md, "Records"). Joomla stores it
 * through the model of the form (Administrator\Model\ImagetypeModel), which asks these rules; the
 * WordPress plugin asks them in the generic save path of its records adapter (table(), isId(),
 * prepare()).
 *
 *  - A new row which names no state starts unpublished: 0, never the NULL the table defaults to.
 *    A stored row keeps its state.
 *  - An emptied number - free quantity, price cap, maximum order quantity, tax rate - is 0, not an
 *    empty text in a number column. No quantity prices is an empty text.
 *  - A copy (Save as Copy) is named "Print 5x7 Premium (2)" - the first such name no format has
 *    (Database\CopyName) - and starts unpublished: buyers get it only once the owner has checked
 *    and published it.
 *  - A deleted format leaves every set: its rows in #__eventgallery_imagetypeset_imagetype go.
 *  - A new format opened with "New format in this group" starts in that group, when the group
 *    exists.
 *
 * See documentation_internal/concepts/format-screens.md, "The rules the code keeps".
 */
final class FormatRecord
{
    /** The table of the formats. */
    public const TABLE = '#__eventgallery_imagetype';

    /** The key of a row. */
    public const KEY = 'id';

    /** The record of a format, by the name the application stores it under => its table. */
    public const TABLES = ['Imagetype' => self::TABLE];

    /** The rows which put a format into a set. */
    public const SET_ROWS = '#__eventgallery_imagetypeset_imagetype';

    /** The table of the format groups. */
    public const GROUPS = '#__eventgallery_imagetypegroup';

    /** The columns of numbers a site owner may empty: an empty one is stored as 0. */
    public const NUMBERS = ['freequantity', 'flatprice', 'maxorderquantity', 'taxrate'];

    /**
     * The table of the record of a name.
     *
     * @return string|null null for a name which is no format
     */
    public static function table(string $name): ?string
    {
        return self::TABLES[$name] ?? null;
    }

    /**
     * Whether a text can be the id of a format: a whole number of decimal digits, which the
     * database counts.
     */
    public static function isId(string $id): bool
    {
        return ctype_digit($id);
    }

    /**
     * What a row gets before it is written: the state of a new row which names none, 0 for an
     * emptied number, an empty text for no quantity prices.
     *
     * @param object $row the row: a table object of Joomla, or a plain object
     */
    public static function prepare(object $row): void
    {
        if (empty($row->{self::KEY}) && (!isset($row->published) || $row->published === '')) {
            $row->published = 0;
        }

        foreach (self::NUMBERS as $column) {
            if (isset($row->$column) && \is_string($row->$column) && trim($row->$column) === '') {
                $row->$column = 0;
            }
        }

        if (property_exists($row, 'scaleprice') && ($row->scaleprice === null || (\is_string($row->scaleprice) && trim($row->scaleprice) === ''))) {
            $row->scaleprice = '';
        }
    }

    /**
     * The data of a format saved as a copy: a name of its own and unpublished.
     *
     * @param array<string, mixed> $data  the posted fields of the form
     * @param string[]             $names the names of the formats there are (names())
     * @return array<string, mixed>
     */
    public static function copy(array $data, array $names): array
    {
        $data['name'] = CopyName::nameOfACopy((string) ($data['name'] ?? ''), $names);
        $data['published'] = 0;

        return $data;
    }

    /**
     * The names of the formats there are.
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
     * Takes a deleted format out of every set: its rows in the sets go. Who deleted the row of the
     * format calls it.
     */
    public static function removeFromSets(int $id): void
    {
        $db = Container::get(DatabaseInterface::class);
        $db->setQuery($db->getQuery(true)
            ->delete($db->quoteName(self::SET_ROWS))
            ->where($db->quoteName('imagetypeid') . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER))
            ->execute();
    }

    /**
     * The group a new format starts in when the address names one (`imagetypegroupid`, carried by
     * "New format in this group"): the group, when it exists.
     *
     * @return int|null null for no group, or one which does not exist
     */
    public static function groupOf(int $groupId): ?int
    {
        if ($groupId <= 0) {
            return null;
        }

        $db = Container::get(DatabaseInterface::class);
        $exists = (int) $db->setQuery($db->getQuery(true)
            ->select('COUNT(*)')
            ->from($db->quoteName(self::GROUPS))
            ->where($db->quoteName('id') . ' = :id')
            ->bind(':id', $groupId, ParameterType::INTEGER))
            ->loadResult();

        return $exists > 0 ? $groupId : null;
    }
}
