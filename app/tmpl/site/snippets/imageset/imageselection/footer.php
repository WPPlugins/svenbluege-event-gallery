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
 * Foot of the format dialog for one image (eg-dialog__footer): the error
 * line, the cart line and the buttons. Every change of a quantity is sent at
 * once, so the buttons only close the dialog or go to the cart.
 */
?>

<div class="eg-dialog__footer">
    <div class="eg-notice eg-notice--danger eventgallery-cart-error" role="alert" hidden>
        <?php $this->showIcon('alert', 'eg-notice__icon'); ?>
        <div class="eg-notice__body"><?php echo esc_html($this->t('COM_EVENTGALLERY_PRODUCT_BUY_IMAGES_CART_ERROR')) ?></div>
    </div>

    <?php $this->show('imageset/imageselection/feedback'); ?>

    <button type="button" class="eg-btn eg-btn--secondary eventgallery-close-overlay"
            title="<?php echo esc_attr($this->t('COM_EVENTGALLERY_PRODUCT_BUY_IMAGES_CLOSE_DESCRIPTION')) ?>"
    ><?php echo esc_html($this->t('COM_EVENTGALLERY_PRODUCT_BUY_IMAGES_CLOSE')) ?></button>
    <button type="button" class="eg-btn eg-btn--primary eventgallery-opencart" disabled
            title="<?php echo esc_attr($this->t('COM_EVENTGALLERY_PRODUCT_BUY_IMAGES_OPEN_CART')) ?>"
            data-href="<?php echo esc_url($this->url("index.php?option=com_eventgallery&view=cart")); ?>"
    ><?php $this->showIcon('cart'); ?> <?php echo esc_html($this->t('COM_EVENTGALLERY_PRODUCT_BUY_IMAGES_OPEN_CART')) ?></button>
</div>
