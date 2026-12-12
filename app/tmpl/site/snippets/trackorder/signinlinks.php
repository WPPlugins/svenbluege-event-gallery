<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Site\Library\Container;

defined('ABSPATH') || exit;

/**
 * The sign-in card of a platform which signs in on a page of its own (WordPress): the same card as
 * trackorder/signinform without the login form - the buttons which lead to the sign-in page and
 * to the registration, both back to the list of the orders, and, for a buyer who is signed in,
 * the link to that list. Where the platform prints the login form itself (the control `loginform`,
 * Joomla), the page shows trackorder/signinform instead.
 *
 * Who the visitor is, the sign-in page and whether the site takes registrations the identity
 * port says; the registration button is left out where it answers an empty address.
 *
 * @var \Svenbluege\Component\Eventgallery\Site\View\Trackorder\HtmlView $this
 */
$eventgallery_identity = Container::identity();
$eventgallery_orders = 'index.php?option=com_eventgallery&view=orders';
?>

<?php IF ($eventgallery_identity->current()->isGuest()): ?>
    <div class="eg-card eg-trackorder-card login">
        <div class="eg-card__header">
            <h2 class="eg-heading"><?php echo esc_html($this->t('COM_EVENTGALLERY_TRACKORDER_FORM_REGISTERED_LABEL'));?></h2>
        </div>
        <div class="eg-card__body">
            <p class="eg-muted eg-trackorder__desc"><?php echo esc_html($this->t('COM_EVENTGALLERY_TRACKORDER_FORM_REGISTERED_DESC'));?></p>
            <p class="eg-trackorder__action">
                <a href="<?php echo esc_url($eventgallery_identity->signInUrl($eventgallery_orders)); ?>" class="eg-btn eg-btn--primary button-login"><?php echo esc_html($this->t('COM_EVENTGALLERY_CHECKOUT_FORM_LOGIN_BUTTON_LABEL')); ?></a>
                <?php IF ($eventgallery_identity->registrationUrl($eventgallery_orders) !== ''): ?>
                    <a href="<?php echo esc_url($eventgallery_identity->registrationUrl($eventgallery_orders)); ?>" class="eg-btn eg-btn--quiet button-register"><?php echo esc_html($this->t('COM_EVENTGALLERY_CHECKOUT_FORM_REGISTER_BUTTON_LABEL')); ?></a>
                <?php ENDIF; ?>
            </p>
        </div>
    </div>
<?php ELSE: ?>
    <div class="eg-card eg-trackorder-card">
        <div class="eg-card__header">
            <h2 class="eg-heading"><?php echo esc_html($this->t('COM_EVENTGALLERY_TRACKORDER_VIEWORDER_LABEL'));?></h2>
        </div>
        <div class="eg-card__body">
            <p class="eg-muted eg-trackorder__desc"><?php echo esc_html($this->t('COM_EVENTGALLERY_TRACKORDER_VIEWORDER_DESC'));?></p>
            <p class="eg-trackorder__action">
                <a href="<?php echo esc_url($this->url($eventgallery_orders)); ?>" class="eg-btn eg-btn--primary"><?php echo esc_html($this->t('COM_EVENTGALLERY_TRACKORDER_VIEWORDER_LABEL'));?></a>
            </p>
        </div>
    </div>
<?php ENDIF ?>
