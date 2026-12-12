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
 * The empty cart: an eg-empty with the way back to the images. It points to the
 * list of events; the router picks the menu item for it.
 */
$eventgallery_continueUrl = $this->url('index.php?option=com_eventgallery&view=events');
?>

<div class="eg-empty eventgallery-cart eventgallery-emptycart">
    <?php $this->showIcon('cart', 'eg-icon--xl eg-empty__icon'); ?>
    <h1 class="eg-empty__title page-title"><?php echo esc_html($this->t('COM_EVENTGALLERY_CART_EMPTY_HEADLINE')) ?></h1>
    <p class="eg-empty__text page-desc"><?php echo esc_html($this->t('COM_EVENTGALLERY_CART_EMPTY_TEXT')) ?></p>
    <a class="eg-btn eg-btn--primary eventgallery-continue-shopping" href="<?php echo esc_url($eventgallery_continueUrl) ?>">
        <?php $this->showIcon('images'); ?>
        <?php echo esc_html($this->t('COM_EVENTGALLERY_CART_EMPTY_BUTTON_EVENTS')) ?>
    </a>
</div>

<?php $this->show('footer_disclaimer'); ?>
