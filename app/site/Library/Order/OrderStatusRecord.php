<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Order;

use Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface;
use Svenbluege\Eventgallery\Vendor\Joomla\Database\ParameterType;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Database\CopyName;
use Svenbluege\Component\Eventgallery\Site\Library\Database\KeptDelete;
use Svenbluege\Component\Eventgallery\Site\Library\Database\Localizablestring;
use Svenbluege\Component\Eventgallery\Site\Library\Database\RowOrdering;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\OrderStatusFactory;

defined('ABSPATH') || exit;

/**
 * The rules of the record of an order status: what its row in #__eventgallery_orderstatus gets
 * whoever stores, deletes or moves it, on every platform (architecture/platform-ports.md,
 * "Records"). Joomla stores it through the model of the form (Administrator\Model\OrderstatusModel),
 * which asks these rules; the WordPress plugin asks them in the generic save path of its records
 * adapter (table(), isId(), prepare()) and in the hooks of its status screens.
 *
 *  - A system status (systemmanaged: the statuses Event Gallery and the payment plugins find by
 *    their internal name) keeps its internal name and its type whatever is posted; the form shows
 *    both disabled with a hint why.
 *  - A copy (Save as Copy) is named "paid (2)" - the first such name no status has
 *    (Database\CopyName) -, is neither the default nor a system status and goes behind the last
 *    status.
 *  - A row without a position goes behind the last status.
 *  - The default is one per type and only an order status which is no system status: the default of
 *    a new order. A payment or a shipping status, a system status and no status (null) change
 *    nothing.
 *  - A delete never takes a system status, and keeps a status which an order has as its order,
 *    payment or shipping status, with one sentence per kept status (Database\KeptDelete): the
 *    orders would lose their status without a word.
 *  - The arrows move a status within its type: the list groups the statuses by type, and all types
 *    share the column `ordering`.
 *
 * OrderStatusFactory keeps the statuses for the request; every write here clears it. See
 * documentation_internal/concepts/order-screens.md.
 */
final class OrderStatusRecord
{
    /** The table of the order statuses. */
    public const TABLE = '#__eventgallery_orderstatus';

    /** The key of a row. */
    public const KEY = 'id';

    /** The record of an order status, by the name the application stores it under => its table. */
    public const TABLES = ['Orderstatus' => self::TABLE];

    /** The fields of a system status which nobody changes. */
    public const SYSTEM_FIELDS = ['name', 'type'];

    /** The hint of a field of a system status which nobody changes. */
    public const FIXED = 'COM_EVENTGALLERY_ORDERSTATUS_SYSTEM_FIXED';

    /** The sentence of a kept status: a plural with the number of its orders and its name. */
    public const KEPT = 'COM_EVENTGALLERY_ORDERSTATUSES_N_ORDERS_KEEP';

    /** The sentence when nothing was deleted and no status was kept for its orders. */
    public const NOTHING = 'COM_EVENTGALLERY_ORDERSTATUSES_NONE_DELETED';

    /** The type of the statuses of an order (OrderStatus::TYPE_ORDER), which alone has a default. */
    private const TYPE_ORDER = 0;

    /**
     * The table of the record of a name.
     *
     * @return string|null null for a name which is no order status
     */
    public static function table(string $name): ?string
    {
        return self::TABLES[$name] ?? null;
    }

    /**
     * Whether a text can be the id of an order status: a whole number of decimal digits, which the
     * database counts.
     */
    public static function isId(string $id): bool
    {
        return ctype_digit($id);
    }

    /**
     * What a row gets before it is written: a position behind the last status when it has none.
     *
     * @param object $row the row: a table object of Joomla, or a plain object
     */
    public static function prepare(object $row): void
    {
        if (!empty($row->ordering)) {
            return;
        }
        $db = Container::get(DatabaseInterface::class);
        $max = $db->setQuery($db->getQuery(true)
            ->select('MAX(' . $db->quoteName('ordering') . ')')
            ->from($db->quoteName(self::TABLE)))
            ->loadResult();
        $row->ordering = (int) $max + 1;
    }

    /** Whether a saved status is a system status. */
    public static function isSystemStatus(int $id): bool
    {
        $row = self::row($id);

        return $row !== null && (int) $row->systemmanaged === 1;
    }

    /**
     * The form of a system status: its internal name and its type not required, disabled and with
     * the hint why. The form of any other status stays as it is.
     *
     * @param object $form a form of Joomla or of the form engine (setFieldAttribute())
     */
    public static function fixSystemFields(object $form, int $id): void
    {
        if (!self::isSystemStatus($id)) {
            return;
        }
        foreach (self::SYSTEM_FIELDS as $field) {
            $form->setFieldAttribute($field, 'required', 'false');
            $form->setFieldAttribute($field, 'disabled', 'true');
            $form->setFieldAttribute($field, 'description', self::FIXED);
        }
    }

    /**
     * The data of a save of a system status with its stored internal name and type; the data of any
     * other status as they are.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public static function keepSystemFields(array $data, int $id): array
    {
        $row = self::row($id);
        if ($row === null || (int) $row->systemmanaged !== 1) {
            return $data;
        }
        foreach (self::SYSTEM_FIELDS as $field) {
            $data[$field] = $row->$field;
        }

        return $data;
    }

    /**
     * The data of a status saved as a copy: a name of its own, not the default, no system status,
     * behind the last status.
     *
     * @param array<string, mixed> $data  the posted fields of the form
     * @param string[]             $names the names of the statuses there are (names())
     * @return array<string, mixed>
     */
    public static function copy(array $data, array $names): array
    {
        $data['name'] = CopyName::nameOfACopy((string) ($data['name'] ?? ''), $names);
        $data['default'] = 0;
        $data['systemmanaged'] = 0;
        $data['ordering'] = null;

        return $data;
    }

    /**
     * The internal names of the statuses there are.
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
     * Makes an order status which is no system status the default of its type: the default of the
     * type is cleared first. Any other status and no status (null) change nothing - the star is
     * never offered there, only a forged request gets there.
     */
    public static function makeDefault(?int $id): void
    {
        $row = $id === null ? null : self::row($id);
        if ($row === null || (int) $row->systemmanaged === 1 || (int) $row->type !== self::TYPE_ORDER) {
            return;
        }

        $type = (int) $row->type;
        $db = Container::get(DatabaseInterface::class);
        $db->setQuery($db->getQuery(true)
            ->update($db->quoteName(self::TABLE))
            ->set($db->quoteName('default') . ' = 0')
            ->where($db->quoteName('type') . ' = :type')
            ->bind(':type', $type, ParameterType::INTEGER))
            ->execute();
        $db->setQuery($db->getQuery(true)
            ->update($db->quoteName(self::TABLE))
            ->set($db->quoteName('default') . ' = 1')
            ->where($db->quoteName(self::KEY) . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER))
            ->execute();

        self::clearFactory();
    }

    /**
     * How many orders have each of the statuses, as their order, payment or shipping status: one
     * count per status, the id bound as a whole number.
     *
     * @param int[] $ids
     * @return array<int, int> by the id of a status with orders; a status without orders is not named
     */
    public static function ordersPerStatus(array $ids): array
    {
        $db = Container::get(DatabaseInterface::class);
        $counts = [];
        foreach ($ids as $id) {
            $id = (int) $id;
            $count = (int) $db->setQuery($db->getQuery(true)
                ->select('COUNT(*)')
                ->from($db->quoteName('#__eventgallery_order'))
                ->where('(' . $db->quoteName('orderstatusid') . ' = :order OR ' . $db->quoteName('paymentstatusid') . ' = :payment OR '
                    . $db->quoteName('shippingstatusid') . ' = :shipping)')
                ->bind(':order', $id, ParameterType::INTEGER)
                ->bind(':payment', $id, ParameterType::INTEGER)
                ->bind(':shipping', $id, ParameterType::INTEGER))
                ->loadResult();
            if ($count > 0) {
                $counts[$id] = $count;
            }
        }

        return $counts;
    }

    /**
     * The statuses of a delete which go, and the sentences of those which are kept because orders
     * have them, both in the order of the ids. A system status and an id nobody has are in neither:
     * they are never deleted, without a sentence.
     *
     * @param int[] $ids the checked statuses
     * @return array{0: int[], 1: string[]}
     */
    public static function keptDelete(array $ids): array
    {
        $candidates = [];
        foreach ($ids as $id) {
            $row = self::row((int) $id);
            if ($row !== null && (int) $row->systemmanaged !== 1) {
                $candidates[] = (int) $id;
            }
        }

        return KeptDelete::split($candidates, self::ordersPerStatus($candidates), [self::class, 'name'], self::KEPT);
    }

    /**
     * The name of a status as a sentence names it: the display name in the language of the request
     * without tags, else the internal name; '' for an id nobody has.
     */
    public static function name(int $id): string
    {
        $row = self::row($id);
        if ($row === null) {
            return '';
        }
        $display = trim(Container::textFilter()->withoutTags((string) (new Localizablestring($row->displayname))->get()));

        return $display !== '' ? $display : (string) $row->name;
    }

    /**
     * Moves a status one place up (-1) or down (+1) among the statuses of its type, in the order of
     * the list (Database\RowOrdering): at the first or the last status of its type nothing moves.
     */
    public static function move(int $id, int $delta): void
    {
        $db = Container::get(DatabaseInterface::class);
        $order = [$db->quoteName('type'), $db->quoteName('ordering'), $db->quoteName(self::KEY)];
        $rows = (array) $db->setQuery($db->getQuery(true)
            ->select([$db->quoteName(self::KEY), $db->quoteName('type')])
            ->from($db->quoteName(self::TABLE))
            ->order($order))
            ->loadObjectList();

        $ids = array_map(static fn (object $row): int => (int) $row->{self::KEY}, $rows);
        $at = array_search($id, $ids, true);
        if ($at === false || !isset($rows[$at + $delta]) || (int) $rows[$at + $delta]->type !== (int) $rows[$at]->type) {
            return;
        }

        RowOrdering::move($db, self::TABLE, $id, $delta, $order);
        self::clearFactory();
    }

    /** The stored row of a status: its name, type, display name and whether it is a system status. */
    private static function row(int $id): ?object
    {
        if ($id < 1) {
            return null;
        }
        $db = Container::get(DatabaseInterface::class);

        return $db->setQuery($db->getQuery(true)
            ->select([$db->quoteName('name'), $db->quoteName('type'), $db->quoteName('systemmanaged'), $db->quoteName('displayname')])
            ->from($db->quoteName(self::TABLE))
            ->where($db->quoteName(self::KEY) . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER))
            ->loadObject() ?: null;
    }

    /**
     * Drops the factory of the statuses of the request without loading it: it extends Joomla's
     * Registry, which the core unit suite does not have.
     */
    private static function clearFactory(): void
    {
        Container::refreshInstancesOf(OrderStatusFactory::class);
    }
}
