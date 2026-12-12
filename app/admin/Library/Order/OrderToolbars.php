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
 * The toolbars of the order list and of the page of an order, as definitions the views hand to the platform
 * (Backend\Toolbar). See documentation_internal/concepts/order-screens.md.
 */
final class OrderToolbars
{
    /**
     * The list: Delete with its question, and the link to the sales statistics where the
     * platform has them - a link to a screen the platform does not answer leads nowhere.
     *
     * @param bool $withStatistics the platform offers the sales statistics
     */
    public static function list(bool $withStatistics): Toolbar
    {
        $toolbar = (new Toolbar('COM_EVENTGALLERY_ORDERS'))
            ->add('delete', 'orders.delete', ['message' => 'COM_EVENTGALLERY_ORDERS_REMOVE_ALERT', 'listCheck' => true]);
        if ($withStatistics) {
            $toolbar->add('link', '', ['icon' => 'chart', 'label' => 'COM_EVENTGALLERY_SUBMENU_SALESSTATISTICS', 'url' => 'index.php?option=com_eventgallery&view=salesstatistics']);
        }

        return $toolbar;
    }

    /**
     * The page of an order: "Order 1234"; Save, Save & Close, Close, then Resend Order Mail with
     * its question and Download images (ZIP). An order is never new and never copied.
     *
     * @param string $number the document number of the order
     */
    public static function form(string $number): Toolbar
    {
        return (new Toolbar('COM_EVENTGALLERY_ORDER_TITLE', [$number]))
            ->add('apply', 'order.apply')
            ->add('save', 'order.save')
            ->add('cancel', 'order.cancel', ['label' => 'JTOOLBAR_CLOSE'])
            ->add('confirm', 'order.resendmail', ['icon' => 'mail', 'label' => 'COM_EVENTGALLERY_ORDER_RESEND_MAIL', 'message' => 'COM_EVENTGALLERY_ORDER_RESEND_MAIL_ALERT'])
            ->add('standard', 'order.download', ['icon' => 'download', 'label' => 'COM_EVENTGALLERY_ORDER_DOWNLOAD']);
    }
}
