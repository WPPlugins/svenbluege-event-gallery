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
 * The address section of the checkout, an eg-card. Which of the two blocks is shown
 * depends on the shipping method: one without an address for downloads, one with
 * billing and optionally a different shipping address for prints. The script
 * (checkout/change_address.js) switches between them; the choice between one and two
 * addresses is a pair of eg-card--choice cards.
 *
 * Every field is the snippet form/field (the label above, the control, the help and the error of
 * the field below, two fields in one row where the form XML says so): the view hands the forms
 * over, the snippet prints their fields one by one.
 *
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration $this
 */
$eventgallery_sameAddress = $this->cart->getShippingAddress() == NULL
    || $this->cart->getBillingAddress() == NULL
    || $this->cart->getShippingAddress()->getId() == $this->cart->getBillingAddress()->getId();
?>
<div class="eg-card eg-checkout-section">
    <div class="eg-card__header"><h2 class="eg-heading"><?php echo esc_html($this->t('COM_EVENTGALLERY_CHECKOUT_ADDRESS_SECTION_LABEL'));?></h2></div>
    <div class="eventgallery-checkout-address eventgallery-checkout-form-without-address">
        <div class="eg-card__body">
            <fieldset class="userdata-fieldset">
                <?php foreach ($this->userdataformwithname->getFieldset() as $eventgallery_field): ?>
                    <?php $this->field = $eventgallery_field; $this->show('form/field'); ?>
                <?php endforeach; ?>
            </fieldset>
        </div>
    </div>


    <div class="eventgallery-checkout-address eventgallery-checkout-form-with-address">
        <div class="eg-card__body">
            <fieldset class="userdata-fieldset">
                <?php foreach ($this->userdataform->getFieldset() as $eventgallery_field): ?>
                    <?php $this->field = $eventgallery_field; $this->show('form/field'); ?>
                <?php endforeach; ?>
            </fieldset>
        </div>


        <div class="eg-card__body" id="address-input-area">
            <fieldset class="billing-address-fieldset">
                <?php foreach ($this->billingform->getFieldset() as $eventgallery_field): ?>
                    <?php $this->field = $eventgallery_field; $this->show('form/field'); ?>
                <?php endforeach; ?>
            </fieldset>

            <fieldset class="ship-to_different-address-fieldset eg-field">
                <legend class="eg-field__label"><?php echo esc_html($this->t('COM_EVENTGALLERY_CART_CHECKOUT_FORM_SHIPTODIFFERENTADDRESS')) ?></legend>
                <div class="eg-choice-grid">
                    <label class="eg-card eg-card--choice" for="shiptodifferentaddress-false">
                        <input autocomplete="off" type="radio" id="shiptodifferentaddress-false" name="shiptodifferentaddress"
                               class="eg-radio" value="false"<?php IF ($eventgallery_sameAddress): ?> checked="checked"<?php ENDIF; ?>>
                        <span class="eg-card__choice-body"><span class="eg-card__choice-title"><?php echo esc_html($this->t('COM_EVENTGALLERY_CART_CHECKOUT_FORM_SHIPTODIFFERENTADDRESS_FALSE')) ?></span></span>
                    </label>
                    <label class="eg-card eg-card--choice" for="shiptodifferentaddress-true">
                        <input autocomplete="off" type="radio" id="shiptodifferentaddress-true" name="shiptodifferentaddress"
                               class="eg-radio shiptodifferentaddress" value="true"<?php IF (!$eventgallery_sameAddress): ?> checked="checked"<?php ENDIF; ?>>
                        <span class="eg-card__choice-body"><span class="eg-card__choice-title"><?php echo esc_html($this->t('COM_EVENTGALLERY_CART_CHECKOUT_FORM_SHIPTODIFFERENTADDRESS_TRUE')) ?></span></span>
                    </label>
                </div>
            </fieldset>

            <fieldset class="shipping-address-fieldset">
                <?php foreach ($this->shippingform->getFieldset() as $eventgallery_field): ?>
                    <?php $this->field = $eventgallery_field; $this->show('form/field'); ?>
                <?php endforeach; ?>
            </fieldset>

        </div>

    </div>
</div>
