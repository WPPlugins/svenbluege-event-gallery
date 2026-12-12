<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Site\Library\ImageLineitem;

defined('ABSPATH') || exit;

/**
 * The cart page: the rows as eg-cart-row cards, the totals as an eg-summary, the
 * promotion code and the buttons.
 *
 * Every change to a row - quantity, format, comment, remove - is sent to the
 * server by the script right away, which answers with the rows and the
 * summary rendered anew. The form around it is the fallback without
 * JavaScript: it posts every field to updateCart, and "Continue to Checkout"
 * still goes through it.
 *
 * The form carries the form token where the platform has one (the control "formtoken" of
 * $this->offers()), and the button which goes on to the checkout where it has a checkout (the
 * control "checkout").
 *
 * @var \Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main $this->config;
 */
// "Continue shopping" leads to the list of events; the router picks the menu item for it
$eventgallery_continueUrl = $this->url('index.php?option=com_eventgallery&view=events');

?>


<div class="eventgallery-cart">
    <div class="eg-page-head">
        <h1 class="eg-title page-title"><?php echo esc_html($this->t('COM_EVENTGALLERY_CART_CHECKOUT_ITEMS_IN_YOUR_CART')) ?></h1>
        <p class="eg-muted page-desc"><?php echo esc_html($this->t('COM_EVENTGALLERY_CART_TEXT')) ?></p>
    </div>

    <div class="eg-notice eg-notice--danger eventgallery-cart-error" role="alert" hidden>
        <?php $this->showIcon('alert', 'eg-notice__icon'); ?>
        <div class="eg-notice__body"><?php echo esc_html($this->t('COM_EVENTGALLERY_PRODUCT_BUY_IMAGES_CART_ERROR')) ?></div>
    </div>

    <?php // what a change did, for a screen reader: the new total (cart/cart.js writes it) ?>
    <p class="eg-sr-only eventgallery-cart-status" role="status" data-template="<?php echo esc_attr($this->t('COM_EVENTGALLERY_CART_STATUS_TOTAL')) ?>"></p>

    <?php // the notice of a format change which was not taken (CartController::updateLineItem()); the script writes its text ?>
    <div class="eg-notice eg-notice--warning eventgallery-cart-notice" role="status" hidden>
        <?php $this->showIcon('warning', 'eg-notice__icon'); ?>
        <div class="eg-notice__body"></div>
    </div>

    <form action="<?php echo esc_url($this->url("index.php?option=com_eventgallery&view=cart&task=updateCart")) ?>" method="post"
          class="eg-form form-validate cart-form">
        <?php
        /**
         * The default button of the form: Enter in a field submits through the first
         * submit button in the form, and that must update the cart, not copy the
         * first row (the Copy button of a row is a submit button with its own
         * formaction, the fallback without JavaScript).
         */
        ?>
        <button type="submit" name="updateCart" value="true" tabindex="-1" aria-hidden="true" hidden></button>
        <div class="cart-items">
            <?php foreach ($this->cart->getLineItems() as $eventgallery_lineitem) :
                /** @var ImageLineitem $lineitem */
                $this->lineitem = $eventgallery_lineitem;
                $this->show('cart/lineitem');
            endforeach ?>
        </div>

        <?php $this->edit = false; $this->lineitemcontainer = $this->cart; $this->show('order/total'); ?>

        <?php
        /**
         * The code field sits below the summary and above the buttons. Its form
         * element is rendered after this form, see order/promotioncodeform.
         */
        IF ($this->config->getCart()->doShowPromotionCodeForm()):
            $this->lineitemcontainer = $this->cart;
            $this->returnview = 'cart';
            $this->show('order/promotioncode');
        ENDIF ?>

        <div class="eg-form__actions eg-form-actions">
            <div class="secondary-actions">
                <a class="eg-btn eg-btn--secondary eventgallery-continue-shopping" href="<?php echo esc_url($eventgallery_continueUrl) ?>"
                ><?php $this->showIcon('images'); ?> <?php echo esc_html($this->t('COM_EVENTGALLERY_CART_CONTINUE_SHOPPING')) ?></a>
                <button type="button" class="eg-btn eg-btn--danger eventgallery-removeAll"
                ><?php echo esc_html($this->t('COM_EVENTGALLERY_CART_FORM_REMOVE_ALL')) ?></button>
            </div>
            <noscript>
                <button name="updateCart" value="true" type="submit" class="validate eg-btn eg-btn--secondary eventgallery-update"
                ><?php echo esc_html($this->t('COM_EVENTGALLERY_CART_FORM_UPDATE')) ?></button>
            </noscript>
            <?php IF ($this->offers('checkout')): ?>
                <button name="continue" value="true" type="submit" class="validate eg-btn eg-btn--primary"><?php echo esc_html($this->t('COM_EVENTGALLERY_CART_FORM_CONTINUE')) ?></button>
            <?php ENDIF ?>
        </div>
        <?php IF ($this->offers('formtoken')) { $this->show('form/token'); } ?>
    </form>

    <?php
    /**
     * The form element the code field above is attached to. A form cannot be
     * nested inside another one, so it lives outside of the cart form.
     */
    IF ($this->config->getCart()->doShowPromotionCodeForm()):
        $this->returnview = 'cart';
        $this->show('order/promotioncodeform');
    ENDIF ?>
</div>
<?php $this->show('footer_disclaimer'); ?>
