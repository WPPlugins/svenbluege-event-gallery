<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('ABSPATH') || exit;

/**
 * The items cell of the order list: the first few image line items - quantity and file, below
 * the event and the image type - and a link to the order for the rest. Site owners asked for the
 * items in the list, so they stay even though the order page lists them too. A snippet and no
 * sub-layout of orders/default.php: a layout cannot show another layout without Joomla's
 * loadTemplate().
 *
 * The rest is a link where the platform has the page of an order, else a text.
 *
 *   $this->show('orders/lineitems', ['row' => $row]);   // a row of Order\OrderListData::rows()
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 * @var array $values
 */
$eventgallery_row = $values['row'];
$eventgallery_more = $eventgallery_row['count'] - count($eventgallery_row['items']);

?>

<ul class="list-unstyled mb-0 eg-order-items">
    <?php foreach ($eventgallery_row['items'] as $eventgallery_lineItem): ?>
        <li>
            <span class="eg-order-items__file"><strong><?php echo esc_html($eventgallery_lineItem['quantity']); ?>&nbsp;×</strong> <?php echo esc_html($eventgallery_lineItem['file']); ?></span>
            <span class="eg-order-items__meta"><?php echo esc_html($eventgallery_lineItem['folder']); ?><?php if ($eventgallery_lineItem['imagetype'] !== null): ?> · <?php echo esc_html($eventgallery_lineItem['imagetype']); ?><?php endif; ?></span>
        </li>
    <?php endforeach; ?>
    <?php if ($eventgallery_more > 0): ?>
        <li>
            <?php if ($this->offers('order')): ?><a href="<?php echo esc_url($this->url('index.php?option=com_eventgallery&task=order.edit&id=' . urlencode($eventgallery_row['id']))); ?>"><?php echo esc_html($this->plural('COM_EVENTGALLERY_ORDERS_LINEITEMS_N_MORE', $eventgallery_more)); ?></a><?php else: ?><?php echo esc_html($this->plural('COM_EVENTGALLERY_ORDERS_LINEITEMS_N_MORE', $eventgallery_more)); ?><?php endif; ?>

        </li>
    <?php endif; ?>
</ul>
