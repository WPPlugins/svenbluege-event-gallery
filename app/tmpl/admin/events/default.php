<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Administrator\Library\Event\EventListData;
use Svenbluege\Component\Eventgallery\Site\Library\View\Attributes;

defined('ABSPATH') || exit;

/**
 * The event list: the search tools, one row per event - check box, the handle and the arrows while
 * the list is sorted by ordering, the main image, the event with its folder, format set, watermark and
 * badges, date, category and tags, images and hits, In the shop, Published, upload, ID. Columns
 * marked md or xl are hidden below 768 / 1200 px; the event cell then carries their values. The
 * view prepares every row (Event\EventListData::rows()). See
 * documentation_internal/concepts/event-screens.md.
 *
 * On the view context of the backend, on Joomla and in the WordPress plugin: every value through
 * its context; the check boxes, the state toggle, the search tools, the sorting headings, the
 * footer and the Process button printed by the platform; the arrows, the batch dialog and the
 * token as snippets (concepts/output-contract.md). The view hands over the rows, the order of the
 * list ($listAscending, $listTotal, $listStart), canChange, canReorder and isFiltered.
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 */

$eventgallery_ascending = (bool)$this->listAscending;
$eventgallery_total = (int)$this->listTotal;
$eventgallery_offset = (int)$this->listStart;
$eventgallery_firstRun = empty($this->items) && !$this->isFiltered;
?>

<form action="<?php echo esc_url($this->url('index.php?option=com_eventgallery&view=events')); ?>"
      method="post" name="adminForm" id="adminForm">

    <div id="j-main-container" class="j-main-container">

        <?php if (!$eventgallery_firstRun): ?>
            <?php $this->showSearchTools(); ?>
        <?php endif; ?>

        <?php // filled and shown by media/backend/js/MissingThumbnails.js, also the badges of the rows ?>
        <div class="alert alert-info eg-list-alert" hidden id="alertformissingthumbnails"
             data-eg-missing-thumbnails-url="<?php echo esc_url($this->toolAddress('thumbnails', 'missing')); ?>">
            <span class="icon-info-circle" aria-hidden="true"></span>
            <span>
                <?php echo esc_html($this->t('COM_EVENTGALLERY_EVENTS_MISSING_THUMBNAILS')); ?>
                <a href="<?php echo esc_url($this->url('index.php?option=com_eventgallery&view=thumbnailgenerator')); ?>"><?php echo esc_html($this->t('COM_EVENTGALLERY_EVENTS_MISSING_THUMBNAILS_LINK')); ?></a>
            </span>
        </div>

        <?php if ($eventgallery_firstRun): ?>
            <div class="alert alert-info eg-events-empty" data-eg-empty="first-run">
                <p class="mb-2"><?php echo esc_html($this->t('COM_EVENTGALLERY_EVENTS_EMPTY')); ?></p>
                <p class="mb-0 eg-list-empty__actions">
                    <a class="btn btn-success" href="<?php echo esc_url($this->url('index.php?option=com_eventgallery&task=event.add')); ?>">
                        <span class="icon-plus" aria-hidden="true"></span> <?php echo esc_html($this->t('COM_EVENTGALLERY_EVENTS_EMPTY_CREATE')); ?>
                    </a>
<?php if ($this->offers('guided tour')): ?>
                    <button class="btn btn-link button-start-guidedtour" type="button" data-gt-uid="com_eventgallery-create_event"><?php echo esc_html($this->t('COM_EVENTGALLERY_GUIDEDTOURS_NEW_EVENT_STARTBUTTON_LABEL')); ?></button>
<?php endif; ?>
                </p>
            </div>
        <?php elseif (empty($this->items)): ?>
            <div class="alert alert-info" data-eg-empty="no-results">
                <span class="icon-info-circle" aria-hidden="true"></span><span class="visually-hidden"><?php echo esc_html($this->t('INFO')); ?></span>
                <?php echo esc_html($this->t('JGLOBAL_NO_MATCHING_RESULTS')); ?>
            </div>
        <?php else: ?>

        <table class="table eg-list-table eg-events-table" id="eventsList" data-eg-reorder="<?php echo esc_attr($this->canReorder ? 1 : 0); ?>">
            <caption class="visually-hidden">
                <?php echo esc_html($this->t('COM_EVENTGALLERY_EVENTS_TABLE_CAPTION')); ?>,
                <span id="orderedBy"><?php echo esc_html($this->t('JGLOBAL_SORTED_BY')); ?> </span>,
                <span id="filteredBy"><?php echo esc_html($this->t('JGLOBAL_FILTERED_BY')); ?></span>
            </caption>
            <thead>
                <tr>
                    <td class="w-1 text-center">
                        <?php $this->showCheckAll(); ?>
                    </td>
                    <th scope="col" class="w-1 text-center d-none d-md-table-cell">
                        <?php $this->showSortHeading('JGRID_HEADING_ORDERING', 'f.ordering'); ?>
                    </th>
                    <th scope="col" class="w-1 eg-events-cover-cell"><span class="visually-hidden"><?php echo esc_html($this->t('COM_EVENTGALLERY_EVENTS_HEADING_IMAGE')); ?></span></th>
                    <th scope="col">
                        <?php $this->showSortHeading('COM_EVENTGALLERY_EVENTS_FOLDERNAME', 'f.folder'); ?>
                    </th>
                    <th scope="col" class="d-none d-md-table-cell">
                        <?php $this->showSortHeading('JDATE', 'f.date'); ?>
                    </th>
                    <th scope="col" class="d-none d-xl-table-cell"><?php echo esc_html($this->t('COM_EVENTGALLERY_EVENTS_HEADING_CATEGORY_TAGS')); ?></th>
                    <th scope="col" class="d-none d-md-table-cell"><?php echo esc_html($this->t('COM_EVENTGALLERY_EVENTS_HEADING_IMAGES')); ?></th>
                    <th scope="col" class="w-1 text-center">
                        <span class="eg-list-heading"><?php echo esc_html($this->t('COM_EVENTGALLERY_EVENTS_IN_SHOP')); ?></span><span class="icon-cart eg-list-heading-icon" aria-hidden="true"></span>
                    </th>
                    <th scope="col" class="w-1 text-center">
                        <span class="eg-list-heading"><?php echo esc_html($this->t('JPUBLISHED')); ?></span><span class="icon-publish eg-list-heading-icon" aria-hidden="true"></span>
                    </th>
                    <th scope="col" class="w-1 d-none d-md-table-cell"><span class="visually-hidden"><?php echo esc_html($this->t('COM_EVENTGALLERY_EVENTS_HEADING_ACTIONS')); ?></span></th>
                    <th scope="col" class="w-1 d-none d-xl-table-cell">
                        <?php $this->showSortHeading('JGRID_HEADING_ID', 'f.id'); ?>
                    </th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($this->items as $eventgallery_i => $eventgallery_item):
                $eventgallery_row = $this->rows[$eventgallery_i];
                $eventgallery_id = $eventgallery_row['id'];
                $eventgallery_title = $eventgallery_row['title'];
                $eventgallery_editLink = $this->url('index.php?option=com_eventgallery&task=event.edit&id=' . $eventgallery_id);
                $eventgallery_filesLink = $this->url('index.php?option=com_eventgallery&view=files&folderid=' . $eventgallery_id);
                $eventgallery_position = $eventgallery_offset + $eventgallery_i;

                $eventgallery_images = $eventgallery_row['imagesShown'] !== null
                    ? $this->t('COM_EVENTGALLERY_EVENTS_N_OF_IMAGES', $eventgallery_row['imagesShown'], $eventgallery_row['images'])
                    : $this->plural('COM_EVENTGALLERY_EVENTS_N_IMAGES', $eventgallery_row['images']);
                // the words around the link of the own format set and watermark: the link is markup of this template
                [$eventgallery_setBefore, $eventgallery_setAfter] = EventListData::around($this->t('COM_EVENTGALLERY_EVENTS_FORMATSET_LINE'));
                [$eventgallery_watermarkBefore, $eventgallery_watermarkAfter] = EventListData::around($this->t('COM_EVENTGALLERY_EVENTS_WATERMARK_LINE'));
                ?>
                <tr class="row<?php echo esc_attr($eventgallery_i % 2); ?>" data-eg-event="<?php echo esc_attr($eventgallery_id); ?>"
                    data-eg-folder="<?php echo esc_attr($eventgallery_row['folder']); ?>" data-eg-position="<?php echo esc_attr($eventgallery_position + 1); ?>"
                    data-eg-state="<?php echo esc_attr($eventgallery_row['state']); ?>" data-eg-cartable="<?php echo esc_attr($eventgallery_row['cartable'] ? 1 : 0); ?>">
                    <td class="text-center eg-events-check">
                        <?php $this->showCheckbox($eventgallery_i, $eventgallery_id, $eventgallery_title); ?>
                    </td>
                    <td class="text-center text-nowrap d-none d-md-table-cell eg-events-ordering">
                        <?php if ($this->canReorder): ?>
                            <span class="eg-list-handle" draggable="true" data-eg-events-handle
                                  title="<?php echo esc_attr($this->t('COM_EVENTGALLERY_FILES_DRAG_TITLE')); ?>"><svg viewBox="0 0 14 16" width="12" height="16" fill="currentColor" aria-hidden="true" focusable="false"><circle cx="4" cy="3" r="1.5"></circle><circle cx="10" cy="3" r="1.5"></circle><circle cx="4" cy="8" r="1.5"></circle><circle cx="10" cy="8" r="1.5"></circle><circle cx="4" cy="13" r="1.5"></circle><circle cx="10" cy="13" r="1.5"></circle></svg><span class="visually-hidden"><?php echo esc_html($this->t('COM_EVENTGALLERY_FILES_DRAG_LABEL', $eventgallery_title)); ?></span></span>
                            <?php
                            // the list shows the highest ordering first when it is sorted descending:
                            // there orderdown moves an event up, see Event\EventOrder::move()
                            $this->show('list/arrows', [
                                'i' => $eventgallery_i,
                                'name' => $eventgallery_title,
                                'up' => $eventgallery_position > 0 ? ($eventgallery_ascending ? 'events.orderup' : 'events.orderdown') : '',
                                'down' => $eventgallery_position < $eventgallery_total - 1 ? ($eventgallery_ascending ? 'events.orderdown' : 'events.orderup') : '',
                            ]);
                        endif; ?>
                    </td>
                    <td class="eg-events-cover-cell">
                        <?php if ($eventgallery_row['cover'] !== null): ?>
                            <?php // the title links to the same page; the image is a second, quiet way there ?>
                            <a href="<?php echo esc_url($eventgallery_editLink); ?>" class="eg-events-cover-link" tabindex="-1" aria-hidden="true">
                                <img class="eg-events-cover" src="<?php echo esc_url($eventgallery_row['cover']); ?>" alt="" width="64" height="48" loading="lazy">
                            </a>
                        <?php else: ?>
                            <span class="eg-events-cover eg-events-cover--none" aria-hidden="true"><span class="icon-images"></span></span>
                        <?php endif; ?>
                    </td>
                    <th scope="row" class="eg-list-name">
                        <a class="eg-list-name__link" href="<?php echo esc_url($eventgallery_editLink); ?>" data-eg-title><?php echo esc_html($eventgallery_title); ?></a>
                        <span class="eg-events-folder">
                            <code data-eg-foldername><?php echo esc_html($eventgallery_row['folder']); ?></code><?php if ($eventgallery_row['flickrTitle'] !== ''): ?>
                                <span class="eg-list-muted-inline"><?php echo esc_html($eventgallery_row['flickrTitle']); ?></span><?php endif; ?>
                        </span>

                        <?php if ($eventgallery_row['formatSet'] !== null || $eventgallery_row['watermark'] !== null): ?>
                            <span class="eg-list-muted" data-eg-own-settings>
                                <?php if ($eventgallery_row['formatSet'] !== null): ?>
                                    <span data-eg-formatset="<?php echo esc_attr($eventgallery_row['formatSet']['id']); ?>"><?php echo esc_html($eventgallery_setBefore); ?><a href="<?php echo esc_url($this->url('index.php?option=com_eventgallery&task=imagetypeset.edit&id=' . $eventgallery_row['formatSet']['id'])); ?>"><?php echo esc_html($eventgallery_row['formatSet']['name']); ?></a><?php echo esc_html($eventgallery_setAfter); ?><?php if (!$eventgallery_row['formatSet']['published']): ?>
                                        <span class="eg-events-warning-inline"><?php echo esc_html($this->t('COM_EVENTGALLERY_EVENTS_FORMATSET_UNPUBLISHED')); ?></span><?php endif; ?></span>
                                <?php endif; ?>
                                <?php if ($eventgallery_row['formatSet'] !== null && $eventgallery_row['watermark'] !== null): ?> · <?php endif; ?>
                                <?php if ($eventgallery_row['watermark'] !== null): ?>
                                    <?php echo esc_html($eventgallery_watermarkBefore); ?><a href="<?php echo esc_url($this->url('index.php?option=com_eventgallery&task=watermark.edit&id=' . $eventgallery_row['watermark']['id'])); ?>"><?php echo esc_html($eventgallery_row['watermark']['name']); ?></a><?php echo esc_html($eventgallery_watermarkAfter); ?>
                                <?php endif; ?>
                            </span>
                        <?php endif; ?>

                        <?php // below md the columns Date and Images are hidden: the event cell names them ?>
                        <span class="eg-list-muted d-md-none" data-eg-phone-line>
                            <?php if ($eventgallery_row['day'] !== ''): ?><?php echo esc_html($eventgallery_row['day']); ?> · <?php endif; ?><a href="<?php echo esc_url($eventgallery_filesLink); ?>"><?php echo esc_html($eventgallery_images); ?></a>
                        </span>
                        <?php // between md and xl the column Category and tags is hidden ?>
                        <?php if ($eventgallery_row['category'] !== '' || $eventgallery_row['tags'] !== []): ?>
                            <span class="eg-list-muted d-none d-md-block d-xl-none">
                                <?php echo esc_html(implode(' · ', array_filter(array_merge([$eventgallery_row['category']], [implode(', ', $eventgallery_row['tags'])])))); ?>
                            </span>
                        <?php endif; ?>

                        <span class="eg-list-badges">
                            <span class="badge bg-secondary" data-eg-badge="source" data-eg-source="<?php echo esc_attr($eventgallery_row['sourceId']); ?>"><?php echo esc_html($eventgallery_row['source']); ?></span>
                            <?php if ($eventgallery_row['password'] !== ''):
                                // a password is shown as it was typed, an entity in it too
                                $eventgallery_showPassword = $this->t('COM_EVENTGALLERY_EVENTS_PASSWORD_SHOW', $eventgallery_title); ?>
                                <span class="eg-events-password">
                                    <span class="badge bg-secondary" data-eg-badge="password"><?php echo esc_html($this->t('COM_EVENTGALLERY_EVENTS_PASSWORD')); ?></span>
                                    <button type="button" class="eg-list-action eg-events-password__toggle" data-eg-password-toggle
                                            aria-pressed="false" aria-controls="eg-password-<?php echo esc_attr($eventgallery_id); ?>" title="<?php echo esc_attr($eventgallery_showPassword); ?>">
                                        <span class="icon-eye" aria-hidden="true"></span><span class="visually-hidden"><?php echo esc_html($eventgallery_showPassword); ?></span>
                                    </button>
                                    <code id="eg-password-<?php echo esc_attr($eventgallery_id); ?>" class="eg-events-password__value" hidden data-eg-password><?php echo esc_html(Attributes::typed($eventgallery_row['password'])); ?></code>
                                </span>
                            <?php endif; ?>
                            <?php if ($eventgallery_row['userGroups'] !== []): ?>
                                <span class="badge bg-secondary" data-eg-badge="usergroups"><?php echo esc_html($this->t('COM_EVENTGALLERY_EVENTS_BADGE_USERGROUPS', implode(', ', $eventgallery_row['userGroups']))); ?></span>
                            <?php endif; ?>
                            <?php if ($eventgallery_row['state'] === EventListData::STATE_PENDING): ?>
                                <span class="badge eg-badge-warning" data-eg-badge="pending"><?php echo esc_html($this->t('COM_EVENTGALLERY_EVENTS_BADGE_PENDING', $eventgallery_row['start'])); ?></span>
                            <?php elseif ($eventgallery_row['state'] === EventListData::STATE_EXPIRED): ?>
                                <span class="badge eg-badge-warning" data-eg-badge="expired"><?php echo esc_html($this->t('COM_EVENTGALLERY_EVENTS_BADGE_EXPIRED')); ?></span>
                            <?php endif; ?>
                            <?php // the free version shows only the first images of the album (FreeEditionLimit) ?>
                            <?php if ($eventgallery_row['imagesShown'] !== null): ?>
                                <span class="badge eg-badge-warning" data-eg-badge="free-limit"
                                      title="<?php echo esc_attr($this->t('COM_EVENTGALLERY_EVENTS_BADGE_FREE_LIMIT_TITLE', $eventgallery_row['imagesShown'])); ?>"><?php echo esc_html($this->t('COM_EVENTGALLERY_EVENTS_BADGE_FREE_LIMIT', $eventgallery_row['imagesShown'], $eventgallery_row['images'])); ?></span>
                            <?php endif; ?>
                            <span class="badge eg-badge-warning" hidden data-eg-badge="missing-thumbnails"
                                  data-eg-missing-thumbnails-folder="<?php echo esc_attr($eventgallery_row['folder']); ?>"
                                  data-eg-missing-thumbnails-text="<?php echo esc_attr($this->t('COM_EVENTGALLERY_EVENTS_BADGE_MISSING_THUMBNAILS')); ?>"></span>
                        </span>
                    </th>
                    <td class="d-none d-md-table-cell eg-events-date"><?php echo esc_html($eventgallery_row['day']); ?></td>
                    <td class="d-none d-xl-table-cell eg-events-category">
                        <?php if ($eventgallery_row['category'] !== ''): ?>
                            <span class="d-block"><?php echo esc_html($eventgallery_row['category']); ?></span>
                        <?php endif; ?>
                        <?php if ($eventgallery_row['tags'] !== []): ?>
                            <span class="eg-list-muted"><?php echo esc_html(implode(', ', $eventgallery_row['tags'])); ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="d-none d-md-table-cell eg-events-images">
                        <a href="<?php echo esc_url($eventgallery_filesLink); ?>" data-eg-images="<?php echo esc_attr($eventgallery_row['images']); ?>"><?php echo esc_html($eventgallery_images); ?><span class="visually-hidden"> (<?php echo esc_html($eventgallery_title); ?>)</span></a>
                        <span class="eg-list-muted"><?php echo esc_html($this->plural('COM_EVENTGALLERY_EVENTS_N_HITS', $eventgallery_row['hits'])); ?></span>
                    </td>
                    <td class="text-center">
                        <?php // a user without core.edit.state sees the state on a disabled button, as in Joomla's lists
                        $eventgallery_inShop = $eventgallery_row['cartable'];
                        $eventgallery_shopTitle = $this->canChange
                            ? $this->t($eventgallery_inShop ? 'COM_EVENTGALLERY_EVENTS_SHOP_ON_TITLE' : 'COM_EVENTGALLERY_EVENTS_SHOP_OFF_TITLE', $eventgallery_title)
                            : $this->t($eventgallery_inShop ? 'COM_EVENTGALLERY_EVENTS_IN_SHOP' : 'COM_EVENTGALLERY_EVENTS_NOT_IN_SHOP'); ?>
                        <button type="button" class="<?php echo esc_attr('eg-events-toggle js-grid-item-action' . ($eventgallery_inShop ? ' eg-events-toggle--on' : '')); ?>"
                                data-item-id="cb<?php echo esc_attr($eventgallery_i); ?>" data-item-task="<?php echo esc_attr($eventgallery_inShop ? 'events.notcartable' : 'events.cartable'); ?>"
                                data-eg-shop-toggle aria-pressed="<?php echo esc_attr($eventgallery_inShop ? 'true' : 'false'); ?>"
                                title="<?php echo esc_attr($eventgallery_shopTitle); ?>"<?php if (!$this->canChange): ?> disabled<?php endif; ?>>
                            <?php // the cart of the toggle; out of the shop it is crossed out, so the state is not a colour only ?><svg class="eg-events-cart" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="9" cy="20" r="1.3"></circle><circle cx="18" cy="20" r="1.3"></circle><path d="M2 3h3l2.6 12.2a1.5 1.5 0 0 0 1.5 1.2h8.6a1.5 1.5 0 0 0 1.5-1.2L21 7H6"></path><?php if (!$eventgallery_inShop): ?><path class="eg-events-cart__slash" d="M3 2l18 20"></path><?php endif; ?></svg><?php // the line ends here, as the line of the cart always did ?>
                            <span class="visually-hidden"><?php echo esc_html($this->t('COM_EVENTGALLERY_EVENTS_SHOP_TOGGLE', $eventgallery_title)); ?></span>
                        </button>
                    </td>
                    <td class="text-center eg-events-published">
                        <?php $this->showPublished((int)$eventgallery_item->published === 1, $eventgallery_i, 'events.', (bool)$this->canChange, $eventgallery_title, EventListData::window($eventgallery_row)); ?>
                    </td>
                    <td class="d-none d-md-table-cell">
                        <?php if ($eventgallery_row['upload']):
                            $eventgallery_upload = $this->t('COM_EVENTGALLERY_EVENTS_UPLOAD_TO', $eventgallery_title); ?>
                            <a class="eg-list-action" id="upload_<?php echo esc_attr($eventgallery_id); ?>" data-eg-upload
                               href="<?php echo esc_url($this->url('index.php?option=com_eventgallery&view=upload&folderid=' . $eventgallery_id)); ?>"
                               title="<?php echo esc_attr($eventgallery_upload); ?>"><span class="icon-upload" aria-hidden="true"></span><span class="visually-hidden"><?php echo esc_html($eventgallery_upload); ?></span></a>
                        <?php endif; ?>
                    </td>
                    <td class="d-none d-xl-table-cell eg-list-id"><?php echo esc_html($eventgallery_id); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <?php if ($this->canChange && !$this->canReorder): ?>
            <p class="eg-list-footnote d-none d-md-block" data-eg-reorder-note><?php echo esc_html($this->t('COM_EVENTGALLERY_EVENTS_ORDER_NOTE')); ?></p>
        <?php endif; ?>

        <?php // only with the table, as in Joomla's lists: an empty list said "1 - 0 / 0 items" ?>
        <?php $this->showListFooter(); ?>

        <?php endif; ?>
    </div>

    <?php // the batch form, which Batch in the Actions menu shows in a dialog; the dialog opens
    // next to this template, inside the form, so that its fields are posted with the list ?>
    <template id="joomla-dialog-batch"><?php $this->show('events/batch'); ?></template>

    <input type="hidden" name="task" value="" />
    <input type="hidden" name="boxchecked" value="0" />
    <?php // the place a dragged event moves to (events.moveto) ?>
    <input type="hidden" name="position" value="" data-eg-events-position />
    <?php // the token last: 86_forged_tasks.spec.js reads it as the last hidden input with the value 1 ?>
    <?php IF ($this->offers('formtoken')) { $this->show('form/token'); } ?>
</form>
