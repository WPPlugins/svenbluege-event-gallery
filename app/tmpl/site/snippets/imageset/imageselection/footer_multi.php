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
 * Foot of the format dialog for several images (eg-dialog__footer).
 *
 * Unlike the single-image dialog nothing is sent while the quantities are
 * changed. The first group of buttons holds "Cancel" and "Add to cart"; once
 * the request succeeded the script swaps it for the second group with the
 * success message, "Continue Shopping" and "View cart". The script writes
 * the texts into the body of the notices and the label of the button.
 */
?>

<div class="eg-dialog__footer">
    <div class="eg-notice eg-notice--danger eventgallery-cart-error" role="alert" hidden>
        <?php $this->showIcon('alert', 'eg-notice__icon'); ?>
        <div class="eg-notice__body"><?php echo esc_html($this->t('COM_EVENTGALLERY_PRODUCT_BUY_IMAGES_CART_ERROR')) ?></div>
    </div>

    <div class="eg-notice eg-notice--success eventgallery-multi-success" role="status" hidden
         data-template="<?php echo esc_attr($this->t('COM_EVENTGALLERY_PRODUCT_BUY_IMAGES_MULTI_SUCCESS')) ?>"
         data-template-one="<?php echo esc_attr($this->t('COM_EVENTGALLERY_PRODUCT_BUY_IMAGES_MULTI_SUCCESS_1')) ?>">
        <?php $this->showIcon('success', 'eg-notice__icon'); ?>
        <div class="eg-notice__body"></div>
    </div>

    <div class="eg-notice eg-notice--warning eventgallery-multi-partial-error" role="alert" hidden
         data-template="<?php echo esc_attr($this->t('COM_EVENTGALLERY_PRODUCT_BUY_IMAGES_MULTI_PARTIAL_ERROR')) ?>"
         data-template-one="<?php echo esc_attr($this->t('COM_EVENTGALLERY_PRODUCT_BUY_IMAGES_MULTI_PARTIAL_ERROR_1')) ?>">
        <?php $this->showIcon('warning', 'eg-notice__icon'); ?>
        <div class="eg-notice__body"></div>
    </div>

    <?php $this->show('imageset/imageselection/feedback'); ?>

    <div class="eg-dialog__actions eg-multi-actions-select">
        <button type="button" class="eg-btn eg-btn--secondary eventgallery-close-overlay"
                title="<?php echo esc_attr($this->t('COM_EVENTGALLERY_PRODUCT_BUY_IMAGES_CLOSE_DESCRIPTION')) ?>"
        ><?php echo esc_html($this->t('COM_EVENTGALLERY_PRODUCT_BUY_IMAGES_CANCEL')) ?></button>
        <button type="button" class="eg-btn eg-btn--primary eventgallery-add-selection" disabled
                data-template="<?php echo esc_attr($this->t('COM_EVENTGALLERY_PRODUCT_BUY_IMAGES_ADD_SELECTION_COUNT')) ?>"
                data-template-one="<?php echo esc_attr($this->t('COM_EVENTGALLERY_PRODUCT_BUY_IMAGES_ADD_SELECTION_COUNT_1')) ?>"
        ><?php $this->showIcon('cart-plus'); ?> <span class="eg-btn__label"><?php echo esc_html($this->t('COM_EVENTGALLERY_PRODUCT_BUY_IMAGES_ADD_SELECTION')) ?></span></button>
    </div>

    <div class="eg-dialog__actions eg-multi-actions-done" hidden>
        <button type="button" class="eg-btn eg-btn--secondary eventgallery-close-overlay"
                title="<?php echo esc_attr($this->t('COM_EVENTGALLERY_PRODUCT_BUY_IMAGES_CLOSE_DESCRIPTION')) ?>"
        ><?php echo esc_html($this->t('COM_EVENTGALLERY_PRODUCT_BUY_IMAGES_CLOSE')) ?></button>
        <button type="button" class="eg-btn eg-btn--primary eventgallery-opencart"
                title="<?php echo esc_attr($this->t('COM_EVENTGALLERY_PRODUCT_BUY_IMAGES_OPEN_CART')) ?>"
                data-href="<?php echo esc_url($this->url("index.php?option=com_eventgallery&view=cart")); ?>"
        ><?php $this->showIcon('cart'); ?> <?php echo esc_html($this->t('COM_EVENTGALLERY_PRODUCT_BUY_IMAGES_OPEN_CART')) ?></button>
    </div>
</div>
