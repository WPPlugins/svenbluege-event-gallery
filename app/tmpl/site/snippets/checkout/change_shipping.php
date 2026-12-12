<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Site\Library\Factory\ShippingMethodFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Methods\ShippingMethod;

defined('ABSPATH') || exit;
/**
 * The shipping methods in an eg-card, one eg-card--choice each; see change_payment.php. The name
 * of a method is a text, its description a text of the site owner (richText()).
 *
 * @var ShippingMethodFactory $shippingMethodFactory
 */

$eventgallery_shippingMethodFactory = ShippingMethodFactory::getInstance();

$eventgallery_methods = $eventgallery_shippingMethodFactory->getMethods(true);
$eventgallery_currentMethod
    = $this->cart->getShippingMethod() == NULL ? $eventgallery_shippingMethodFactory->getDefaultMethod()
    : $this->cart->getShippingMethod();
?>

<div class="eg-card eg-checkout-section">
    <div class="eg-card__header"><h2 class="eg-heading" id="eg-checkout-shipping-title"><?php echo esc_html($this->t('COM_EVENTGALLERY_CART_CHECKOUT_FORM_SHIPPINGMETHOD_LABEL')) ?></h2></div>
    <?php // the radios are one group, named by the heading of the card ?>
    <div class="eg-card__body eg-method-list" role="radiogroup" aria-labelledby="eg-checkout-shipping-title">
        <?php IF(count($eventgallery_methods) == 0):?>
            <p class="eg-muted"><?php echo esc_html($this->t('COM_EVENTGALLERY_CART_CHECKOUT_NO_SHIPPINGMETHODS_CONFIGURED'))?></p>
        <?php ENDIF ?>
        <?php FOREACH ($eventgallery_methods as $eventgallery_method): ?>


        <?php

        /**
        * @var ShippingMethod $method
        */
        $eventgallery_isCurrent = $eventgallery_method->getId() == $eventgallery_currentMethod->getId();

        if ($eventgallery_method->isEligible($this->cart)==false ) {
            continue;
        }

        $eventgallery_shippingBodyContent = $eventgallery_method->getDescription();
        $eventgallery_price = $eventgallery_method->getPrice($this->cart);

        ?>
        <div class="eg-method shipping-container <?php IF ($eventgallery_isCurrent): ?>is-selected<?php ENDIF; ?>">
            <label class="eg-card eg-card--choice shipping-head" for="shippingid<?php echo esc_attr($eventgallery_method->getId()); ?>">
                <input <?php IF ($eventgallery_isCurrent): ?>checked = "checked"<?php ENDIF; ?> type="radio" class="eg-radio" id="shippingid<?php echo esc_attr($eventgallery_method->getId()); ?>" name="shippingid" value="<?php echo esc_attr($eventgallery_method->getId()); ?>" data-needs-address-data="<?php echo esc_attr($eventgallery_method->needsAddressData() ? 'true' : 'false') ?>">
                <span class="eg-card__choice-body">
                    <span class="eg-card__choice-title"><?php echo esc_html($eventgallery_method->getDisplayName()); ?></span>
                    <?php IF ($eventgallery_price->getAmount() > 0): ?>
                        <span class="eg-card__choice-price"><?php echo esc_html($eventgallery_price); ?></span>
                    <?php ENDIF; ?>
                </span>
            </label>
            <?php IF(!empty($eventgallery_shippingBodyContent)): ?>
                <div class="eg-method__details shipping-body eg-method-details"><?php echo wp_kses_post($eventgallery_shippingBodyContent) ?></div>
            <?php ENDIF; ?>
        </div>

        <?php ENDFOREACH ?>
    </div>
</div>
