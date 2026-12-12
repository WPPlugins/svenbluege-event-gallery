<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Helper;

defined('ABSPATH') || exit;

/**
 * The identifiers of carts and orders.
 *
 * Those rows are keyed by a varchar column, not by an auto increment integer, and
 * the value used to be
 * `base_convert(str_replace('.', '0', uniqid("", true)), 16, 10)` - a 28 digit
 * decimal string. That had two problems.
 *
 * It looked like a number but did not fit into one. Every value is far above
 * PHP_INT_MAX, so a single `(int)` cast turned *every* id into
 * 9223372036854775807 - the same value for every cart and every order. Joomla's own
 * base classes do that cast: `FormController::edit()` reads the record id as
 * `(int)` and `AdminController::delete()` reads `cid` with the `int` input filter.
 * That is why `OrderController::edit()`, `OrderController::save()`,
 * `OrdersController::delete()` and `OrderModel::getItem()` are forked copies of the
 * Joomla methods. Every new place which touched an id was a new chance to lose the
 * data of one customer into the record of another.
 *
 * And it carried no randomness at all. `base_convert` works in floats above 2^53,
 * so the eight digit entropy suffix of `uniqid("", true)` was discarded: every
 * suffix within the same microsecond produced one and the same id. An id was a pure
 * function of its creation time and therefore guessable.
 *
 * An identifier from here starts with letters, so it can never be read as a number:
 * a stray `(int)` cast yields 0 and the lookup fails loudly instead of quietly
 * returning somebody else's record. The rest is 16 bytes from the cryptographic
 * random source.
 *
 * Rows written by older versions keep their numeric ids. The columns are varchar,
 * both shapes are looked up as strings, and nothing has to be migrated.
 */
final class Identifier
{
    /**
     * Prefix of a cart id.
     */
    public const CART = 'egc';

    /**
     * Prefix of an order id.
     */
    public const ORDER = 'ego';

    /**
     * Builds an identifier: the prefix plus 32 hex characters, 35 in total, which
     * fits the varchar(50) of the id columns.
     *
     * @param string $prefix one of the constants of this class
     *
     * @return string
     * @throws \Exception when no source of randomness is available
     */
    public static function create(string $prefix): string
    {
        return $prefix . bin2hex(random_bytes(16));
    }
}
