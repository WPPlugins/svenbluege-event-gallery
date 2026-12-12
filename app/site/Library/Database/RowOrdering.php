<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Database;

use Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface;
use Svenbluege\Eventgallery\Vendor\Joomla\Database\ParameterType;

defined('ABSPATH') || exit;

/**
 * The order of a small list - format sets, payment and shipping methods, surcharges, watermarks:
 * the column `ordering`, which the arrows of the list change one place at a time. A move needs
 * distinct numbers: the shipped rows have none, and older saves could share one. So the rows are
 * numbered 1..n in the order the list shows them first, when one has none or two share one.
 *
 * The models of the Joomla backend ask the numbering before Joomla's Table::move()
 * (Model\NumberedOrderingTrait); the list tasks of the WordPress plugin ask the whole move.
 * concepts/backend-design.md, "Small lists".
 */
final class RowOrdering
{
    /**
     * Gives every row of the table a distinct ordering 1..n in the order of the list, if one of
     * them has none or two share one. Nothing changes otherwise.
     *
     * @param DatabaseInterface|object $db    the database (a test hands one which records)
     * @param string                   $table the table, not quoted
     * @param string[]|null            $order the ORDER BY of the list, quoted; null: ordering, id
     */
    public static function number(object $db, string $table, ?array $order = null): void
    {
        self::positions($db, $table, $order);
    }

    /**
     * Moves one row one place up (-1) or down (+1): it swaps its position with the row next to
     * it in the order of the list, after the rows are numbered (number()). At an end of the list,
     * and for a row the table does not have, nothing moves.
     *
     * @param DatabaseInterface|object $db
     * @param string[]|null            $order the ORDER BY of the list, quoted; null: ordering, id
     */
    public static function move(object $db, string $table, int $id, int $delta, ?array $order = null): void
    {
        $positions = self::positions($db, $table, $order);
        $ids = array_keys($positions);
        $at = array_search($id, $ids, true);
        if ($at === false || $delta === 0 || !isset($ids[$at + $delta])) {
            return;
        }

        $other = $ids[$at + $delta];
        self::place($db, $table, $id, $positions[$other]);
        self::place($db, $table, $other, $positions[$id]);
    }

    /**
     * The position of every row, by its id, in the order of the list; the rows are numbered first
     * when one has no position or two share one.
     *
     * @return array<int, int>
     */
    private static function positions(object $db, string $table, ?array $order): array
    {
        $rows = $db->setQuery(
            $db->getQuery(true)
                ->select([$db->quoteName('id'), $db->quoteName('ordering')])
                ->from($db->quoteName($table))
                ->order($order ?? [$db->quoteName('ordering'), $db->quoteName('id')])
        )->loadObjectList();

        $orderings = array_map(static fn (object $row): ?int => $row->ordering === null ? null : (int) $row->ordering, $rows);
        $numbered = !\in_array(null, $orderings, true) && \count(array_unique($orderings)) === \count($orderings);

        $positions = [];
        foreach ($rows as $index => $row) {
            $positions[(int) $row->id] = $numbered ? (int) $row->ordering : $index + 1;
            if (!$numbered) {
                self::place($db, $table, (int) $row->id, $index + 1);
            }
        }

        return $positions;
    }

    private static function place(object $db, string $table, int $id, int $ordering): void
    {
        $db->setQuery(
            $db->getQuery(true)
                ->update($db->quoteName($table))
                ->set($db->quoteName('ordering') . ' = :ordering')
                ->where($db->quoteName('id') . ' = :id')
                ->bind(':ordering', $ordering, ParameterType::INTEGER)
                ->bind(':id', $id, ParameterType::INTEGER)
        )->execute();
    }
}
