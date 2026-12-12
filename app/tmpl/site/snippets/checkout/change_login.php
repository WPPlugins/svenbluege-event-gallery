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
 * The invitation to log in before the checkout, one line: an eg-notice with the sentence and
 * the login and the registration as small buttons at its end; only for a guest and when the
 * option says so. Until 7.0.0 it was a card of its own with a heading, the first and largest
 * block of the page on a phone, before anything the buyer had to fill in.
 *
 * Who the visitor is, the address of the sign-in and the one of the registration come from the
 * identity port; the registration is offered where the platform takes registrations (the address
 * is empty otherwise). The way back is the change page.
 *
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration $this
 */
$eventgallery_showLoginForm = $this->config->getCheckout()->doUseLoginForm();
$eventgallery_identity = Container::identity();

?>

<?php IF ($eventgallery_showLoginForm && $eventgallery_identity->current()->isGuest()): ?>
    <?php
        // back to the change page after the login (the platform adds the menu item of the page
        // when it has one: a checkout without an active menu item printed a PHP warning until 7.0.0)
        $eventgallery_changePage = 'index.php?option=com_eventgallery&view=checkout&layout=change';
        $eventgallery_loginUrl = $eventgallery_identity->signInUrl($eventgallery_changePage);
        $eventgallery_registrationUrl = $eventgallery_identity->registrationUrl($eventgallery_changePage);
    ?>
    <div class="eg-notice eg-checkout-login" role="group" aria-label="<?php echo esc_attr($this->t('COM_EVENTGALLERY_CHECKOUT_FORM_REGISTERED_LABEL'));?>">
        <?php $this->showIcon('user', 'eg-notice__icon'); ?>
        <p class="eg-notice__body"><?php echo esc_html($this->t('COM_EVENTGALLERY_CHECKOUT_FORM_REGISTERED_DESC'));?></p>
        <div class="eg-notice__action eg-checkout-login__actions">
            <a href="<?php echo esc_url($eventgallery_loginUrl) ?>" class="eg-btn eg-btn--secondary eg-btn--sm button-login"><?php echo esc_html($this->t('COM_EVENTGALLERY_CHECKOUT_FORM_LOGIN_BUTTON_LABEL'))?></a>
            <?php IF ($eventgallery_registrationUrl !== ''): ?>
                <a href="<?php echo esc_url($eventgallery_registrationUrl) ?>" class="eg-btn eg-btn--quiet eg-btn--sm button-register"><?php echo esc_html($this->t('COM_EVENTGALLERY_CHECKOUT_FORM_REGISTER_BUTTON_LABEL'))?></a>
            <?php ENDIF; ?>
        </div>
    </div>
<?php ENDIF ?>
