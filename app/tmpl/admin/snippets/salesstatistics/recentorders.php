<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Administrator\Library\Salesstatistics\SalesStatistics;
use Svenbluege\Component\Eventgallery\Site\Library\Container;

defined('ABSPATH') || exit;

/**
 * The newest orders of the period, paid or not, as the order list shows them: the number as the
 * link to the order page with the date below, the customer, the statuses (the snippet
 * order/statuses of the order list) and the total. Below md the customer moves under the number.
 *
 *   $this->show('salesstatistics/recentorders', ['orders' => $orders]);   // SalesStatistics::recentOrders()
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 * @var array $values
 */

$eventgallery_orders = $values['orders'];

?>
<section class="card eg-stats-card" aria-labelledby="eg-stats-recent">
    <div class="card-header eg-form-card__header">
        <h2 id="eg-stats-recent"><?php echo esc_html($this->t('COM_EVENTGALLERY_SALESSTATISTICS_RECENT_ORDERS')); ?></h2>
        <span class="eg-stats-card__note"><?php echo esc_html($this->plural('COM_EVENTGALLERY_SALESSTATISTICS_RECENT_NOTE', SalesStatistics::RECENT_ORDERS)); ?></span>
        <a href="<?php echo esc_url($this->url('index.php?option=com_eventgallery&view=orders')); ?>"><?php echo esc_html($this->t('COM_EVENTGALLERY_SALESSTATISTICS_ALL_ORDERS')); ?></a>
    </div>
    <?php if (empty($eventgallery_orders)): ?>
        <p class="eg-stats-card__empty"><?php echo esc_html($this->t('COM_EVENTGALLERY_SALESSTATISTICS_NO_ORDERS')); ?></p>
    <?php else: ?>
        <table class="table eg-stats-table" id="eg-stats-recent-table">
            <thead>
            <tr>
                <th scope="col"><?php echo esc_html($this->t('COM_EVENTGALLERY_SALESSTATISTICS_ORDER')); ?></th>
                <th scope="col" class="d-none d-md-table-cell"><?php echo esc_html($this->t('COM_EVENTGALLERY_SALESSTATISTICS_CUSTOMER')); ?></th>
                <th scope="col"><?php echo esc_html($this->t('COM_EVENTGALLERY_SALESSTATISTICS_STATUS')); ?></th>
                <th scope="col" class="text-end"><?php echo esc_html($this->t('COM_EVENTGALLERY_SALESSTATISTICS_TOTAL')); ?></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($eventgallery_orders as $eventgallery_order):
                $eventgallery_number = (string)$eventgallery_order->getDocumentNumber();
                $eventgallery_address = $eventgallery_order->getBillingAddress();
                $eventgallery_name = $eventgallery_address ? trim($eventgallery_address->getFirstName() . ' ' . $eventgallery_address->getLastName()) : trim($eventgallery_order->getFirstName() . ' ' . $eventgallery_order->getLastName());
                $eventgallery_customer = $eventgallery_name !== '' ? $eventgallery_name : (string)$eventgallery_order->getEMail();
                ?>
                <tr>
                    <th scope="row" class="eg-order">
                        <a class="eg-order__number" href="<?php echo esc_url($this->url('index.php?option=com_eventgallery&task=order.edit&id=' . urlencode((string)$eventgallery_order->getId()))); ?>"
                           title="<?php echo esc_attr($this->t('COM_EVENTGALLERY_ORDERS_EDIT_ORDER', $eventgallery_number)); ?>"><?php echo esc_html($eventgallery_number); ?></a>
                        <?php if (!empty($eventgallery_order->getCreationDate())): ?>
                            <span class="eg-order__date"><?php echo esc_html(Container::dates()->format((string)$eventgallery_order->getCreationDate(), 'DATE_FORMAT_LC5')); ?></span>
                        <?php endif; ?>
                        <span class="eg-order__name d-md-none"><?php echo esc_html($eventgallery_customer); ?></span>
                    </th>
                    <td class="d-none d-md-table-cell eg-order-customer">
                        <span class="eg-order-customer__name"><?php echo esc_html($eventgallery_customer); ?></span>
                        <?php if ($eventgallery_name !== '' && !empty($eventgallery_order->getEMail())): ?>
                            <span class="eg-order-customer__line"><?php echo esc_html($eventgallery_order->getEMail()); ?></span>
                        <?php endif; ?>
                    </td>
                    <td><?php $this->show('order/statuses', ['order' => $eventgallery_order]); ?></td>
                    <td class="text-end eg-order-total"><strong class="text-nowrap"><?php echo esc_html((string)$eventgallery_order->getTotal()); ?></strong></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
