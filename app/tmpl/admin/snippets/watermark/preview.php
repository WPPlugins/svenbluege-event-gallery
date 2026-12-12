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
 * The preview of the form of a watermark, below the heading of its card: the landscape and the
 * portrait sample with the saved watermark ($this->previews, orientation => address), which
 * media/backend/js/WatermarkPreview.js renders again from the fields of the page through the task
 * $this->previewTask, the caption, and the line which says that an update failed. See
 * documentation_internal/concepts/watermarks.md, "The form".
 *
 * The white space around the block is the one the form printed when the block was a string of
 * the template, so the form is the same bytes (WatermarkScreensRenderingTest).
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\View\Watermark\HtmlView $this
 */
?>
            <div class="eg-watermark-preview" data-eg-watermark-preview-card data-eg-preview-task="<?php echo esc_url($this->previewTask); ?>" data-eg-preview-error="<?php echo esc_attr($this->t('COM_EVENTGALLERY_WATERMARK_PREVIEW_ERROR')); ?>">
                <?php foreach ($this->previews as $eventgallery_orientation => $eventgallery_url): ?>
                    <figure class="eg-watermark-preview__sample">
                        <img src="<?php echo esc_url($eventgallery_url); ?>" data-eg-watermark-preview="<?php echo esc_attr($eventgallery_orientation); ?>"
                             alt="<?php echo esc_attr($this->t('COM_EVENTGALLERY_WATERMARK_PREVIEW_' . strtoupper($eventgallery_orientation))); ?>">
                    </figure>
                <?php endforeach; ?>
                <p class="eg-form-hint"><?php echo esc_html($this->t('COM_EVENTGALLERY_WATERMARK_PREVIEW_CAPTION')); ?></p>
                <p class="eg-list-warning" aria-live="polite" data-eg-watermark-preview-status></p>
            </div>
            <?php
