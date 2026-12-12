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
use Svenbluege\Component\Eventgallery\Site\Library\Database\KeptDelete;

defined('ABSPATH') || exit;

/**
 * The rules of the record of a format group: what its row in #__eventgallery_imagetypegroup gets
 * whoever stores or deletes it, on every platform (architecture/platform-ports.md, "Records").
 * Joomla stores it through the model of the form (Administrator\Model\ImagetypegroupModel), which
 * asks these rules; the WordPress plugin asks them in the generic save path of its records adapter
 * (table(), isId(), prepare()) and in the delete of its group list.
 *
 *  - A group has no published state a site owner can change, and nothing reads the column: it is
 *    always 1. A row stored with NULL posted "" into the integer column on the next save, and the
 *    save failed.
 *  - A copy (Save as Copy) is named "Prints (2)" - the first such name no group has
 *    (Database\CopyName).
 *  - A group with formats is not deleted: its formats would lose their tab in the format dialog,
 *    and buyers could no longer reach them. It is kept with one sentence which names it and its
 *    formats (Database\KeptDelete); the other groups of the request are deleted.
 *
 * See documentation_internal/concepts/format-screens.md, "Deleting a group".
 */
final class FormatGroupRecord
{
    /** The table of the format groups. */
    public const TABLE = '#__eventgallery_imagetypegroup';

    /** The key of a row. */
    public const KEY = 'id';

    /** The record of a format group, by the name the application stores it under => its table. */
    public const TABLES = ['Imagetypegroup' => self::TABLE];

    /** The sentence of a kept group: a plural with the number of formats and the internal name. */
    public const KEPT = 'COM_EVENTGALLERY_IMAGETYPEGROUP_DELETE_HAS_FORMATS';

    /** The sentence when no group of the request was deleted. */
    public const NOTHING = 'COM_EVENTGALLERY_IMAGETYPEGROUP_DELETE_NOTHING';

    /**
     * The table of the record of a name.
     *
     * @return string|null null for a name which is no format group
     */
    public static function table(string $name): ?string
    {
        return self::TABLES[$name] ?? null;
    }

    /**
     * Whether a text can be the id of a format group: a whole number of decimal digits, which the
     * database counts.
     */
    public static function isId(string $id): bool
    {
        return ctype_digit($id);
    }

    /**
     * What a row gets before it is written: the state 1.
     *
     * @param object $row the row: a table object of Joomla, or a plain object
     */
    public static function prepare(object $row): void
    {
        $row->published = 1;
    }

    /**
     * The data of a group saved as a copy: a name of its own.
     *
     * @param array<string, mixed> $data  the posted fields of the form
     * @param string[]             $names the names of the groups there are (names())
     * @return array<string, mixed>
     */
    public static function copy(array $data, array $names): array
    {
        $data['name'] = CopyName::nameOfACopy((string) ($data['name'] ?? ''), $names);

        return $data;
    }

    /**
     * The names of the groups there are.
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
     * How many formats each of the groups holds: one count per group, the id bound as a whole
     * number.
     *
     * @param int[] $ids
     * @return array<int, int> by the id of a group with formats; a group without formats is not named
     */
    public static function formatsPerGroup(array $ids): array
    {
        $db = Container::get(DatabaseInterface::class);
        $counts = [];
        foreach ($ids as $id) {
            $id = (int) $id;
            $count = (int) $db->setQuery($db->getQuery(true)
                ->select('COUNT(*)')
                ->from($db->quoteName(FormatRecord::TABLE))
                ->where($db->quoteName('imagetypegroupid') . ' = :id')
                ->bind(':id', $id, ParameterType::INTEGER))
                ->loadResult();
            if ($count > 0) {
                $counts[$id] = $count;
            }
        }

        return $counts;
    }

    /**
     * The groups of a delete which go, and the sentences of those which are kept because they
     * hold formats, both in the order of the ids. The sentence names the internal name of the
     * group and the number of its formats.
     *
     * @param int[] $ids the checked groups
     * @return array{0: int[], 1: string[]}
     */
    public static function keptDelete(array $ids): array
    {
        return KeptDelete::split($ids, self::formatsPerGroup($ids), [self::class, 'name'], self::KEPT);
    }

    /** The internal name of a group; '' for an id nobody has. */
    public static function name(int $id): string
    {
        $db = Container::get(DatabaseInterface::class);

        return (string) $db->setQuery($db->getQuery(true)
            ->select($db->quoteName('name'))
            ->from($db->quoteName(self::TABLE))
            ->where($db->quoteName(self::KEY) . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER))
            ->loadResult();
    }
}
