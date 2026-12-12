<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Administrator\Library\Event\EventFormData;
use Svenbluege\Component\Eventgallery\Administrator\Library\Event\EventListData;

defined('ABSPATH') || exit;

/**
 * The content of the card Selling of the event form: In the shop, with an amber line while the
 * shop is off in the options; the format set with "Edit this set", or the sentence that there is
 * no published set yet; the watermark, and for Flickr and Google Photos the line that they deliver
 * their images themselves. A link to a screen the platform does not have yet - the format sets -
 * is its words alone. The white space around the fields is the one the form printed before.
 *
 *   'before' => ['event/selling', [
 *       'form'       => $form,
 *       'source'     => $source,      // the source the form starts with
 *       'shopOff'    => false,        // the shop is off in the options
 *       'optionsUrl' => null,         // the link to the options, null for none
 *       'formatSets' => [...],        // Event\EventFormData::formatSets()
 *   ]],
 *
 * See documentation_internal/concepts/event-form.md, "Right column".
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 * @var array $values
 */

$eventgallery_form = $values['form'];
$eventgallery_formatSets = $values['formatSets'];
$eventgallery_optionsUrl = $values['optionsUrl'] ?? null;
$eventgallery_remoteSources = EventFormData::remoteSources();
// the sentence without a format set: its words around the place of the link
$eventgallery_none = EventListData::around($this->t('COM_EVENTGALLERY_EVENT_FORMATSET_NONE'));

?>
            <?php $this->showField($eventgallery_form, 'cartable'); ?>
            <?php if ($values['shopOff']): ?>
                <p class="eg-form-status eg-form-status--warning" data-eg-status="shop-off">
                    <span class="icon-exclamation-triangle" aria-hidden="true"></span>
                    <span>
                        <strong><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPESETS_SHOP_OFF_TITLE')); ?></strong>
                        <?php echo esc_html($this->t('COM_EVENTGALLERY_EVENT_SHOP_OFF_TEXT')); ?>
                        <?php if ($eventgallery_optionsUrl !== null): ?>
                            <a href="<?php echo esc_url($eventgallery_optionsUrl); ?>"><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPESETS_SHOP_OFF_LINK')); ?></a>
                        <?php endif; ?>
                    </span>
                </p>
            <?php endif; ?>
            <?php if ($eventgallery_formatSets['none']): ?>
                <p class="eg-form-status eg-form-status--warning" data-eg-status="no-formatset">
                    <span class="icon-exclamation-triangle" aria-hidden="true"></span>
                    <span><?php echo esc_html($eventgallery_none[0]); ?><?php if ($this->offers('imagetypesets')): ?><a href="<?php echo esc_url($this->url($eventgallery_formatSets['setsUrl'])); ?>"><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPESETS')); ?></a><?php else: ?><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPESETS')); ?><?php endif; ?><?php echo esc_html($eventgallery_none[1]); ?></span>
                </p>
            <?php else: ?>
                <?php $this->showField($eventgallery_form, 'imagetypesetid'); ?>
                <?php // follows the select (EventForm.js), which appends the id of the chosen set - of the default set for "Default set (X)" ?>
                <?php if ($this->offers('imagetypesets')): ?><p class="eg-event-formatset-edit">
                    <a href="<?php echo esc_url($this->url($eventgallery_formatSets['editUrl'] . ((int)$eventgallery_form->getValue('imagetypesetid') ?: $eventgallery_formatSets['defaultId']))); ?>"
                       data-eg-formatset-edit="<?php echo esc_attr($eventgallery_formatSets['editUrl']); ?>"
                       data-eg-formatset-default="<?php echo esc_attr($eventgallery_formatSets['defaultId']); ?>"><?php echo esc_html($this->t('COM_EVENTGALLERY_EVENT_FORMATSET_EDIT')); ?></a>
                </p>
<?php endif; ?>
            <?php endif; ?>
            <?php $this->showField($eventgallery_form, 'watermarkid'); ?>
            <p class="eg-form-hint eg-event-watermark-remote" data-eg-source-only="<?php echo esc_attr(implode(' ', $eventgallery_remoteSources)); ?>"<?php if (!in_array((int)$values['source'], $eventgallery_remoteSources, true)): ?> hidden<?php endif; ?>><?php echo esc_html($this->t('COM_EVENTGALLERY_EVENT_WATERMARK_REMOTE')); ?></p>
            <?php // the white space in front of this line closes the card, as the form printed it ?>
