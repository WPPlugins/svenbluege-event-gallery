<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Site\Library\Cart;
use Svenbluege\Component\Eventgallery\Site\Library\Common\Money;
use Svenbluege\Component\Eventgallery\Site\Library\Pricing\ScalePriceState;

defined('ABSPATH') || exit;
/**
 * The totals of a cart or an order as an eg-summary: the subtotal, the promotions, the
 * surcharge, the shipping and the payment, the total and the VAT note. .cart-summary and
 * .summary-row stay as the hooks of the cart script and the tests.
 *
 * A shipping which costs nothing says "Free"; a payment which costs nothing has no line - the
 * review and the order page name the payment method above, and "Cash on pickup 0.00 EUR" was
 * only noise (until 7.0.0).
 *
 * A cart whose scale prices lowered the price (the cart page and the review of the checkout)
 * starts with what its items cost at the prices of the formats, "Total at regular prices"
 * (.regular-total), then the scale discount in the colour of a saving and then the subtotal, the
 * sum of the rows, as every other cart (the maintainer's answers 49 and 68):
 * ScalePriceState::cartDiscount(), what the paid items of the formats with scale prices cost at
 * the price of the format minus what their rows cost. Until answer 68 the first line was called
 * "Subtotal", while the mini cart and the format dialog call the sum of the rows so. An order
 * shows its stored subtotal only: the price of a format may have changed since.
 *
 * .subtotal marks the line of the subtotal, with and without the scale discount.
 *
 * The names of the promotions, of the surcharge, of the shipping and of the payment are texts
 * (text()): they are typed in the backend and printed as they are, tags included.
 *
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration $this
 */
$eventgallery_shipping = $this->lineitemcontainer->getShippingMethodServiceLineItem();
$eventgallery_payment = $this->lineitemcontainer->getPaymentMethodServiceLineItem();
$eventgallery_surcharge = $this->lineitemcontainer->getSurchargeServiceLineItem();
$eventgallery_subtotal = $this->lineitemcontainer->getSubTotal();
$eventgallery_scaleDiscount = $this->lineitemcontainer instanceof Cart ? ScalePriceState::cartDiscount($this->lineitemcontainer)->getAmount() : 0;
// a method which costs nothing: the shipping says "Free", the payment has no line
$eventgallery_shippingIsFree = $eventgallery_shipping != NULL && abs((float) $eventgallery_shipping->getPrice()->getAmount()) < 0.005;
$eventgallery_paymentIsFree = $eventgallery_payment != NULL && abs((float) $eventgallery_payment->getPrice()->getAmount()) < 0.005;
?>
<div class="eg-summary cart-summary">
    <?php IF ($eventgallery_scaleDiscount > 0): ?>
        <div class="eg-summary__row summary-row regular-total">
            <span><?php echo esc_html($this->t('COM_EVENTGALLERY_CART_REGULAR_PRICE_TOTAL')) ?></span>
            <span><?php echo esc_html(new Money($eventgallery_subtotal->getAmount() + $eventgallery_scaleDiscount, '')); ?></span>
        </div>
        <div class="eg-summary__row eg-summary__row--success summary-row scale-discount">
            <span><?php echo esc_html($this->t('COM_EVENTGALLERY_CART_SCALE_DISCOUNT')) ?></span>
            <span><?php echo esc_html(new Money(-$eventgallery_scaleDiscount, '')); ?></span>
        </div>
    <?php ENDIF ?>
    <div class="eg-summary__row summary-row subtotal">
        <span><?php echo esc_html($this->t('COM_EVENTGALLERY_CART_SUBTOTAL')) ?></span>
        <span><?php echo esc_html($eventgallery_subtotal); ?></span>
    </div>

    <?php foreach ($this->lineitemcontainer->getPromotionServiceLineItems() as $eventgallery_promotionlineitem): ?>
        <div class="eg-summary__row eg-summary__row--muted summary-row promotion">
            <span><?php echo esc_html($eventgallery_promotionlineitem->getDisplayName()); ?></span>
            <span><?php echo esc_html($eventgallery_promotionlineitem->getPrice()); ?></span>
        </div>
    <?php endforeach ?>
    <?php IF ($eventgallery_surcharge != NULL): ?>
        <div class="eg-summary__row summary-row">
            <span><?php echo esc_html($eventgallery_surcharge->getDisplayName()); ?></span>
            <span><?php echo esc_html($eventgallery_surcharge->getPrice()); ?></span>
        </div>
     <?php ENDIF ?>
    <?php IF ($eventgallery_shipping != NULL): ?>
        <div class="eg-summary__row summary-row shipping">
            <span><?php echo esc_html($eventgallery_shipping->getDisplayName()); ?></span>
            <span><?php echo esc_html($eventgallery_shippingIsFree ? $this->t('COM_EVENTGALLERY_CART_SHIPPING_FREE') : $eventgallery_shipping->getPrice()); ?></span>
        </div>
    <?php ENDIF ?>
    <?php IF ($eventgallery_payment != NULL && !$eventgallery_paymentIsFree): ?>
        <div class="eg-summary__row summary-row payment">
            <span><?php echo esc_html($eventgallery_payment->getDisplayName()); ?></span>
            <span><?php echo esc_html($eventgallery_payment->getPrice()); ?></span>
        </div>
    <?php ENDIF ?>
    <div class="eg-summary__row eg-summary__row--total summary-row total">
        <span><?php echo esc_html($this->t('COM_EVENTGALLERY_CART_TOTAL')) ?></span>
        <span><?php echo esc_html($this->lineitemcontainer->getTotal()); ?></span>
    </div>
    <?php IF ($this->config->getCheckout()->doShowVat()): ?>
        <div class="eg-summary__note vat-note"><?php echo esc_html($this->t('COM_EVENTGALLERY_CART_VAT_HINT_WITH_PLACEHOLDER', $this->lineitemcontainer->getTax())) ?></div>
    <?php ENDIF ?>
</div>
