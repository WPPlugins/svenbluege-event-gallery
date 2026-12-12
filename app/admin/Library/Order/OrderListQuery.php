<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Administrator\Library\Order;

use Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface;
use Svenbluege\Eventgallery\Vendor\Joomla\Database\QueryInterface;
use Svenbluege\Component\Eventgallery\Administrator\Library\Backend\ListDefinition;
use Svenbluege\Component\Eventgallery\Administrator\Library\Backend\ListState;
use Svenbluege\Component\Eventgallery\Site\Library\Container;

defined('ABSPATH') || exit;

/**
 * The statement of the order list of the backend (tmpl/orders/default.php): the rows of the
 * orders, filtered by their three statuses, searched and sorted by the state of the list.
 * Joomla's Model\OrdersModel keeps its user state and asks this class; the WordPress plugin hands
 * the state of its address. See documentation_internal/concepts/order-screens.md, "The search of
 * the list".
 *
 * - **The status filters** compare the id of the status; empty, `0` and `*` are all statuses.
 * - **The search** looks at the document number, the email address, the message of the buyer, the
 *   name of the buyer - in the order row or on the billing or the shipping address, first and last
 *   name joined by a space - and the event and the file of the image line items; `id:<order id>`
 *   finds one order by its id, which is a text.
 * - **The order**: a column of SORT_COLUMNS; the document number is cast to a number, so that 10
 *   comes after 9.
 */
final class OrderListQuery
{
    /** The columns the list can be sorted by, as the sort select and the column heads name them. */
    public const SORT_COLUMNS = ['documentno', 'total', 'orderstatusid', 'paymentstatusid', 'shippingstatusid'];

    /** The filters of the search tools, each with the column of its status. */
    public const FILTERS = ['orderstatus' => 'orderstatusid', 'paymentstatus' => 'paymentstatusid', 'shippingstatus' => 'shippingstatusid'];

    /**
     * @param object|null $db the database; null for the one of the container
     */
    public function __construct(private readonly ?object $db = null)
    {
    }

    /** What the order list says about itself: its filters, its sort and its page size. */
    public static function definition(): ListDefinition
    {
        return new ListDefinition('orders', array_keys(self::FILTERS), self::SORT_COLUMNS, 'documentno', 'DESC');
    }

    /**
     * The orders of the list for a state, not cut into pages: every column of the order row.
     *
     * @return QueryInterface
     */
    public function query(ListState $state): object
    {
        if ($state->definition()->name !== 'orders') {
            throw new \InvalidArgumentException('The order list is read with a state of the order list.');
        }
        $db = $this->db ?? Container::get(DatabaseInterface::class);
        $query = $db->getQuery(true);

        $query->select('*');
        $query->from('#__eventgallery_order');

        foreach (self::FILTERS as $filter => $column) {
            $status = $state->filter($filter);
            if ($status && $status !== '*') {
                $query->where($column . ' = ' . (int) $status);
            }
        }

        $search = $state->search();
        if (!empty($search)) {
            if (stripos($search, 'id:') === 0) {
                // the id of an order is a text
                $query->where('id = ' . $db->quote(substr($search, 3)));
            } else {
                // One condition in brackets: where() takes the glue of the WHERE clause from
                // its first call only, so once a status filter has opened the clause with AND,
                // separate OR conditions would all have to match.
                // The name of the buyer is in the order row (an order without an address) or on
                // the addresses; first and last name are searched together, as a name is typed.
                $search = '%' . $db->escape($search, true) . '%';
                $addressName = $query->concatenate(['firstname', 'lastname', 'companyname'], ' ');
                $query->where('(' . implode(' OR ', [
                    'documentno LIKE :search',
                    'email LIKE :search',
                    'message LIKE :search',
                    $query->concatenate(['firstname', 'lastname'], ' ') . ' LIKE :search',
                    'billingaddressid in (SELECT id FROM #__eventgallery_staticaddress WHERE ' . $addressName . ' LIKE :search)',
                    'shippingaddressid in (SELECT id FROM #__eventgallery_staticaddress WHERE ' . $addressName . ' LIKE :search)',
                    'id in (SELECT lineitemcontainerid FROM #__eventgallery_imagelineitem WHERE folder like :search OR file LIKE :search)',
                ]) . ')');
                $query->bind(':search', $search);
            }
        }

        // the column and the direction are ones of the definition (ListState)
        $column = $state->ordering();
        $query->order(($column === 'documentno' ? 'cast(documentno as unsigned)' : $column) . ' ' . $state->direction());

        return $query;
    }
}
