<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Site\Library\Database\Localizablestring;

defined('ABSPATH') || exit;
/**
 * The review of the checkout: the page head, the summary of the order, the promotion
 * code, the consent to the terms and the newsletter opt-in (both an eg-consent card, one look
 * for the two choices about the buyer's data; the opt-in is never a condition of the order),
 * the links to the disclaimer and the legal pages, and the two buttons.
 *
 * The links to the privacy policy, the terms and the legal notes are what the site owner typed in
 * the options, handed through the URL builder (an internal address is routed, any other stays as
 * it is); the disclaimer is a text of the site owner (richText()). The form carries the form
 * token where the platform has one (the control "formtoken" of $this->offers()).
 *
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration $this
 */


$eventgallery_disclaimerObject = new Localizablestring($this->config->getCheckout()->getCheckoutDisclaimer());
$eventgallery_disclaimer = !empty($eventgallery_disclaimerObject->get()) ? $eventgallery_disclaimerObject->get() : $this->t('COM_EVENTGALLERY_CART_CHECKOUT_ORDER_MAIL_CONFIRMATION_DISCLAIMER');
/**
 * @var $cart \Svenbluege\Component\Eventgallery\Site\Library\Cart
 */
$eventgallery_cart = $this->cart;

?>



<div class="eventgallery-checkout eventgallery-review-page">
    <div class="eg-page-head">
        <h1 class="eg-title page-title"><?php echo esc_html($this->t('COM_EVENTGALLERY_CART_CHECKOUT_REVIEW_HEADLINE')) ?></h1>
        <p class="eg-muted page-desc"><?php echo esc_html($this->t('COM_EVENTGALLERY_CART_CHECKOUT_REVIEW_TEXT')) ?>&nbsp;</p>
    </div>

    <?php
    /**
     * The form element the code field further down is attached to. A form cannot
     * be nested inside another one, so it is rendered before the checkout form
     * starts.
     */
    IF ($this->config->getCart()->doShowPromotionCodeForm()):
        $this->returnview = 'checkout';
        $this->show('order/promotioncodeform');
    ENDIF ?>

    <form action="<?php echo esc_url($this->url("index.php?option=com_eventgallery&view=checkout&task=createOrder")) ?>"
          method="post" class="eg-form form-validate checkout-form" data-eg-submit-once>

        <?php $this->edit = true; $this->lineitemcontainer = $eventgallery_cart; $this->show('checkout/summary'); ?>

        <?php
        /**
         * The code field sits below the summary and above the buttons. Its form
         * element is rendered before this form, see order/promotioncodeform.
         */
        IF ($this->config->getCart()->doShowPromotionCodeForm()):
            $this->lineitemcontainer = $eventgallery_cart;
            $this->returnview = 'checkout';
            $this->show('order/promotioncode');
        ENDIF ?>

        <?php
        /*
         * The consent is required in the markup, so a browser refuses the order without it even
         * when no script runs; CheckoutController::createOrder() checks it again. The newsletter
         * opt-in is its own choice: until 7.0.0 it was only printed together with the consent, so
         * the option "Show newsletter opt-in" did nothing on a site without the terms checkbox.
         */
        $eventgallery_useConsent = $this->config->getCheckout()->doUseTermsAndConditionsCheckbox();
        $eventgallery_showNewsletter = $this->config->getCheckout()->doShowNewsletterOptIn();
        ?>
        <?php IF ($eventgallery_useConsent || $eventgallery_showNewsletter):?>
            <fieldset class="eg-review-consent">
                <?php IF ($eventgallery_useConsent):?>
                    <label class="eg-consent" for="tac">
                        <input class="eg-check validate required" type="checkbox" name="tac" id="tac" value="1" required>
                        <span class="eg-consent__text"><?php echo esc_html($this->t('COM_EVENTGALLERY_CART_CHECKOUT_TERMCONDITIONS_CHECKBOX_LABEL')) ?></span>
                    </label>
                <?php ENDIF; ?>
                <?php IF($eventgallery_showNewsletter):?>
                    <label class="eg-consent" for="newsletter_optin">
                        <input class="eg-check" type="checkbox" name="newsletter_optin" id="newsletter_optin" <?php IF ($eventgallery_cart->isNewsletterOptIn()): ?>checked="checked"<?php ENDIF; ?>>
                        <span class="eg-consent__text"><?php echo esc_html($this->t('COM_EVENTGALLERY_CART_CHECKOUT_NEWSLETTER_OPTIN_CHECKBOX_LABEL')) ?></span>
                    </label>
                <?php ENDIF?>
            </fieldset>
        <?php ENDIF; ?>

        <ul class="eg-review-links">
            <li><a class="eg-link disclaimer" data-eventgallery-overlay="content" href="#mb_disclaimer"><?php echo esc_html($this->t('COM_EVENTGALLERY_CART_CHECKOUT_REVIEW_DISCLAIMER'))?></a></li>
            <?php $eventgallery_href = empty($this->config->getCheckout()->getPrivacyPolicyLink()) ? null : $this->url($this->config->getCheckout()->getPrivacyPolicyLink()); IF($eventgallery_href !== null):?>
                <li><?php IF($eventgallery_href !== ''):?><a class="eg-link pp"       target="_blank" rel="nofollow" href="<?php echo esc_url($eventgallery_href);?>"><?php ENDIF; echo esc_html($this->t('COM_EVENTGALLERY_CART_CHECKOUT_REVIEW_PRIVACYPOLICY')); IF($eventgallery_href !== ''):?></a><?php ENDIF?></li>
            <?php ENDIF?>
            <?php $eventgallery_href = empty($this->config->getCheckout()->getTermsAndConditionsLink()) ? null : $this->url($this->config->getCheckout()->getTermsAndConditionsLink()); IF($eventgallery_href !== null):?>
                <li><?php IF($eventgallery_href !== ''):?><a class="eg-link tac"      target="_blank" rel="nofollow" href="<?php echo esc_url($eventgallery_href);?>"><?php ENDIF; echo esc_html($this->t('COM_EVENTGALLERY_CART_CHECKOUT_REVIEW_TAC')); IF($eventgallery_href !== ''):?></a><?php ENDIF?></li>
            <?php ENDIF?>
            <?php $eventgallery_href = empty($this->config->getCheckout()->getImpressLink()) ? null : $this->url($this->config->getCheckout()->getImpressLink()); IF($eventgallery_href !== null):?>
                <li><?php IF($eventgallery_href !== ''):?><a class="eg-link impress"  target="_blank" rel="nofollow" href="<?php echo esc_url($eventgallery_href);?>"><?php ENDIF; echo esc_html($this->t('COM_EVENTGALLERY_CART_CHECKOUT_REVIEW_IMPRESS')); IF($eventgallery_href !== ''):?></a><?php ENDIF?></li>
            <?php ENDIF?>
        </ul>

        <div hidden>
            <div id="mb_disclaimer" class="inline-content">
                <div class="eventgallery-checkout-disclaimer-content">
                    <?php echo wp_kses_post($eventgallery_disclaimer); ?>
                </div>
            </div>
        </div>

        <div class="eg-form__actions eg-form-actions">
            <a class="eg-btn eg-btn--secondary" href="<?php echo esc_url($this->url(
                    "index.php?option=com_eventgallery&view=checkout&task=change"
                )) ?>"><?php echo esc_html($this->t('COM_EVENTGALLERY_CART_CHECKOUT_REVIEW_FORM_CHANGE')) ?></a>

            <input name="continue" type="submit" class="eg-btn eg-btn--primary"
                   value="<?php echo esc_attr($this->t('COM_EVENTGALLERY_CART_CHECKOUT_REVIEW_FORM_CONTINUE')) ?>"/>
        </div>
        <?php /* The total this page shows. The order is only created at this total; if the cart
                 comes to another one when the buyer confirms, the page is shown again. */ ?>
        <input type="hidden" name="reviewed_total"
               value="<?php echo esc_attr(number_format((float)$eventgallery_cart->getTotal()->getAmount(), 2, '.', '')) ?>"/>
        <?php IF ($this->offers('formtoken')) { $this->show('form/token'); } ?>
    </form>
</div>



<?php $this->show('footer_disclaimer'); ?>
