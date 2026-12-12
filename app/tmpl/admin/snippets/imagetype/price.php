<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('ABSPATH') || exit;

/**
 * The fields of the card Price of the format page, above which the card has no fieldset: Price
 * and Tax Rate side by side from md, the section "Quantity prices and packages" with the quantity
 * price editor - the heading names it, its label stays for screen readers - and Price Type and
 * Price Scope, shown only while the editor holds a quantity price ($this->hasQuantityPrices, then
 * media/backend/js/FormatPage.js), and Free Quantity and Max Price side by side. See
 * documentation_internal/concepts/format-screens.md, "The format page".
 *
 * The white space around the fields is the one the page printed when the block was a string of
 * the template, so the page is the same bytes (FormatScreensRenderingTest).
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\View\Imagetype\HtmlView $this
 */
?>
            <div class="eg-form-row"><?php $this->showField($this->form, 'price'); ?><?php $this->showField($this->form, 'taxrate'); ?></div><?php // two fields side by side from md, one below the other on a phone ?>
            <div class="eg-form-section" role="group" aria-labelledby="eg-format-quantity-heading" data-eg-quantity-prices>
                <h3 class="eg-form-section__heading" id="eg-format-quantity-heading"><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPE_QUANTITY_HEADING')); ?></h3>
                <p class="eg-form-hint eg-form-section__hint"><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPE_QUANTITY_HINT')); ?></p>
                <?php // the heading names the editor; its label stays in the markup for screen readers ?>
                <?php $this->showField($this->form, 'scaleprice', ['hiddenLabel' => true]); ?>
                <div class="eg-form-row" data-eg-quantity-rules<?php if (!$this->hasQuantityPrices): ?> hidden<?php endif; ?>><?php $this->showField($this->form, 'scalepricetype'); ?><?php $this->showField($this->form, 'scalepricescope'); ?></div><?php // only while quantity prices exist ?>
            </div>
            <div class="eg-form-row"><?php $this->showField($this->form, 'freequantity'); ?><?php $this->showField($this->form, 'flatprice'); ?></div><?php // both optional: an emptied field is stored as 0 ?>
            <?php
