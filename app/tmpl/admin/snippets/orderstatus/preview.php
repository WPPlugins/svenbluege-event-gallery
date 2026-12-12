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
 * "In the order screens" of the form of an order status, below the heading of its card: the dot
 * in the colour of the status and the display name, which media/backend/js/OrderStatusForm.js keeps
 * up with the fields; the default, or the button "Make this the default" which posts the small form
 * after the page form (orderstatus/makedefault); the ID. See
 * documentation_internal/concepts/order-screens.md, "The form of an order status".
 *
 *   'after' => ['orderstatus/preview', ['form' => 'eg-orderstatus-make-default', 'id' => $id]],
 *
 * The white space around the block is the one the page printed when the block was a string of
 * the template, so the page is the same bytes (OrderStatusScreensRenderingTest).
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\View\Orderstatus\HtmlView $this
 * @var array $values
 */
?>
            <p class="eg-orderstatus-preview" data-eg-orderstatus-preview
               data-eg-name-field="jform_displayname" data-eg-color-field="jform_highlightcolor"
               data-eg-fallback-color="<?php echo esc_attr($this->color); ?>">
                <span class="eg-status-dot"<?php if ($this->color !== ''): ?> style="--eg-order-status-color: <?php echo esc_attr($this->color); ?>"<?php endif; ?> aria-hidden="true" data-eg-orderstatus-preview-dot></span>
                <strong data-eg-orderstatus-preview-name><?php echo esc_html($this->statusName !== '' ? $this->statusName : $this->t('COM_EVENTGALLERY_ORDERSTATUS_PREVIEW_UNNAMED')); ?></strong>
            </p>
            <p class="eg-form-hint"><?php echo esc_html($this->t('COM_EVENTGALLERY_ORDERSTATUS_PREVIEW_HINT')); ?></p>

            <div class="eg-orderstatus-page__default">
                <?php if ($this->isDefault): ?>
                    <p class="eg-orderstatus-page__default-line mb-0" data-eg-is-default>
                        <span class="icon-star eg-list-default" aria-hidden="true"></span>
                        <span><?php echo esc_html($this->t('COM_EVENTGALLERY_ORDERSTATUSES_IS_DEFAULT')); ?></span>
                    </p>
                <?php elseif ($this->canBecomeDefault): ?>
                    <?php // posts orderstatuses.default with the token of its own form below the page form ?>
                    <button type="submit" form="<?php echo esc_attr((string)($values['form'] ?? '')); ?>" class="btn btn-outline-secondary"
                            data-eg-make-default data-eg-unsaved="<?php echo esc_attr($this->t('COM_EVENTGALLERY_ORDERSTATUS_MAKE_DEFAULT_UNSAVED')); ?>">
                        <span class="icon-star" aria-hidden="true"></span>
                        <?php echo esc_html($this->t('COM_EVENTGALLERY_ORDERSTATUS_MAKE_DEFAULT')); ?>
                    </button>
                <?php endif; ?>
            </div>

            <?php $this->show('form/record', ['id' => (int)($values['id'] ?? 0)]); ?>
            <?php
