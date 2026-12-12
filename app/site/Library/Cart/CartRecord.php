<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Cart;

defined('ABSPATH') || exit;

/**
 * The rules of the records of a cart - the cart and its two kinds of line items - which every
 * platform keeps when it stores one (Port\RecordsInterface; architecture/platform-ports.md,
 * "Records").
 *
 * Joomla stores them through the plain table classes of its backend (Platform\Joomla\JoomlaRecords),
 * WordPress through the query builder (Platform\WordPressRecords of the plugin). The tables of
 * Joomla have no rules of their own; what they did all the same is written down here and asked by
 * both adapters, so that a cart a visitor fills on WordPress is the row it is on Joomla:
 *
 *  - only the columns of the table are taken; a value which is null, an array or an object
 *    leaves the column as it is (a new row: the default of the table). So nothing a caller
 *    leaves empty deletes a value;
 *  - `modified` is the moment the row is stored; a row without `created` gets the same moment,
 *    in the time zone PHP runs in;
 *  - a line item has the id the database counts; **a cart has the id its factory gave it**
 *    (Helper\Identifier: `egc` and 32 hex digits, or the digits of an older version), a text
 *    which is never read as a number. A cart is made by its factory, which writes its row with
 *    that id first (Factory\CartFactory::createCart()); a record of a cart without an id is no
 *    cart.
 *
 * What is not here: a price. The price of a line item is what the format of the event says
 * (Factory\ImageLineitemFactory::createLineitem(), Manager\CartManager::calculateCart()), never
 * what a request sends.
 */
final class CartRecord
{
    /** The key of each of the records. */
    public const KEY = 'id';

    /** The records of a cart, by the names the application stores them under => their tables. */
    public const TABLES = [
        'Cart' => '#__eventgallery_cart',
        'Imagelineitem' => '#__eventgallery_imagelineitem',
        'Servicelineitem' => '#__eventgallery_servicelineitem',
    ];

    /** The records whose id the database counts. */
    private const COUNTED = ['Imagelineitem', 'Servicelineitem'];

    /**
     * The table of a record of a cart.
     *
     * @return string|null null for a name which is no record of a cart
     */
    public static function table(string $name): ?string
    {
        return self::TABLES[$name] ?? null;
    }

    /**
     * Whether the id of a record is counted by the database (a line item) rather than given by
     * who makes it (a cart).
     */
    public static function counted(string $name): bool
    {
        return \in_array($name, self::COUNTED, true);
    }

    /**
     * Whether a text can be the id of a row of the record: a counted id is a whole number of
     * decimal digits; the id of a cart any text which is not empty. An id is compared as the
     * text it is - `12abc` is no line item, and a database must not read it as 12.
     */
    public static function isId(string $name, string $id): bool
    {
        return self::counted($name) ? ctype_digit($id) : $id !== '';
    }

    /**
     * Takes the data into a row: the columns the table has, each with a value which is a text, a
     * number or a switch. A value which is null, an array or an object is left out, as the table
     * record of Joomla leaves it out.
     *
     * @param object               $row     the row as it is stored, or a new one
     * @param array<string, mixed> $data    what the caller stores
     * @param array<string, mixed> $columns the columns of the table, by their names
     */
    public static function bind(object $row, array $data, array $columns): void
    {
        foreach ($data as $column => $value) {
            if (\is_string($column) && \array_key_exists($column, $columns) && \is_scalar($value)) {
                $row->$column = $value;
            }
        }
    }

    /**
     * What every stored row gets: `modified` now, and `created` now when it has none.
     *
     * @param object      $row the row before it is written
     * @param string|null $now the moment, `Y-m-d H:i:s`; now when left out
     */
    public static function stamp(object $row, ?string $now = null): void
    {
        $now ??= (new \DateTimeImmutable())->format('Y-m-d H:i:s');

        $row->modified = $now;
        if (!isset($row->created)) {
            $row->created = $now;
        }
    }
}
