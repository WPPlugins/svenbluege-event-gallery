<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Order;

defined('ABSPATH') || exit;

/**
 * The status of an order, an eg-card: the number, the date and the three statuses as a
 * row of labelled values. The names of the statuses are typed in the backend and print as
 * text.
 *
 * @var Order $order
 */
$eventgallery_order = $this->lineitemcontainer;
// the date in the format of the language and the time zone of the visitor (the dates port);
// until 7.0.0 the value of the database ("2026-10-02 04:06:54", UTC)
$eventgallery_created = empty($eventgallery_order->getCreationDate()) ? '' : Container::dates()->format((string) $eventgallery_order->getCreationDate(), 'DATE_FORMAT_LC2');

$eventgallery_items = [
    'order-status-id' => [$this->t('COM_EVENTGALLERY_ORDER_ID'), $eventgallery_order->getDocumentNumber()],
    'order-status-date' => [$this->t('COM_EVENTGALLERY_ORDER_CREATED'), $eventgallery_created],
    'order-status-order' => [$this->t('COM_EVENTGALLERY_ORDER_STATUS_ORDER'), $eventgallery_order->getOrderStatus() ? $eventgallery_order->getOrderStatus()->getDisplayName() : 'n/a'],
    'order-status-payment' => [$this->t('COM_EVENTGALLERY_ORDER_STATUS_PAYMENT'), $eventgallery_order->getPaymentStatus() ? $eventgallery_order->getPaymentStatus()->getDisplayName() : 'n/a'],
    'order-status-shipping' => [$this->t('COM_EVENTGALLERY_ORDER_STATUS_SHIPPING'), $eventgallery_order->getShippingStatus() ? $eventgallery_order->getShippingStatus()->getDisplayName() : 'n/a'],
];
?>
<div class="eg-card eg-order-status-card">
    <div class="eg-card__header"><h2 class="eg-heading"><?php echo esc_html($this->t('COM_EVENTGALLERY_ORDER_LABEL')) ?></h2></div>
    <div class="eg-card__body">
        <dl class="eg-order-status order-status">
            <?php foreach ($eventgallery_items as $eventgallery_class => [$eventgallery_label, $eventgallery_value]): ?>
                <div class="<?php echo esc_attr('eg-order-status__item ' . $eventgallery_class) ?>">
                    <dt class="eg-order-status__label order-status-headline"><?php echo esc_html($eventgallery_label) ?></dt>
                    <dd class="eg-order-status__value order-status-body"><?php echo esc_html($eventgallery_value) ?></dd>
                </div>
            <?php endforeach; ?>
        </dl>
    </div>
</div>
