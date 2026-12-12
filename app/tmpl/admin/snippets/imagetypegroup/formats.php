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
 * "Formats in this group" of the group page, below the heading of its card: the formats of the
 * group by display name ($this->formats, their names $this->formatNames) as links to their page,
 * with the price and an amber badge where a format is unpublished; "No formats yet." for an empty
 * group; "New format in this group" for a saved group, and the sentence that a group with formats
 * cannot be deleted while it has formats. A new group gets one sentence. See
 * documentation_internal/concepts/format-screens.md, "The format group page".
 *
 * The white space around the block is the one the page printed when the block was a string of
 * the template, so the page is the same bytes (FormatScreensRenderingTest).
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\View\Imagetypegroup\HtmlView $this
 */

$eventgallery_id = (int)($this->item->id ?? 0);
$eventgallery_count = count($this->formats);
?>
            <div class="eg-formatgroup-formats" data-eg-group-formats>
                <?php if ($this->isNew): ?>
                    <p class="eg-form-hint" data-eg-group-formats-new><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPEGROUP_FORMATS_NEW')); ?></p>
                <?php elseif ($eventgallery_count === 0): ?>
                    <p class="eg-list-muted" data-eg-group-formats-none><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPEGROUP_FORMATS_NONE')); ?></p>
                <?php else: ?>
                    <ul class="eg-formatgroup-formats__list">
                        <?php foreach ($this->formats as $eventgallery_format): ?>
                            <li data-eg-format="<?php echo esc_attr((int)$eventgallery_format->getId()); ?>" data-eg-format-name="<?php echo esc_attr((string)$eventgallery_format->getName()); ?>">
                                <a href="<?php echo esc_url($this->url('index.php?option=com_eventgallery&task=imagetype.edit&id=' . (int)$eventgallery_format->getId())); ?>"><?php echo esc_html($this->formatNames[(int)$eventgallery_format->getId()]); ?></a>
                                <span class="eg-list-muted-inline" data-eg-price><?php echo esc_html((string)$eventgallery_format->getPrice()); ?></span>
                                <?php if (!$eventgallery_format->isPublished()): ?>
                                    <span class="badge eg-badge-warning" data-eg-badge="unpublished"><?php echo esc_html($this->t('JUNPUBLISHED')); ?></span>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
                <?php if (!$this->isNew): ?>
                    <a class="eg-formatgroup-formats__new" href="<?php echo esc_url($this->url('index.php?option=com_eventgallery&task=imagetype.add&imagetypegroupid=' . $eventgallery_id)); ?>" data-eg-new-in-group>
                        <span class="icon-plus" aria-hidden="true"></span>
                        <?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPEGROUP_NEW_FORMAT')); ?>
                    </a>
                <?php endif; ?>
                <?php if ($eventgallery_count > 0): ?>
                    <p class="eg-form-hint" data-eg-group-delete-note><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPEGROUP_DELETE_NOTE')); ?></p>
                <?php endif; ?>
            </div>
            <?php
