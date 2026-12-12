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
 * "Used by" of the set page, below the heading of its card ($this->usedBy,
 * FormatListData::usageOfSet()): the events which name the set as their own, the first five as
 * links to their form and the others behind "and n more"; for the default set the line about every
 * event without a set of its own; per event the images which name the set as their own, with a link
 * to its image list; "No event uses this set yet." See
 * documentation_internal/concepts/format-screens.md, "The format set page".
 *
 * The white space around the block is the one the page printed when the block was a string of
 * the template, so the page is the same bytes (FormatScreensRenderingTest).
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\View\Imagetypeset\HtmlView $this
 */

$eventgallery_eventsShown = 5;
$eventgallery_events = $this->usedBy['events'];
?>
            <div class="eg-formatset-usedby" data-eg-used-by>
                <?php if (count($eventgallery_events) === 0 && count($this->usedBy['images']) === 0 && !$this->isDefault): ?>
                    <p class="eg-list-muted mb-0" data-eg-used-by-none><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPESET_USED_BY_NONE')); ?></p>
                <?php endif; ?>
                <?php if (count($eventgallery_events) > 0): ?>
                    <ul class="eg-formatset-usedby__events" aria-label="<?php echo esc_attr($this->t('COM_EVENTGALLERY_IMAGETYPESET_USED_BY_EVENTS_LABEL')); ?>">
                        <?php foreach (array_slice($eventgallery_events, 0, $eventgallery_eventsShown) as $eventgallery_event): ?>
                            <li data-eg-used-by-event="<?php echo esc_attr((int)$eventgallery_event['id']); ?>"><a href="<?php echo esc_url($this->url('index.php?option=com_eventgallery&task=event.edit&id=' . (int)$eventgallery_event['id'])); ?>"><?php echo esc_html($eventgallery_event['name']); ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                    <?php if (count($eventgallery_events) > $eventgallery_eventsShown): ?>
                        <details class="eg-formatset-usedby__more" data-eg-used-by-more>
                            <summary><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPESET_USED_BY_MORE', count($eventgallery_events) - $eventgallery_eventsShown)); ?></summary>
                            <ul class="eg-formatset-usedby__events">
                                <?php foreach (array_slice($eventgallery_events, $eventgallery_eventsShown) as $eventgallery_event): ?>
                                    <li data-eg-used-by-event="<?php echo esc_attr((int)$eventgallery_event['id']); ?>"><a href="<?php echo esc_url($this->url('index.php?option=com_eventgallery&task=event.edit&id=' . (int)$eventgallery_event['id'])); ?>"><?php echo esc_html($eventgallery_event['name']); ?></a></li>
                                <?php endforeach; ?>
                            </ul>
                        </details>
                    <?php endif; ?>
                <?php endif; ?>
                <?php if ($this->isDefault): ?>
                    <?php // "and every event ..." continues the list of the events; without one the line stands alone ?>
                    <p class="eg-list-muted mb-0" data-eg-used-by-default><?php echo esc_html($this->t(count($eventgallery_events) > 0 ? 'COM_EVENTGALLERY_IMAGETYPESET_USED_BY_DEFAULT' : 'COM_EVENTGALLERY_IMAGETYPESET_USED_BY_DEFAULT_ONLY')); ?></p>
                <?php endif; ?>
                <?php foreach ($this->usedBy['images'] as $eventgallery_images): ?>
                    <p class="mb-0">
                        <a href="<?php echo esc_url($this->url('index.php?option=com_eventgallery&view=files&folderid=' . (int)$eventgallery_images['eventId'])); ?>"><?php echo esc_html($this->plural('COM_EVENTGALLERY_IMAGETYPESET_USED_BY_IMAGES', (int)$eventgallery_images['count'], $eventgallery_images['name'])); ?></a>
                    </p>
                <?php endforeach; ?>
            </div>
            <?php
