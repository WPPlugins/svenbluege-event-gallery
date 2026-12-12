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
 * "How buyers see it" of the group page, below the heading of its card: the tabs of the format
 * dialog of the first published set which shows the group ($this->dialog) with this group's tab
 * marked, the description of the tab as buyers read it, and the heading in the cart
 * ($this->groupName). An amber line where no set shows the tab; one sentence on a new group. See
 * documentation_internal/concepts/format-screens.md, "The format group page".
 *
 * The white space around the block is the one the page printed when the block was a string of
 * the template, so the page is the same bytes (FormatScreensRenderingTest).
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\View\Imagetypegroup\HtmlView $this
 */
?>
            <div class="eg-formatgroup-preview" data-eg-group-preview>
                <?php if ($this->isNew): ?>
                    <p class="eg-form-hint" data-eg-group-preview-new><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPEGROUP_PREVIEW_NEW')); ?></p>
                <?php elseif ($this->dialog === null): ?>
                    <p class="eg-form-status eg-form-status--warning" data-eg-status="no-tab">
                        <span class="icon-exclamation-triangle" aria-hidden="true"></span>
                        <span><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPEGROUP_PREVIEW_NO_TAB')); ?></span>
                    </p>
                <?php else: ?>
                    <p class="eg-format-preview__caption" data-eg-group-dialog><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPEGROUP_PREVIEW_DIALOG', (string)$this->dialog['set']->getName())); ?></p>
                    <ol class="eg-formatgroup-preview__tabs" aria-label="<?php echo esc_attr($this->t('COM_EVENTGALLERY_IMAGETYPEGROUP_PREVIEW_TABS')); ?>">
                        <?php foreach ($this->dialog['tabs'] as $eventgallery_tab): ?>
                            <?php if ($eventgallery_tab['current']): ?>
                                <li class="eg-formatgroup-preview__tab eg-formatgroup-preview__tab--current" aria-current="true" data-eg-group-tab="<?php echo esc_attr((int)$eventgallery_tab['id']); ?>"><strong><?php echo esc_html($eventgallery_tab['name']); ?></strong><span class="visually-hidden"> <?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPEGROUP_PREVIEW_THIS_GROUP')); ?></span></li>
                            <?php else: ?>
                                <li class="eg-formatgroup-preview__tab" data-eg-group-tab="<?php echo esc_attr((int)$eventgallery_tab['id']); ?>"><?php echo esc_html($eventgallery_tab['name']); ?></li>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </ol>
                    <?php $eventgallery_description = trim($this->withoutTags($this->group->getDescription())); ?>
                    <?php if ($eventgallery_description !== ''): ?>
                        <p class="eg-format-preview__line" data-eg-group-description><?php echo esc_html($eventgallery_description); ?></p>
                    <?php else: ?>
                        <p class="eg-list-muted" data-eg-group-description><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPEGROUP_PREVIEW_NO_DESCRIPTION')); ?></p>
                    <?php endif; ?>
                    <p class="eg-format-preview__line" data-eg-group-cart><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPEGROUP_PREVIEW_CART', $this->groupName)); ?></p>
                <?php endif; ?>
            </div>
            <?php
