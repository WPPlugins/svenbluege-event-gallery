<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Administrator\Library\Order;

use Svenbluege\Component\Eventgallery\Administrator\Library\Backend\Toolbar;

defined('ABSPATH') || exit;

/**
 * The toolbars of the order status list and of the form of an order status, as definitions the
 * views hand to the platform (Backend\Toolbar). See
 * documentation_internal/concepts/order-screens.md.
 */
final class OrderStatusToolbars
{
    /**
     * The list: New, Edit and Delete with its question - plain buttons, no Actions menu. The
     * default and the order are the star and the arrows of a row.
     */
    public static function list(): Toolbar
    {
        return (new Toolbar('COM_EVENTGALLERY_ORDERSTATUSES'))
            ->add('new', 'orderstatus.add')
            ->add('edit', 'orderstatus.edit', ['listCheck' => true])
            ->add('delete', 'orderstatuses.delete', ['message' => 'COM_EVENTGALLERY_ORDERSTATUSES_DELETE_CONFIRM', 'listCheck' => true]);
    }

    /**
     * The form: "Order Status: Paid" or "New Order Status"; Save, Save & Close, Save as Copy for a
     * saved status, Close - Close last, never at the far right on its own.
     *
     * @param bool   $isNew the status is not saved yet
     * @param string $name  the name of a saved status (OrderStatusScreenData::name())
     */
    public static function form(bool $isNew, string $name): Toolbar
    {
        $toolbar = $isNew
            ? new Toolbar('COM_EVENTGALLERY_ORDERSTATUS_TITLE_NEW')
            : new Toolbar('COM_EVENTGALLERY_ORDERSTATUS_TITLE_EDIT', [$name]);

        $toolbar->add('apply', 'orderstatus.apply')->add('save', 'orderstatus.save');
        if (!$isNew) {
            $toolbar->add('save2copy', 'orderstatus.save2copy');
        }

        return $toolbar->add('cancel', 'orderstatus.cancel', ['label' => 'JTOOLBAR_CLOSE']);
    }
}
