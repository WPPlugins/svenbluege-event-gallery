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
 * The totals below the items of the order page (order/default.php): subtotal, promotions,
 * surcharge, shipping and payment, each named by what it is and by the method, and the total with
 * its VAT. Not the snippet order/total of the site, which shows the totals to the buyer.
 *
 * A promotion is a link to its page where the platform has the promotions; a promotion deleted
 * meanwhile keeps the name stored with the order and is shown without a link.
 *
 *   $this->show('order/totals', ['totals' => $page['totals']]);   // Order\OrderPageData::of()
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 * @var array $values
 */
$eventgallery_totals = $values['totals'];
?>

<div class="order-summary eg-order-totals">
    <dl>
        <div class="subtotal">
            <dt><?php echo esc_html($this->t('COM_EVENTGALLERY_ORDER_SUBTOTAL')); ?></dt>
            <dd><?php echo esc_html($eventgallery_totals['subtotal']); ?></dd>
        </div>
        <?php
        /**
         * The promotions of this order, each one linked to its detail page where the platform has
         * it. A promotion deleted meanwhile has no id: it keeps the name stored with the order and
         * is shown without a link.
         */
        foreach ($eventgallery_totals['promotions'] as $eventgallery_promotion):
            ?>
            <div class="promotion">
                <dt>
                    <?php echo esc_html($this->t('COM_EVENTGALLERY_ORDER_PROMOTION')); ?>:
                    <?php if ($eventgallery_promotion['id'] !== null && $this->offers('promotions')): ?>
                        <a href="<?php echo esc_url($this->url('index.php?option=com_eventgallery&task=promotion.edit&id=' . (int)$eventgallery_promotion['id'])); ?>"><?php echo esc_html($eventgallery_promotion['name']); ?></a>
                    <?php else: ?>
                        <?php echo esc_html($eventgallery_promotion['name']); ?>
                    <?php endif; ?>
                    <?php if ($eventgallery_promotion['code'] !== ''): ?>
                        <small><?php echo esc_html($this->t('COM_EVENTGALLERY_ORDER_PROMOTION_CODE_WITH_PLACEHOLDER', $eventgallery_promotion['code'])); ?></small>
                    <?php endif; ?>
                </dt>
                <dd><?php echo esc_html($eventgallery_promotion['amount']); ?></dd>
            </div>
        <?php endforeach; ?>
        <?php foreach ($eventgallery_totals['methods'] as $eventgallery_method): ?>
            <?php if ($eventgallery_method !== null): ?>
                <div class="<?php echo esc_attr($eventgallery_method['class']); ?>">
                    <dt><?php echo esc_html($this->t($eventgallery_method['label'], $eventgallery_method['name'])); ?></dt>
                    <dd><?php echo esc_html($eventgallery_method['amount']); ?></dd>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>
        <div class="total">
            <dt><?php echo esc_html($this->t('COM_EVENTGALLERY_ORDER_TOTAL')); ?></dt>
            <dd><?php echo esc_html($eventgallery_totals['total']); ?></dd>
        </div>
    </dl>
    <p class="eg-order-totals__vat"><?php echo esc_html($this->t('COM_EVENTGALLERY_ORDER_VAT_HINT_WITH_PLACEHOLDER', $eventgallery_totals['tax'])); ?></p>
</div>
