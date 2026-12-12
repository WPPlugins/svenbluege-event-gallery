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
 * "Used in sets" of the format page, below the heading of its card: the sets of the format in the
 * order of the set list ($this->sets) with a star where the format is the fallback, an amber line
 * for a format in no set, and one sentence on a new format. A set is a link to its page, and the
 * line of no set links the set list, where the platform has the screens of the sets
 * (offers('imagetypesets')); else the set names alone and the line of no set without the link. See
 * documentation_internal/concepts/format-screens.md, "The format page".
 *
 * The white space around the block is the one the page printed when the block was a string of
 * the template, so the page is the same bytes (FormatScreensRenderingTest).
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\View\Imagetype\HtmlView $this
 */
?>
            <div class="eg-format-sets" data-eg-used-in-sets>
                <?php if ($this->isNew): ?>
                    <p class="eg-form-hint" data-eg-used-in-sets-new><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPE_USED_IN_SETS_NEW')); ?></p>
                <?php elseif (count($this->sets) === 0): ?>
                    <p class="eg-form-status eg-form-status--warning" data-eg-no-set>
                        <span class="icon-exclamation-triangle" aria-hidden="true"></span>
                        <span>
                            <?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPE_USED_IN_SETS_NONE')); ?>
                            <?php if ($this->offers('imagetypesets')): ?><a href="<?php echo esc_url($this->url('index.php?option=com_eventgallery&view=imagetypesets')); ?>"><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPESETS')); ?></a><?php endif; ?>

                        </span>
                    </p>
                <?php else: ?>
                    <ul class="eg-format-sets__list">
                        <?php foreach ($this->sets as $eventgallery_set): ?>
                            <li data-eg-set="<?php echo esc_attr((int)$eventgallery_set['id']); ?>" data-eg-fallback="<?php echo esc_attr($eventgallery_set['fallback'] ? '1' : '0'); ?>">
                                <?php if ($this->offers('imagetypesets')): ?><a href="<?php echo esc_url($this->url('index.php?option=com_eventgallery&task=imagetypeset.edit&id=' . (int)$eventgallery_set['id'])); ?>"><?php echo esc_html($eventgallery_set['name']); ?></a><?php else: ?><?php echo esc_html($eventgallery_set['name']); ?><?php endif; ?>

                                <?php if ($eventgallery_set['fallback']): ?>
                                    <span class="eg-format-sets__fallback" data-eg-fallback-star>
                                        <span class="icon-star eg-formats-fallback-star" aria-hidden="true"></span>
                                        <?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPE_USED_IN_SETS_FALLBACK')); ?>
                                    </span>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
            <?php
