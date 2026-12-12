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
 * The parts of the card "Formats in this set" of the set page, by `part`:
 *
 *  - `summary`: the line in the header of the card, which media/backend/js/FormatSetEditor.js fills;
 *  - `plain`: the plain fields of the fieldset "formats" (a multi-select and the fallback select),
 *    the page without JavaScript; the editor removes them;
 *  - `editor`: the holder of the editor. What the editor starts from ($this->editor,
 *    Format\FormatSetEditorData with the texts, the state and the address of "Create a new format")
 *    is the attribute data-eg-formatset-data of the holder, as JSON: the output contract has no
 *    context for a script element (concepts/output-contract.md).
 *
 * See documentation_internal/concepts/format-screens.md, "The format set page". The white space
 * around a part is the one the page printed when the part was a string of the template, so the
 * page is the same bytes (FormatScreensRenderingTest).
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\View\Imagetypeset\HtmlView $this
 * @var array $values
 */

$eventgallery_part = (string)($values['part'] ?? '');

if ($eventgallery_part === 'plain'): ?><div data-eg-formatset-plain><?php $this->showFieldset($this->form, 'formats'); ?></div><?php
elseif ($eventgallery_part === 'summary'): ?>
            <p class="eg-formatset-summary" data-eg-summary></p>
            <?php
elseif ($eventgallery_part === 'editor'): ?>
            <div class="eg-formatset-editor" data-eg-formatset-editor data-eg-formatset-data="<?php echo esc_attr(json_encode($this->editor, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE)); ?>" hidden></div>
            <?php
endif;
