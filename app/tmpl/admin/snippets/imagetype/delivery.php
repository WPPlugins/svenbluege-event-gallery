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
 * The fields of the card Delivery of the format page: Is digital, the Watermark (only while
 * digital), "Offered for" with Supports Images and Supports Video side by side and one hint for
 * both, then Size and Max Order Quantity side by side. See
 * documentation_internal/concepts/format-screens.md, "The format page".
 *
 * The white space around the fields is the one the page printed when the block was a string of
 * the template, so the page is the same bytes (FormatScreensRenderingTest).
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\View\Imagetype\HtmlView $this
 */
?>
            <?php $this->showField($this->form, 'isdigital'); ?>
            <?php $this->showField($this->form, 'watermarkid'); ?>
            <div class="eg-form-subgroup" role="group" aria-labelledby="eg-format-offered-for" aria-describedby="eg-format-offered-for-hint">
                <p class="eg-form-subgroup__label" id="eg-format-offered-for"><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPE_OFFERED_FOR')); ?></p>
                <div class="eg-form-row"><?php $this->showField($this->form, 'supportsimage'); ?><?php $this->showField($this->form, 'supportsvideo'); ?></div><?php // the two switches share the hint below ?>
                <p class="eg-form-hint" id="eg-format-offered-for-hint"><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPE_OFFERED_FOR_HINT')); ?></p>
            </div>
            <div class="eg-form-row"><?php $this->showField($this->form, 'size'); ?><?php $this->showField($this->form, 'maxorderquantity'); ?></div><?php // two fields side by side from md ?>
            <?php
