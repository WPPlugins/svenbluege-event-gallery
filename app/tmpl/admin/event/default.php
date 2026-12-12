<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Administrator\Library\Event\EventListData;

defined('ABSPATH') || exit;

/**
 * The form of one event. Above the cards the event at a glance (a saved event only). Main column:
 * Basics, "Where the images come from" (the source, Form\FoldertypeField), "Who can see it".
 * Right column (from lg, below lg under the main column): Use on your site (a saved event only,
 * where the view hands it), Publishing with who changed the event and when, Organisation, Selling.
 * Below the cards the tabs "Image order", "Sharing & downloads" and "Search engines".
 * media/backend/js/EventForm.js follows the source and the format set. See
 * documentation_internal/concepts/event-form.md.
 *
 * On the view context of the backend, on Joomla and in the WordPress plugin: every value through
 * its context; the fields, the source and the tabs printed by the platform; the cards, the record
 * lines, the content of the Use and the Selling card and of each tab as snippets
 * (concepts/output-contract.md). A link to a screen the platform does not have yet - the image
 * list, the orders, the format sets - is its words alone. The view hands over the item, the form,
 * the glance, useOnSite, the record, the source, formatSets, shopOff, optionsUrl, compareUrl
 * (Event\EventFormData) and flickrAlbums, the values of the dialog of the Flickr albums (the snippet
 * event/flickralbums) or null.
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 */

$eventgallery_id = (int)($this->item->id ?? 0);
$eventgallery_form = $this->form;
$eventgallery_glance = $this->glance;
$eventgallery_use = $this->useOnSite;

?>

<form class="form-validate eg-event-form" data-eg-event-form action="<?php echo esc_url($this->url('index.php?option=com_eventgallery&layout=edit&id=' . $eventgallery_id)); ?>" method="POST" name="adminForm" id="adminForm">

    <?php if ($eventgallery_glance !== null): ?>
        <section class="card eg-event-glance" aria-labelledby="eg-event-glance-heading" data-eg-event-glance>
            <h2 class="visually-hidden" id="eg-event-glance-heading"><?php echo esc_html($this->t('COM_EVENTGALLERY_EVENT_GLANCE_HEADING', $eventgallery_glance['name'])); ?></h2>
            <div class="eg-event-glance__image" data-eg-glance="image">
                <?php if ($eventgallery_glance['image'] !== null): ?>
                    <img src="<?php echo esc_url($eventgallery_glance['image']); ?>" alt="<?php echo esc_attr($this->t('COM_EVENTGALLERY_EVENT_GLANCE_IMAGE_ALT', $eventgallery_glance['name'])); ?>">
                <?php else: ?>
                    <span class="eg-event-glance__noimage"><span class="icon-images" aria-hidden="true"></span> <?php echo esc_html($this->t('COM_EVENTGALLERY_EVENT_GLANCE_NO_IMAGE')); ?></span>
                <?php endif; ?>
            </div>
            <dl class="eg-event-glance__tiles">
                <div class="eg-event-glance__tile" data-eg-glance="state" data-eg-state="<?php echo esc_attr($eventgallery_glance['state']); ?>">
                    <dt><?php echo esc_html($this->t('COM_EVENTGALLERY_EVENT_GLANCE_VISIBLE')); ?></dt>
                    <dd class="eg-event-glance__value">
                        <?php if ($eventgallery_glance['state'] === EventListData::STATE_PUBLISHED): ?>
                            <span class="icon-publish" aria-hidden="true"></span> <?php echo esc_html($this->t('JPUBLISHED')); ?>
                        <?php elseif ($eventgallery_glance['state'] === EventListData::STATE_PENDING): ?>
                            <span class="icon-pending" aria-hidden="true"></span> <?php echo esc_html($this->t('COM_EVENTGALLERY_EVENTS_BADGE_PENDING', $eventgallery_glance['start'])); ?>
                        <?php elseif ($eventgallery_glance['state'] === EventListData::STATE_EXPIRED): ?>
                            <span class="icon-expired" aria-hidden="true"></span> <?php echo esc_html($this->t('COM_EVENTGALLERY_EVENT_GLANCE_EXPIRED', $eventgallery_glance['finish'])); ?>
                        <?php else: ?>
                            <span class="icon-unpublish" aria-hidden="true"></span> <?php echo esc_html($this->t('JUNPUBLISHED')); ?>
                        <?php endif; ?>
                    </dd>
                </div>
                <div class="eg-event-glance__tile" data-eg-glance="images">
                    <dt><?php echo esc_html($this->t('COM_EVENTGALLERY_EVENTS_HEADING_IMAGES')); ?></dt>
                    <dd class="eg-event-glance__value">
                        <?php if ($this->offers('files')): ?><a href="<?php echo esc_url($this->url($eventgallery_glance['imagesUrl'])); ?>" data-eg-glance-images><?php echo esc_html($this->plural('COM_EVENTGALLERY_EVENTS_N_IMAGES', $eventgallery_glance['images']['total'])); ?></a><?php else: ?><?php echo esc_html($this->plural('COM_EVENTGALLERY_EVENTS_N_IMAGES', $eventgallery_glance['images']['total'])); ?><?php endif; ?>

                    </dd>
                    <dd class="eg-event-glance__note"><?php echo esc_html($this->t('COM_EVENTGALLERY_EVENT_GLANCE_PUBLISHED', $eventgallery_glance['images']['published'])
                        . ' · ' . $this->plural('COM_EVENTGALLERY_EVENTS_N_HITS', $eventgallery_glance['hits'])); ?></dd>
                </div>
                <div class="eg-event-glance__tile" data-eg-glance="shop">
                    <dt><?php echo esc_html($this->t('COM_EVENTGALLERY_EVENT_GLANCE_SHOP')); ?></dt>
                    <dd class="eg-event-glance__value">
                        <?php echo esc_html($this->t($eventgallery_glance['inShop'] ? 'COM_EVENTGALLERY_EVENTS_IN_SHOP' : 'COM_EVENTGALLERY_EVENTS_NOT_IN_SHOP')); ?>
                    </dd>
                    <?php if ($eventgallery_glance['formatSet'] !== null): ?>
                        <dd class="eg-event-glance__note" data-eg-glance-formatset>
                            <?php echo esc_html($this->t($eventgallery_glance['formatSetIsDefault'] ? 'COM_EVENTGALLERY_EVENT_GLANCE_FORMATSET_DEFAULT' : 'COM_EVENTGALLERY_EVENTS_FORMATSET_LINE', $eventgallery_glance['formatSet'])); ?>
                        </dd>
                    <?php endif; ?>
                </div>
                <div class="eg-event-glance__tile" data-eg-glance="orders">
                    <dt><?php echo esc_html($this->t('COM_EVENTGALLERY_EVENT_GLANCE_SALES')); ?></dt>
                    <dd class="eg-event-glance__value">
                        <?php if ($eventgallery_glance['orders'] > 0 && $this->offers('orders')): ?>
                            <a href="<?php echo esc_url($this->url($eventgallery_glance['ordersUrl'])); ?>" data-eg-glance-orders><?php echo esc_html($this->plural('COM_EVENTGALLERY_EVENT_GLANCE_N_ORDERS', $eventgallery_glance['orders'])); ?></a>
                        <?php elseif ($eventgallery_glance['orders'] > 0): ?>
                            <?php echo esc_html($this->plural('COM_EVENTGALLERY_EVENT_GLANCE_N_ORDERS', $eventgallery_glance['orders'])); ?>
                        <?php else: ?>
                            <?php echo esc_html($this->t('COM_EVENTGALLERY_EVENT_GLANCE_NO_ORDERS')); ?>
                        <?php endif; ?>
                    </dd>
                </div>
            </dl>
        </section>
        <?php if ($eventgallery_glance['imagesShown'] !== null): ?>
            <p class="eg-form-status eg-form-status--info" data-eg-status="free-limit">
                <span class="icon-info-circle" aria-hidden="true"></span>
                <span>
                    <?php echo wp_kses_post($this->t('COM_EVENTGALLERY_EVENT_FREE_LIMIT', $eventgallery_glance['imagesShown'], $eventgallery_glance['images']['published'])); ?>
                    <a href="<?php echo esc_url($this->compareUrl); ?>" target="_blank" rel="noopener"><?php echo esc_html($this->t('COM_EVENTGALLERY_EXTENDED_COMPARE')); ?>
                        <span class="visually-hidden"><?php echo esc_html($this->t('JBROWSERTARGET_NEW')); ?></span></a>
                </span>
            </p>
        <?php endif; ?>
    <?php elseif ($this->isNew): ?>
        <p class="eg-form-status eg-form-status--info eg-event-new" data-eg-event-new>
            <span class="icon-info-circle" aria-hidden="true"></span>
            <span><?php echo esc_html($this->t('COM_EVENTGALLERY_EVENT_NEW_HINT')); ?></span>
        </p>
    <?php endif; ?>

    <div class="eg-form-layout">
        <div class="eg-form-layout__main">

            <?php $this->show('form/card', [
                'id' => 'eg-event-basics',
                'form' => $eventgallery_form,
                'fields' => ['id', 'name', 'description', 'text'],
                'title' => $this->t('COM_EVENTGALLERY_EVENT_CARD_BASICS'),
            ]); ?>

            <?php // the field renders the segments with their legend "Source", so no label of its own ?>
            <?php $this->show('form/card', [
                'id' => 'eg-event-source',
                'title' => $this->t('COM_EVENTGALLERY_EVENT_CARD_SOURCE'),
                'before' => ['event/source', ['form' => $eventgallery_form]],
            ]); ?>

            <?php $this->show('form/card', [
                'id' => 'eg-event-access',
                'form' => $eventgallery_form,
                'fields' => ['password', 'passwordhint', 'usergroups'],
                'title' => $this->t('COM_EVENTGALLERY_EVENT_CARD_ACCESS'),
            ]); ?>
        </div>

        <div class="eg-form-layout__side">
            <?php // a saved event only: what reaches the site needs the folder (the view, useOnSite) ?>
            <?php if ($eventgallery_use !== null): ?>
                <?php // the ways the event reaches a page: snippet event/use ?>
                <?php $this->show('form/card', [
                    'id' => 'eg-event-use',
                    'title' => $this->t('COM_EVENTGALLERY_EVENT_CARD_USE'),
                    'intro' => 'COM_EVENTGALLERY_EVENT_CARD_USE_INTRO',
                    'before' => ['event/use', ['use' => $eventgallery_use]],
                ]); ?>
            <?php endif; ?>

            <?php $this->show('form/card', [
                'id' => 'eg-event-publishing',
                'form' => $eventgallery_form,
                'fieldset' => 'publishing',
                'after' => ['form/record', ($this->record ?? []) + ['hook' => 'data-eg-event-record']],
            ]); ?>

            <?php $this->show('form/card', [
                'id' => 'eg-event-organisation',
                'form' => $eventgallery_form,
                'fieldset' => 'organisation',
            ]); ?>

            <?php // In the shop, the format set and the watermark: snippet event/selling ?>
            <?php $this->show('form/card', [
                'id' => 'eg-event-selling',
                'title' => $this->t('COM_EVENTGALLERY_EVENT_CARD_SELLING'),
                'before' => ['event/selling', [
                    'form' => $eventgallery_form,
                    'source' => (int)$this->source,
                    'shopOff' => (bool)$this->shopOff,
                    'optionsUrl' => $this->optionsUrl,
                    'formatSets' => $this->formatSets,
                ]],
            ]); ?>
        </div>
    </div>

    <?php // the settings which are changed less often: tabs below the cards, labels above the fields ?>
    <div class="eg-form-tabs form-vertical">
        <?php $this->showTabs('eventTabs', [
            'sorting' => ['label' => 'COM_EVENTGALLERY_EVENT_OPTIONS_SORTINGS_LABEL', 'snippet' => 'event/tab_sorting', 'values' => ['form' => $eventgallery_form, 'source' => (int)$this->source]],
            'sharing' => ['label' => 'COM_EVENTGALLERY_EVENT_OPTIONS', 'snippet' => 'event/tab_sharing', 'values' => ['form' => $eventgallery_form]],
            'metadata' => ['label' => 'COM_EVENTGALLERY_EVENT_METADATA', 'snippet' => 'event/tab_metadata', 'values' => ['form' => $eventgallery_form]],
        ], 'sorting'); ?>
    </div>

    <?php // the dialog of the Flickr albums, where the source offers Flickr with an account to choose
    if ($this->flickrAlbums !== null) { $this->show('event/flickralbums', $this->flickrAlbums); }
    IF ($this->offers('formtoken')) { $this->show('form/token'); } ?>
    <input type="hidden" name="option" value="com_eventgallery" />
    <input type="hidden" name="id" value="<?php echo esc_attr($eventgallery_id); ?>" />
    <input type="hidden" name="task" value="" />
</form>
