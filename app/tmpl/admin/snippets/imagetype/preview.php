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
 * "How buyers see it" of the format page, below the heading of its card: the two captions and
 * the two lines which media/backend/js/FormatPage.js keeps in step with the fields, and the
 * footnote with the language and the currency code. What the script starts from - the texts, the
 * language and the money of the shop ($this->preview, Format\FormatPageData::preview()) - is the
 * attribute data-eg-format-preview-data of the holder, as JSON: the output contract has no
 * context for a script element (concepts/output-contract.md). See
 * documentation_internal/concepts/format-screens.md, "The format page".
 *
 * The white space around the block is the one the page printed when the block was a string of
 * the template, so the page is the same bytes (FormatScreensRenderingTest).
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\View\Imagetype\HtmlView $this
 */
?>
            <div class="eg-format-preview" data-eg-format-preview data-eg-format-preview-data="<?php echo esc_attr(json_encode($this->preview, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)); ?>">
                <p class="eg-format-preview__caption" data-eg-preview-dialog-caption></p>
                <p class="eg-format-preview__line" data-eg-preview-dialog></p>
                <p class="eg-format-preview__caption" data-eg-preview-cart-caption></p>
                <p class="eg-format-preview__line" data-eg-preview-cart></p>
                <p class="eg-form-hint" data-eg-preview-footnote><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPE_PREVIEW_FOOTNOTE', $this->preview['language'], $this->preview['money']['code'])); ?></p>
            </div>
            <?php
