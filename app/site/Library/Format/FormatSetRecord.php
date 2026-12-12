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
use Svenbluege\Component\Eventgallery\Site\Library\Database\RowOrdering;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\AbstractFactory;

defined('ABSPATH') || exit;

/**
 * The rules of the record of a format set: what its row in #__eventgallery_imagetypeset, its
 * formats and the rows which use it get whoever stores, deletes or moves it, on every platform
 * (architecture/platform-ports.md, "Records"). Joomla stores it through the model of the form
 * (Administrator\Model\ImagetypesetModel), which asks these rules; the WordPress plugin asks them
 * in the generic save path of its records adapter (table(), isId(), prepare()) and in the tasks
 * of its set screens.
 *
 *  - A new row which names no state starts unpublished: 0, never the NULL the table defaults to.
 *    A new row which names no position goes behind the last set.
 *  - A copy (Save as Copy) is named "Expensive Image Set (2)" - the first such name no set has
 *    (Database\CopyName) - and starts unpublished, so that the event form does not offer two sets
 *    of the same name. It keeps the formats of the form.
 *  - The formats of a set are stored in the order they are posted, each once; the fallback is one
 *    of them - the chosen one, else the first. The old rows and the new ones change in one
 *    transaction.
 *  - A deleted set leaves nothing which points to it: its formats go, its events use the default
 *    set (NULL) and images with it as their own set use the set of their event again (-1). Rows
 *    left behind would make such images sell the default set.
 *  - One set at most is the default; "no default" changes nothing, as on Joomla.
 *  - The arrows move a set among the sets which are not the default: the default set is always
 *    first in the list, so a swap with it would change nothing a site owner sees.
 *
 * The factories keep the sets and their formats for the request; every write clears them. See
 * documentation_internal/concepts/format-screens.md, "The rules the code keeps".
 */
final class FormatSetRecord
{
    /** The table of the format sets. */
    public const TABLE = '#__eventgallery_imagetypeset';

    /** The key of a row. */
    public const KEY = 'id';

    /** The record of a format set, by the name the application stores it under => its table. */
    public const TABLES = ['Imagetypeset' => self::TABLE];

    /** The rows which put a format into a set. */
    public const FORMAT_ROWS = FormatRecord::SET_ROWS;

    /**
     * The table of the record of a name.
     *
     * @return string|null null for a name which is no format set
     */
    public static function table(string $name): ?string
    {
        return self::TABLES[$name] ?? null;
    }

    /**
     * Whether a text can be the id of a format set: a whole number of decimal digits, which the
     * database counts.
     */
    public static function isId(string $id): bool
    {
        return ctype_digit($id);
    }

    /**
     * What a row gets before it is written: the state 0 and a position behind the last set, each
     * for a new row which names none. A stored row keeps both.
     *
     * @param object $row the row: a table object of Joomla, or a plain object
     */
    public static function prepare(object $row): void
    {
        if (!empty($row->{self::KEY})) {
            return;
        }
        if (!isset($row->published) || $row->published === '') {
            $row->published = 0;
        }
        if (!isset($row->ordering) || $row->ordering === '') {
            $db = Container::get(DatabaseInterface::class);
            $max = $db->setQuery($db->getQuery(true)
                ->select('MAX(' . $db->quoteName('ordering') . ')')
                ->from($db->quoteName(self::TABLE)))
                ->loadResult();
            $row->ordering = (int) $max + 1;
        }
    }

    /**
     * The data of a set saved as a copy: a name of its own and unpublished.
     *
     * @param array<string, mixed> $data  the posted fields of the form
     * @param string[]             $names the names of the sets there are (names())
     * @return array<string, mixed>
     */
    public static function copy(array $data, array $names): array
    {
        $data['name'] = CopyName::nameOfACopy((string) ($data['name'] ?? ''), $names);
        $data['published'] = 0;

        return $data;
    }

    /**
     * The names of the sets there are.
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
     * The posted format ids as whole numbers, in their order, each once, without empty values. A set
     * saved without any format posts no key at all: a valid set which sells nothing.
     *
     * @param mixed $posted
     * @return int[]
     */
    public static function formatIds($posted): array
    {
        $ids = [];
        foreach ((array) $posted as $value) {
            $id = (int) $value;
            if ($id > 0 && !\in_array($id, $ids, true)) {
                $ids[] = $id;
            }
        }

        return $ids;
    }

    /**
     * The fallback format of a set: the chosen one if it is one of the formats of the set, else the
     * first format of the set, else none (0).
     *
     * @param int[] $formatIds
     * @param mixed $chosen
     */
    public static function fallbackId(array $formatIds, $chosen): int
    {
        $chosen = (int) $chosen;
        if (\in_array($chosen, $formatIds, true)) {
            return $chosen;
        }

        return $formatIds[0] ?? 0;
    }

    /**
     * Stores the formats of a set in the posted order with its fallback, in place of the ones it
     * had: the delete and the insert in one transaction. A failure rolls both back and is thrown on.
     *
     * @param mixed $posted the posted format ids (`imagetypes`)
     * @param mixed $chosen the posted fallback (`imagetypesdefault`)
     */
    public static function storeFormats(int $id, $posted, $chosen): void
    {
        $formatIds = self::formatIds($posted);
        $fallbackId = self::fallbackId($formatIds, $chosen);

        $db = Container::get(DatabaseInterface::class);
        $db->transactionStart();
        try {
            $db->setQuery($db->getQuery(true)
                ->delete($db->quoteName(self::FORMAT_ROWS))
                ->where($db->quoteName('imagetypesetid') . ' = :id')
                ->bind(':id', $id, ParameterType::INTEGER))
                ->execute();

            if (\count($formatIds) > 0) {
                $query = $db->getQuery(true)
                    ->insert($db->quoteName(self::FORMAT_ROWS))
                    ->columns([$db->quoteName('imagetypesetid'), $db->quoteName('imagetypeid'), $db->quoteName('ordering'), $db->quoteName('default')]);
                // every value a whole number of this method: nothing posted reaches the statement as text
                foreach ($formatIds as $ordering => $formatId) {
                    $query->values(implode(',', [$id, $formatId, $ordering, $formatId === $fallbackId ? 1 : 0]));
                }
                $db->setQuery($query)->execute();
            }
            $db->transactionCommit();
        } catch (\Throwable $e) {
            $db->transactionRollback();

            throw $e;
        } finally {
            // the factories read the formats of all sets once and keep them
            self::clearFactories();
        }
    }

    /**
     * Takes away what points to a deleted set: its formats, the set of its events (they use the
     * default set from then on) and the own set of single images (they use the set of their event
     * again, -1). Who deleted the row of the set calls it.
     */
    public static function deleteWhatPointsTo(int $id): void
    {
        $db = Container::get(DatabaseInterface::class);
        $db->setQuery($db->getQuery(true)
            ->delete($db->quoteName(self::FORMAT_ROWS))
            ->where($db->quoteName('imagetypesetid') . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER))
            ->execute();
        $db->setQuery($db->getQuery(true)
            ->update($db->quoteName('#__eventgallery_folder'))
            ->set($db->quoteName('imagetypesetid') . ' = NULL')
            ->where($db->quoteName('imagetypesetid') . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER))
            ->execute();
        $db->setQuery($db->getQuery(true)
            ->update($db->quoteName('#__eventgallery_file'))
            ->set($db->quoteName('imagetypesetid') . ' = -1')
            ->where($db->quoteName('imagetypesetid') . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER))
            ->execute();

        // the sets, their formats and the events the factories keep are those of before
        self::clearFactories();
    }

    /**
     * Makes one set the default: every default is cleared first. No set (null) changes nothing -
     * Joomla's star acts only on "default", and a set list always has a default set.
     */
    public static function makeDefault(?int $id): void
    {
        if ($id === null) {
            return;
        }

        $db = Container::get(DatabaseInterface::class);
        $db->setQuery($db->getQuery(true)
            ->update($db->quoteName(self::TABLE))
            ->set($db->quoteName('default') . ' = 0'))
            ->execute();
        $db->setQuery($db->getQuery(true)
            ->update($db->quoteName(self::TABLE))
            ->set($db->quoteName('default') . ' = 1')
            ->where($db->quoteName(self::KEY) . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER))
            ->execute();

        self::clearFactories();
    }

    /**
     * Moves a set one place up (-1) or down (+1) in the order of the list (Database\RowOrdering),
     * among the sets which are not the default: the default set does not move, and no set swaps
     * with it.
     */
    public static function move(int $id, int $delta): void
    {
        $db = Container::get(DatabaseInterface::class);
        $order = self::listOrder($db);
        $rows = (array) $db->setQuery($db->getQuery(true)
            ->select([$db->quoteName(self::KEY), $db->quoteName('default')])
            ->from($db->quoteName(self::TABLE))
            ->order($order))
            ->loadObjectList();

        $ids = array_map(static fn (object $row): int => (int) $row->{self::KEY}, $rows);
        $at = array_search($id, $ids, true);
        if ($at === false || !isset($rows[$at + $delta]) || (int) $rows[$at]->default === 1 || (int) $rows[$at + $delta]->default === 1) {
            return;
        }

        RowOrdering::move($db, self::TABLE, $id, $delta, $order);
        self::clearFactories();
    }

    /**
     * Drops the factories of the request, as AbstractFactory::clear() does, without loading that
     * class: it extends Joomla's Registry, which the core unit suite does not have.
     */
    private static function clearFactories(): void
    {
        Container::refreshInstancesOf(AbstractFactory::class);
    }

    /**
     * The order of the set list, which the select of the event form follows too: the default set
     * first, then by position and id.
     *
     * @param DatabaseInterface|object $db
     * @return string[] quoted
     */
    public static function listOrder(object $db): array
    {
        return [$db->quoteName('default') . ' DESC', $db->quoteName('ordering'), $db->quoteName('id')];
    }
}
