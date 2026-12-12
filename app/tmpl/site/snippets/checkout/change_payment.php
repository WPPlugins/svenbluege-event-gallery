<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Site\Library\Factory\PaymentMethodFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Methods\PaymentMethod;

defined('ABSPATH') || exit;

/**
 * The payment methods in an eg-card, one eg-card--choice each with the name and the
 * price. The container of the current method carries "is-selected", which also reveals
 * the details of the method below the card; the script (checkout/change_method.js) moves
 * the class along when another method is picked.
 *
 * What a method says about itself - the head of its card and its details - is a text of the
 * site owner or of the method plugin, which may hold markup (richText()).
 *
 * @var PaymentMethodFactory $paymentMethodFactory
 */

$eventgallery_paymentMethodFactory = PaymentMethodFactory::getInstance();
$eventgallery_methods = $eventgallery_paymentMethodFactory->getMethods(true);
$eventgallery_currentMethod
    = $this->cart->getPaymentMethod() == NULL ? $eventgallery_paymentMethodFactory->getDefaultMethod()
    : $this->cart->getPaymentMethod();


?>

<div class="eg-card eg-checkout-section">
    <div class="eg-card__header"><h2 class="eg-heading" id="eg-checkout-payment-title"><?php echo esc_html($this->t('COM_EVENTGALLERY_CART_CHECKOUT_FORM_PAYMENTMETHOD_LABEL')) ?></h2></div>
    <?php // the radios are one group, named by the heading of the card ?>
    <div class="eg-card__body eg-method-list" role="radiogroup" aria-labelledby="eg-checkout-payment-title">

        <?php IF(count($eventgallery_methods) == 0):?>
            <p class="eg-muted"><?php echo esc_html($this->t('COM_EVENTGALLERY_CART_CHECKOUT_NO_PAYMENTMETHODS_CONFIGURED'))?></p>
        <?php ENDIF ?>

            <?php FOREACH ($eventgallery_methods as $eventgallery_method): ?>
                <?php

                /**
                 * @var PaymentMethod $method
                 */
                $eventgallery_isCurrent = $eventgallery_method->getId() == $eventgallery_currentMethod->getId();

                if ($eventgallery_method->isEligible($this->cart)==false ) {
                    continue;
                }

                $eventgallery_paymentBodyContent = $eventgallery_method->getPaymentPageContentBody($this->cart);
                $eventgallery_price = $eventgallery_method->getPrice($this->cart);

                ?>
                <div class="eg-method payment-container <?php IF ($eventgallery_isCurrent): ?>is-selected<?php ENDIF; ?>">
                    <label class="eg-card eg-card--choice payment-head" for="paymentid<?php echo esc_attr($eventgallery_method->getId()); ?>">
                        <input <?php IF ($eventgallery_isCurrent): ?>checked = "checked"<?php ENDIF; ?> type="radio" class="eg-radio" name="paymentid" id="paymentid<?php echo esc_attr($eventgallery_method->getId()); ?>" value="<?php echo esc_attr($eventgallery_method->getId()); ?>">
                        <span class="eg-card__choice-body">
                            <span class="eg-card__choice-title"><?php echo wp_kses_post($eventgallery_method->getPaymentPageContentHead($this->cart)); ?></span>
                            <?php IF ($eventgallery_price->getAmount() > 0): ?>
                                <span class="eg-card__choice-price"><?php echo esc_html($eventgallery_price); ?></span>
                            <?php ENDIF; ?>
                        </span>
                    </label>
                    <?php IF(!empty($eventgallery_paymentBodyContent)): ?>
                        <div class="eg-method__details payment-body eg-method-details"><?php echo wp_kses_post($eventgallery_paymentBodyContent) ?></div>
                    <?php ENDIF;  ?>
                </div>
            <?php ENDFOREACH ?>

    </div>
</div>
