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
 * "How buyers see it" of the set page, below the heading of its card: the holders of the tabs and
 * the status lines, which media/backend/js/FormatSetEditor.js fills; the amber line while the shop
 * is switched off in the options, with the link to the options for who may change them
 * ($this->optionsUrl, null for anybody else); and the footnote with the site language and the
 * currency code. See documentation_internal/concepts/format-screens.md, "The format set page".
 *
 * The white space around the block is the one the page printed when the block was a string of
 * the template, so the page is the same bytes (FormatScreensRenderingTest).
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\View\Imagetypeset\HtmlView $this
 */
?>
            <div class="eg-formatset-preview" data-eg-formatset-preview>
                <ol class="eg-formatset-preview__tabs" data-eg-preview-tabs></ol>
                <p class="eg-list-muted" data-eg-preview-not-shown hidden></p>
                <div class="eg-formatset-preview__status" data-eg-preview-status></div>
                <?php if ($this->shopOff): ?>
                    <p class="eg-form-status eg-form-status--warning" data-eg-status="shop-off">
                        <span class="icon-exclamation-triangle" aria-hidden="true"></span>
                        <span>
                            <strong><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPESETS_SHOP_OFF_TITLE')); ?></strong>
                            <?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPESETS_SHOP_OFF_TEXT')); ?>
                            <?php if ($this->optionsUrl !== null): ?>
                                <a href="<?php echo esc_url($this->optionsUrl); ?>"><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPESETS_SHOP_OFF_LINK')); ?></a>
                            <?php endif; ?>
                        </span>
                    </p>
                <?php endif; ?>
                <p class="eg-form-hint" data-eg-preview-footnote><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPESET_PREVIEW_FOOTNOTE', $this->siteLanguage, $this->currency)); ?></p>
            </div>
            <?php
