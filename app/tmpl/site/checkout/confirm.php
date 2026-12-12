<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Site\Library\Manager\OrderManager;
use Svenbluege\Component\Eventgallery\Site\Library\Order;

defined('ABSPATH') || exit;

/**
 * The confirmation after the order was created: the page head with the number and the
 * mail address, and the summary of the order.
 *
 * @var OrderManager $orderMgr
 * @var Order $order
 */
$eventgallery_orderMgr = OrderManager::getInstance();
$eventgallery_orders = $eventgallery_orderMgr->getOrders();

$eventgallery_order = null;
foreach($eventgallery_orders as $eventgallery_myorder) {
    $eventgallery_order = $eventgallery_myorder;
    break;
}

if ($eventgallery_order == null) {
    return;
}

?>

<div class="eventgallery-checkout eventgallery-confirm-page">
    <div class="eg-page-head">
        <h1 class="eg-title page-title"><?php echo esc_html($this->t('COM_EVENTGALLERY_CART_CHECKOUT_CONFIRM_HEADLINE')) ?></h1>
        <p class="eg-muted page-desc"><?php echo esc_html($this->t('COM_EVENTGALLERY_CART_CHECKOUT_CONFIRM_SUCCESS_MESSAGE', $eventgallery_order->getDocumentNumber(), $eventgallery_order->getEMail() )) ?></p>
    </div>

    <?php $this->edit = false; $this->lineitemcontainer = $eventgallery_order; $this->show('order/summary'); ?>
</div>


<?php $this->show('footer_disclaimer'); ?>
