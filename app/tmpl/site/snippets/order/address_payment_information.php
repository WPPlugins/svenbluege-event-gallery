<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Site\Library\LineitemContainer;

defined('ABSPATH') || exit;
/**
 * The addresses and the payment of an order. What the payment method says about itself - its
 * name and its content on the review and on the confirmation - is a text of the site owner or of
 * the method plugin, which may hold markup (richText()).
 *
 * @var LineitemContainer $lineitemcontainer
 */
$eventgallery_lineitemcontainer = $this->lineitemcontainer;
?>
<div class="address-and-payment-information">
    <?php IF ($eventgallery_lineitemcontainer->getBillingAddress() != null):?>
        <div class="review-billing-address">
            <h3 class="eg-review-heading"><?php echo esc_html($this->t('COM_EVENTGALLERY_CART_CHECKOUT_REVIEW_BILLINGADDRESS_HEADLINE')) ?></h3>
            <?php $this->address = $eventgallery_lineitemcontainer->getBillingAddress(); $this->show('order/address') ?>
        </div>
    <?php ENDIF ?>

    <?php IF ($eventgallery_lineitemcontainer->getShippingAddress() != null):?>
        <div class="review-shipping-address">
            <h3 class="eg-review-heading"><?php echo esc_html($this->t('COM_EVENTGALLERY_CART_CHECKOUT_REVIEW_SHIPPINGADDRESS_HEADLINE')) ?></h3>
            <?php $this->address = $eventgallery_lineitemcontainer->getShippingAddress(); $this->show('order/address') ?>
        </div>
    <?php ENDIF ?>

    <?php IF ($eventgallery_lineitemcontainer->getPaymentMethodServiceLineItem() != null):?>
        <div class="review-payment">
            <h3 class="eg-review-heading"><?php echo esc_html($this->t('COM_EVENTGALLERY_CART_CHECKOUT_REVIEW_PAYMENT_HEADLINE')) ?></h3>
            <p><strong><?php echo wp_kses_post($eventgallery_lineitemcontainer->getPaymentMethodServiceLineItem()->getMethod()->getDisplayName()); ?></strong></p>

            <?php IF (isset($this->edit) && $this->edit == true) :?>
                <p><?php echo wp_kses_post($eventgallery_lineitemcontainer->getPaymentMethodServiceLineItem()->getMethod()->getMethodReviewContent($eventgallery_lineitemcontainer, false));?></p>
                <p class="eg-review-edit">
                <a class="eg-btn eg-btn--secondary eg-btn--sm" href="<?php echo esc_url($this->url(
                    "index.php?option=com_eventgallery&view=checkout&task=change"
                )) ?>"><?php $this->showIcon('edit'); ?>&nbsp;<?php echo esc_html($this->t('COM_EVENTGALLERY_CART_CHECKOUT_REVIEW_FORM_CHANGE')) ?></a>
                </p>
            <?php ELSE: ?>
                <p><?php echo wp_kses_post($eventgallery_lineitemcontainer->getPaymentMethodServiceLineItem()->getMethod()->getMethodConfirmContent($eventgallery_lineitemcontainer, false));?></p>
            <?php ENDIF ?>
        </div>
    <?php ENDIF ?>
</div>
