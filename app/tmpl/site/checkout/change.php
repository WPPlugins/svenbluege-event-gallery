<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Site\Library\Container;

defined('ABSPATH') || exit;

/**
 * The page where the buyer picks the payment and the shipping method and enters the
 * address: the page head, the login card, the three sections as eg-cards and the one
 * button of the page. The sections are the snippets checkout/change_login, change_payment,
 * change_shipping and change_address; who is signed in, and where he signs out, the identity
 * port says - the sign-out leads back to the change page, which sends a visitor whose cart left
 * with his account on to the cart. The form carries the form token where the platform has one
 * (the control "formtoken" of $this->offers()).
 */
$eventgallery_identity = Container::identity();
$eventgallery_visitor = $eventgallery_identity->current();
?>

<div class="eventgallery-checkout eventgallery-change-page">
    <div class="eg-page-head">
        <h1 class="eg-title page-title"><?php echo esc_html($this->t('COM_EVENTGALLERY_CART_CHECKOUT_CHANGE_HEADLINE')) ?></h1>
        <p class="eg-muted page-desc">
            <?php echo esc_html($this->t('COM_EVENTGALLERY_CART_CHECKOUT_CHANGE_TEXT')) ?>&nbsp;

            <?php IF (!$eventgallery_visitor->isGuest()): ?>
                <?php echo esc_html($this->t('COM_EVENTGALLERY_CHECKOUT_LOGGEDIN_LABEL', $eventgallery_visitor->name(), $eventgallery_visitor->username())); ?>
                <a class="eg-link" href="<?php echo esc_url($eventgallery_identity->logoutUrl('index.php?option=com_eventgallery&view=checkout&layout=change')) ?>"><?php echo esc_html($this->t('COM_EVENTGALLERY_CHECKOUT_LOGMEOUT')); ?></a>
            <?php ENDIF ?>
        </p>
    </div>
    <?php $this->show('checkout/change_login'); ?>

    <form action="<?php echo esc_url($this->url("index.php?option=com_eventgallery&view=checkout&task=saveChanges")) ?>"
          method="post" class="eg-form checkout-form eg-checkout-form"
          id="checkout-form"
    >

        <?php $this->show('checkout/change_payment'); ?>
        <?php $this->show('checkout/change_shipping'); ?>
        <?php $this->show('checkout/change_address'); ?>

        <div class="eg-form__actions eg-form-actions">
            <input type="submit" class="validate eg-btn eg-btn--primary eg-btn--lg eg-checkout-submit"
                   value="<?php echo esc_attr($this->t('COM_EVENTGALLERY_CART_CHECKOUT_CHANGE_FORM_CONTINUE')) ?>"/>
        </div>
        <input name="continue" value="continue" type="hidden">
        <?php IF ($this->offers('formtoken')) { $this->show('form/token'); } ?>
    </form>

</div>

<?php $this->show('footer_disclaimer'); ?>
