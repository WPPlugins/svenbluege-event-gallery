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
 * The orders of the buyer: the page head, an eg-table with the number, the date, the items, the
 * status and the total of every order, and the paging when there are more orders than the
 * list limit of the site. The dates come from the dates port (the time zone and the language of
 * the visitor, the datetime attribute as ISO 8601); the names of the statuses are typed in the
 * backend and print as text.
 */
?>

<div class="eventgallery-orders">
    <div class="eg-page-head">
        <h1 class="eg-title"><?php echo esc_html($this->t('COM_EVENTGALLERY_ORDERS_HEADLINE')) ?></h1>
        <p class="eg-muted"><?php echo esc_html($this->t('COM_EVENTGALLERY_ORDERS_DESCRIPTION')) ?></p>
    </div>
    <table class="eg-table eg-table--numbers">
        <thead>
            <tr>
                <th><?php echo esc_html($this->t('COM_EVENTGALLERY_ORDERS_NUMBER')) ?></th>
                <th><?php echo esc_html($this->t('COM_EVENTGALLERY_ORDERS_DATE')) ?></th>
                <th><?php echo esc_html($this->t('COM_EVENTGALLERY_ORDERS_ITEMS')) ?></th>
                <th><?php echo esc_html($this->t('COM_EVENTGALLERY_ORDERS_STATUS')) ?></th>
                <th><?php echo esc_html($this->t('COM_EVENTGALLERY_ORDERS_TOTAL')) ?></th>
            </tr>
        </thead>
        <tbody>
        <?php /**@var Order $item*/FOREACH($this->items as $eventgallery_item):?>
            <tr>
                <td><a class="eg-link" href="<?php echo esc_url($this->url('index.php?option=com_eventgallery&view=order&id=' . $eventgallery_item->getId())) ?>"><?php echo esc_html($eventgallery_item->getDocumentNumber()); ?></a></td>
                <td><?php IF (!empty($eventgallery_item->getCreationDate())): ?><time datetime="<?php echo esc_attr(Container::dates()->format((string) $eventgallery_item->getCreationDate(), 'c')) ?>"><?php echo esc_html(Container::dates()->format((string) $eventgallery_item->getCreationDate(), 'DATE_FORMAT_LC3')) ?></time><?php ENDIF; ?></td>
                <td><a class="eg-link" href="<?php echo esc_url($this->url('index.php?option=com_eventgallery&view=order&id=' . $eventgallery_item->getId())) ?>"><?php echo esc_html($this->plural('COM_EVENTGALLERY_ORDERS_ITEMSPERORDER', $eventgallery_item->getLineItemsTotalCount(), $eventgallery_item->getLineItemsCount())) ?></a></td>
                <td><?php echo esc_html($eventgallery_item->getOrderStatus()->getDisplayName()) ?></td>
                <td><?php echo esc_html($eventgallery_item->getTotal()) ?></td>
            </tr>

        <?php ENDFOREACH; ?>
        </tbody>
    </table>
    <?php $this->show('events/inc/paging_bottom'); ?>
</div>
