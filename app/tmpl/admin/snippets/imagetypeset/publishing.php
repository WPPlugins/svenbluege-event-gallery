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
 * The card Publishing of the set page below Published: for the default set a dark star and the
 * sentence that it is the default; for another saved set the button "Make this the default set",
 * for a user who may change the state (core.edit.state) - it posts the small form after the page
 * form (`form`, its id), and the script asks first while the page has unsaved changes; then the
 * field Note. See documentation_internal/concepts/format-screens.md, "The format set page".
 *
 *   $this->show('imagetypeset/publishing', ['form' => 'eg-formatset-make-default']);
 *
 * The white space around the block is the one the page printed when the block was a string of
 * the template, so the page is the same bytes (FormatScreensRenderingTest).
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\View\Imagetypeset\HtmlView $this
 * @var array $values
 */
?>
            <div class="eg-formatset-default">
                <?php if ($this->isDefault): ?>
                    <p class="eg-formatset-default__line" data-eg-is-default>
                        <span class="icon-star eg-list-default" aria-hidden="true"></span>
                        <span><strong><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPESET_IS_DEFAULT_TITLE')); ?></strong>
                            <?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPESET_IS_DEFAULT_TEXT')); ?></span>
                    </p>
                <?php elseif (!$this->isNew && $this->canChange): ?>
                    <?php // posts imagetypesets.default with the token of its own form below the page form ?>
                    <button type="submit" form="<?php echo esc_attr((string)($values['form'] ?? '')); ?>" class="btn btn-outline-secondary eg-formatset-default__button"
                            data-eg-make-default data-eg-unsaved="<?php echo esc_attr($this->t('COM_EVENTGALLERY_IMAGETYPESET_MAKE_DEFAULT_UNSAVED')); ?>">
                        <span class="icon-star" aria-hidden="true"></span>
                        <?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPESET_MAKE_DEFAULT')); ?>
                    </button>
                <?php endif; ?>
            </div>
            <?php $this->showField($this->form, 'note');
