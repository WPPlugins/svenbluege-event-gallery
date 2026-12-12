<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Order;

use Svenbluege\Component\Eventgallery\Site\Library\Cart\CartRecord;

defined('ABSPATH') || exit;

/**
 * The rules of the records of an order - the order and the addresses it names - which every
 * platform keeps when it stores one (Port\RecordsInterface; architecture/platform-ports.md,
 * "Records"), as Cart\CartRecord does for a cart.
 *
 * Joomla stores them through the table classes of its backend (Platform\Joomla\JoomlaRecords,
 * Administrator\Table\OrderTable), a second platform through its records adapter. Both ask what
 * is written here:
 *
 *  - only the columns of the table are taken; a value which is null, an array or an object
 *    leaves the column as it is;
 *  - `modified` is the moment the row is stored; a row without `created` gets the same moment;
 *  - an address has the id the database counts; **an order has the id its factory gave it**
 *    (Helper\Identifier), a text which is never read as a number. The factory writes the row of
 *    a new order with that id and its token first (Factory\OrderFactory::createOrder()), so a
 *    record of an order without an id is no order;
 *  - **an order is written inside the order service** (store()): the version check before the
 *    write, what a change of its statuses sets off after it
 *    (architecture/order-state-machine.md).
 */
final class OrderRecord
{
    /** The key of each of the records. */
    public const KEY = 'id';

    /** The records of an order, by the names the application stores them under => their tables. */
    public const TABLES = [
        'Order' => '#__eventgallery_order',
        'Staticaddress' => '#__eventgallery_staticaddress',
    ];

    /** The records whose id the database counts. */
    private const COUNTED = ['Staticaddress'];

    /**
     * The table of a record of an order.
     *
     * @return string|null null for a name which is no record of an order
     */
    public static function table(string $name): ?string
    {
        return self::TABLES[$name] ?? null;
    }

    /**
     * Whether the id of a record is counted by the database (an address) rather than given by who
     * makes it (an order).
     */
    public static function counted(string $name): bool
    {
        return \in_array($name, self::COUNTED, true);
    }

    /**
     * Whether a text can be the id of a row of the record: a counted id is a whole number of
     * decimal digits, the id of an order any text which is not empty - compared as the text it is.
     */
    public static function isId(string $name, string $id): bool
    {
        return self::counted($name) ? ctype_digit($id) : $id !== '';
    }

    /**
     * Takes the data into a row: the columns the table has, each with a value which is a text, a
     * number or a switch - the rule of a cart (Cart\CartRecord::bind()).
     *
     * @param object               $row     the row as it is stored, or a new one
     * @param array<string, mixed> $data    what the caller stores
     * @param array<string, mixed> $columns the columns of the table, by their names
     */
    public static function bind(object $row, array $data, array $columns): void
    {
        CartRecord::bind($row, $data, $columns);
    }

    /**
     * What every stored row gets: `modified` now, and `created` now when it has none - the rule of
     * a cart (Cart\CartRecord::stamp()).
     *
     * @param object      $row the row before it is written
     * @param string|null $now the moment, `Y-m-d H:i:s`; now when left out
     */
    public static function stamp(object $row, ?string $now = null): void
    {
        CartRecord::stamp($row, $now);
    }

    /**
     * Writes the row of an order inside the order service: the version check first (a row older
     * than the one in the database is refused with an exception, and nothing is written), then
     * the write of the platform, then what the change of the statuses sets off. Whom a failure
     * after the write is told goes to $tell (Order\OrderNotice).
     *
     * @param object|null                 $before the row as it was read before, null when it was not
     * @param object                      $row    the row to write; its version is counted up
     * @param callable(): bool            $write  writes $row, true when it is written
     * @param callable(OrderNotice): void $tell   shows a notice to whoever it is for
     *
     * @return bool whether the row is written - whatever the mails after it did
     */
    public static function store(?object $before, object $row, callable $write, callable $tell): bool
    {
        $service = new OrderService();
        $service->checkVersion($before, $row);

        if (!$write()) {
            return false;
        }

        $service->afterStore($before, $row, $tell);

        return true;
    }
}
