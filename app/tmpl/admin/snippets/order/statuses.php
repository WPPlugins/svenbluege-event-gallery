<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('ABSPATH') || exit;

/**
 * The statuses of an order as the order list shows them: order, payment and shipping status, each
 * with a dot in the colour of the status and, for payment and shipping, the method (the grid
 * `.eg-order-status` of orders.css). The status cell of the order list (orders/default.php) and the
 * answer of the quick status change (order/content_modal.php) and the recent orders of the sales
 * statistics (salesstatistics/recentorders) show it.
 *
 *   $this->show('order/statuses', ['order' => $order]);
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 * @var array $values
 */

/** @var \Svenbluege\Component\Eventgallery\Site\Library\Order $order */
$eventgallery_order = $values['order'];

$eventgallery_statuses = [
    // label key, status, css class and prefix kept for overrides and tests, method
    ['COM_EVENTGALLERY_ORDERSTATUS_TYPE_ORDER', $eventgallery_order->getOrderStatus(), 'orderStatus', 'order', null],
    ['COM_EVENTGALLERY_ORDERSTATUS_TYPE_PAYMENT', $eventgallery_order->getPaymentStatus(), 'paymentStatus', 'payment', $eventgallery_order->getPaymentMethod()],
    ['COM_EVENTGALLERY_ORDERSTATUS_TYPE_SHIPPING', $eventgallery_order->getShippingStatus(), 'shippingStatus', 'shipping', $eventgallery_order->getShippingMethod()],
];

?>

<div class="eg-order-status">
    <?php foreach ($eventgallery_statuses as [$eventgallery_labelKey, $eventgallery_status, $eventgallery_cssClass, $eventgallery_prefix, $eventgallery_method]): ?>
        <?php if ($eventgallery_status === null) continue; ?>
        <?php /** @var \Svenbluege\Component\Eventgallery\Site\Library\OrderStatus $status */
        $eventgallery_color = $eventgallery_status->getMarkerColor(); ?>
        <span class="eg-order-status__label"><?php echo esc_html($this->t($eventgallery_labelKey)); ?></span>
        <span class="eg-order-status__value <?php echo esc_attr($eventgallery_cssClass); ?>">
            <span class="eg-order-status__state">
                <span class="eg-status-dot"<?php if ($eventgallery_color !== ''): ?> style="--eg-order-status-color: <?php echo esc_attr($eventgallery_color); ?>"<?php endif; ?> aria-hidden="true"></span>
                <strong class="<?php echo esc_attr($eventgallery_prefix . (int)$eventgallery_status->getId()); ?>"><?php echo esc_html($eventgallery_status->getDisplayName()); ?></strong>
            </span>
            <?php if ($eventgallery_method !== null): ?>
                <?php // the name the buyer read, in the language of the user; the internal name only when the method has none ?>
                <span class="eg-order-status__method"><?php echo esc_html(trim((string)$eventgallery_method->getDisplayName()) !== '' ? $eventgallery_method->getDisplayName() : $eventgallery_method->getName()); ?></span>
            <?php endif; ?>
        </span>
    <?php endforeach; ?>
</div>
