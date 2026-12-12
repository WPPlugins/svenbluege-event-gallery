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
 * The order list: a row per order with its number and date, the customer, the three statuses with
 * the quick status change, the first items and the total with the promotions. See
 * documentation_internal/concepts/order-screens.md, "The rows of the list".
 *
 * On the view context of the backend, on Joomla and in the WordPress plugin: every value through
 * its context, the check boxes, the search tools, the sort headings and the footer printed by the
 * platform, the token as a snippet (concepts/output-contract.md). The view hands over the rows
 * ($rows, Order\OrderListData::rows()) and whether the user may edit orders ($canEdit). The number
 * of an order, "+ n more" and a promotion are links only where the platform has their page. The
 * form carries data-eg-orders, the hook of the quick status change (media/backend/js/OrderQuickEdit.js).
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 */

?>

<form action="<?php echo esc_url($this->url('index.php?option=com_eventgallery&view=orders')); ?>"
      method="post" name="adminForm" id="adminForm" data-eg-orders>

    <div id="j-main-container" class="j-main-container">
        <?php $this->showSearchTools(); ?>

        <?php if (empty($this->rows)) : ?>
            <div class="alert alert-info">
                <span class="icon-info-circle" aria-hidden="true"></span><span class="visually-hidden"><?php echo esc_html($this->t('INFO')); ?></span>
                <?php echo esc_html($this->t('JGLOBAL_NO_MATCHING_RESULTS')); ?>
            </div>
        <?php else : ?>
        <table class="table eg-orders" id="orderList">
            <caption class="visually-hidden">
                <?php echo esc_html($this->t('COM_EVENTGALLERY_ORDERS_TABLE_CAPTION')); ?>,
                <span id="orderedBy"><?php echo esc_html($this->t('JGLOBAL_SORTED_BY')); ?> </span>,
                <span id="filteredBy"><?php echo esc_html($this->t('JGLOBAL_FILTERED_BY')); ?></span>
            </caption>
            <thead>
            <tr>
                <td class="w-1 text-center">
                    <?php $this->showCheckAll(); ?>
                </td>
                <th scope="col" class="text-nowrap">
                    <?php $this->showSortHeading('COM_EVENTGALLERY_ORDERS_ORDER', 'documentno'); ?>
                </th>
                <th scope="col" class="d-none d-md-table-cell">
                    <?php echo esc_html($this->t('COM_EVENTGALLERY_ORDERS_CUSTOMER')); ?>
                </th>
                <th scope="col">
                    <?php echo esc_html($this->t('COM_EVENTGALLERY_ORDERS_STATUS')); ?>
                </th>
                <th scope="col" class="d-none d-md-table-cell">
                    <?php echo esc_html($this->t('COM_EVENTGALLERY_ORDERS_LINEITEMS')); ?>
                </th>
                <th scope="col" class="text-end text-nowrap">
                    <?php $this->showSortHeading('COM_EVENTGALLERY_ORDERS_PRICING', 'total'); ?>
                </th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($this->rows as $eventgallery_i => $eventgallery_row) :
                $eventgallery_number = $eventgallery_row['number'];
                $eventgallery_editLink = $this->url('index.php?option=com_eventgallery&task=order.edit&id=' . urlencode($eventgallery_row['id']));
                // the form of the quick status change (order/edit_modal.php), through the edit task, which
                // holds the id; see media/backend/js/OrderQuickEdit.js
                $eventgallery_quickEditLink = $this->url('index.php?option=com_eventgallery&task=order.edit&id=' . urlencode($eventgallery_row['id']) . '&tmpl=component&format=raw', false);
                $eventgallery_user = $eventgallery_row['user'];
                $eventgallery_firstLineitem = $eventgallery_row['items'][0] ?? null;
                ?>

                <tr class="row<?php echo esc_attr($eventgallery_i % 2); ?>" data-qa-ordernumber="<?php echo esc_attr($eventgallery_number); ?>">
                    <td class="text-center">
                        <?php $this->showCheckbox($eventgallery_i, $eventgallery_row['id'], ''); ?>
                    </td>
                    <th scope="row" class="eg-order">
                        <?php if ($this->offers('order')): ?><a class="eg-order__number" href="<?php echo esc_url($eventgallery_editLink); ?>"
                           title="<?php echo esc_attr($this->t('COM_EVENTGALLERY_ORDERS_EDIT_ORDER', $eventgallery_number)); ?>"><?php echo esc_html($eventgallery_number); ?></a><?php else: ?><span class="eg-order__number"><?php echo esc_html($eventgallery_number); ?></span><?php endif; ?>

                        <?php if ($eventgallery_row['created'] !== ''): ?>
                            <span class="eg-order__date"><?php echo esc_html($eventgallery_row['created']); ?></span>
                        <?php endif; ?>
                        <?php // on a phone the customer and the items columns are hidden, the row names them here ?>
                        <span class="eg-order__name d-md-none"><?php echo esc_html($eventgallery_row['name']); ?></span>
                        <?php if ($eventgallery_firstLineitem): ?>
                            <span class="eg-order__items d-md-none">
                                <?php echo esc_html($eventgallery_firstLineitem['quantity']); ?>&nbsp;× <?php echo esc_html($eventgallery_firstLineitem['file']); ?><?php if ($eventgallery_row['count'] > 1): ?>, <?php echo esc_html($this->plural('COM_EVENTGALLERY_ORDERS_LINEITEMS_N_MORE', $eventgallery_row['count'] - 1)); ?><?php endif; ?>
                            </span>
                        <?php endif; ?>
                    </th>
                    <td class="d-none d-md-table-cell eg-order-customer">
                        <span class="eg-order-customer__name"><?php echo esc_html($eventgallery_row['name']); ?></span>
                        <?php if (!empty($eventgallery_row['company'])): ?>
                            <span class="eg-order-customer__line"><?php echo esc_html($eventgallery_row['company']); ?></span>
                        <?php endif; ?>
                        <?php if (!empty($eventgallery_row['email'])): ?>
                            <a class="eg-order-customer__line" href="<?php echo esc_url('mailto:' . $eventgallery_row['email']); ?>"><?php echo esc_html($eventgallery_row['email']); ?></a>
                        <?php endif; ?>
                        <?php if (!empty($eventgallery_row['phone'])): ?>
                            <a class="eg-order-customer__line eg-order-customer__phone" href="<?php echo esc_url('tel:' . $eventgallery_row['phone']); ?>"><?php echo esc_html($eventgallery_row['phone']); ?></a>
                        <?php endif; ?>
                        <?php if ($eventgallery_row['newsletter'] || $eventgallery_user !== null): ?>
                            <span class="eg-order-customer__tags">
                                <?php if ($eventgallery_user !== null): ?>
                                    <?php if ($eventgallery_user['editUrl'] !== ''): ?><a class="badge bg-secondary text-truncate" href="<?php echo esc_url($eventgallery_user['editUrl']); ?>"
                                       title="<?php echo esc_attr($eventgallery_user['username'] . ' (' . $eventgallery_user['email'] . ')'); ?>"><?php echo esc_html($this->t('COM_EVENTGALLERY_ORDERS_USER_BADGE', $eventgallery_user['username'])); ?></a><?php else: ?><span class="badge bg-secondary text-truncate" title="<?php echo esc_attr($eventgallery_user['username'] . ' (' . $eventgallery_user['email'] . ')'); ?>"><?php echo esc_html($this->t('COM_EVENTGALLERY_ORDERS_USER_BADGE', $eventgallery_user['username'])); ?></span><?php endif; ?>

                                <?php endif; ?>
                                <?php if ($eventgallery_row['newsletter']): ?>
                                    <span class="badge bg-secondary"><?php echo esc_html($this->t('COM_EVENTGALLERY_ORDERS_NEWSLETTER_BADGE')); ?></span>
                                <?php endif; ?>
                            </span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="eg-order-status-cell">
                            <div data-eg-order-quickedit-status>
                                <?php $this->show('order/statuses', ['order' => $eventgallery_row['order']]); ?>
                            </div>
                            <?php // a small pencil next to the statuses, for a user who may edit orders; its label is for screen readers and the tooltip ?>
                            <?php if ($this->canEdit): ?>
                            <button type="button" class="btn eg-order-status-cell__change"
                                    data-eg-order-quickedit-open="<?php echo esc_url($eventgallery_quickEditLink); ?>"
                                    data-eg-order-quickedit-loading="<?php echo esc_attr($this->t('COM_EVENTGALLERY_ORDERS_QUICKEDIT_LOADING')); ?>"
                                    data-eg-order-quickedit-error="<?php echo esc_attr($this->t('COM_EVENTGALLERY_ORDERS_QUICKEDIT_ERROR_LOAD')); ?>"
                                    aria-expanded="false" aria-controls="eg-order-quickedit-<?php echo esc_attr($eventgallery_i); ?>"
                                    title="<?php echo esc_attr($this->t('COM_EVENTGALLERY_ORDERS_QUICKEDIT_CHANGE_LABEL', $eventgallery_number)); ?>">
                                <span class="icon-edit" aria-hidden="true"></span>
                                <span class="visually-hidden"><?php echo esc_html($this->t('COM_EVENTGALLERY_ORDERS_QUICKEDIT_CHANGE_LABEL', $eventgallery_number)); ?></span>
                            </button>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td class="d-none d-md-table-cell">
                        <?php $this->show('orders/lineitems', ['row' => $eventgallery_row]); ?>
                    </td>
                    <td class="text-end eg-order-total">
                        <strong class="text-nowrap"><?php echo esc_html($eventgallery_row['total']); ?></strong>
                        <?php
                        /**
                         * An order can have several promotions, each shown with its amount and a link
                         * to its page. A promotion which was deleted meanwhile keeps the name stored
                         * with the order, without a link.
                         */
                        foreach ($eventgallery_row['promotions'] as $eventgallery_promotion): ?>
                            <span class="eg-order-total__promotion">
                                <?php if ($eventgallery_promotion['id'] !== null && $this->offers('promotions')): ?>
                                    <a href="<?php echo esc_url($this->url('index.php?option=com_eventgallery&task=promotion.edit&id=' . (int)$eventgallery_promotion['id'])); ?>"><?php echo esc_html($eventgallery_promotion['name']); ?></a>
                                <?php else: ?>
                                    <?php echo esc_html($eventgallery_promotion['name']); ?>
                                <?php endif; ?>
                                <span class="text-nowrap"><?php echo esc_html($eventgallery_promotion['amount']); ?></span>
                            </span>
                        <?php endforeach; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <?php $this->showListFooter(); ?>
        <?php endif; ?>
    </div>

    <?php IF ($this->offers('formtoken')) { $this->show('form/token'); } ?>
    <input type="hidden" name="task" value="" />
    <input type="hidden" name="boxchecked" value="0" />

</form>
