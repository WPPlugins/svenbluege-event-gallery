<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('ABSPATH') || exit;

/**
 * The image list of an event: the header card (the event, its images, their order, the format set),
 * the search tools and one row per image - check box, the handle and the arrows while the event
 * is in manual order and nothing is searched or filtered, the thumbnail (the larger view), the texts
 * with the badges, the hits, and Published, the main-image star and the pencil of the inline editor.
 * Below md the hits and the ordering are hidden and the three buttons stand one below the other.
 * The view prepares every row (File\FileListData::row()); media/backend/js/FileList.js runs the
 * inline editor, the handle, the dialog "Number the images" and the placeholder of a missing
 * thumbnail. See documentation_internal/concepts/image-screens.md.
 *
 * On the view context of the backend, on Joomla and in the WordPress plugin: every value through
 * its context; the check boxes, the state toggle, the search tools and the footer printed by the
 * platform; the texts cell, the arrows, the placeholder of a missing thumbnail and the token as
 * snippets (concepts/output-contract.md). A link to a screen the platform does not have yet - the
 * format sets - is its words alone. The view hands over the summary (File\FileScreenData::summary()),
 * the rows, the place of the page in the list ($listTotal, $listStart), the flags (canEdit,
 * canEditInline, canChange, canReorder, isManualOrder, isFiltered, needsNumbering, withSelection)
 * and the hints of the free version ($freeHints).
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 */

$eventgallery_summary = $this->summary;
$eventgallery_counts = $eventgallery_summary['counts'];
$eventgallery_folderId = (int)$eventgallery_summary['id'];
$eventgallery_eventName = (string)$eventgallery_summary['name'];
$eventgallery_total = (int)$this->listTotal;
$eventgallery_offset = (int)$this->listStart;
$eventgallery_firstRun = $eventgallery_counts['total'] === 0 && !$this->isFiltered;
// what the toolbar's Actions offer for the ticked images (File\FileToolbars::list())
$eventgallery_withSelection = (bool)$this->withSelection;
// "Number the images" and "Clear ordering" change the order, a state of the images: core.edit.state
$eventgallery_canNumber = $eventgallery_summary['sortable'] && $eventgallery_counts['total'] > 0 && $this->canChange;
$eventgallery_uploadLink = $this->url('index.php?option=com_eventgallery&view=upload&folderid=' . $eventgallery_folderId);
$eventgallery_eventLink = $this->url('index.php?option=com_eventgallery&task=event.edit&id=' . $eventgallery_folderId);
$eventgallery_syncLink = $this->url('index.php?option=com_eventgallery&view=sync');
$eventgallery_orderWords = $this->t($eventgallery_summary['orderKey']);
?>

<form action="<?php echo esc_url($this->url('index.php?option=com_eventgallery&view=files&folderid=' . $eventgallery_folderId)); ?>"
      method="post" name="adminForm" id="adminForm" data-eg-files
      data-eg-files-loading="<?php echo esc_attr($this->t('COM_EVENTGALLERY_FILES_QUICKEDIT_LOADING')); ?>"
      data-eg-files-error-load="<?php echo esc_attr($this->t('COM_EVENTGALLERY_FILES_QUICKEDIT_ERROR_LOAD')); ?>"
      data-eg-files-error-save="<?php echo esc_attr($this->t('COM_EVENTGALLERY_FILES_QUICKEDIT_ERROR_SAVE')); ?>">

    <div id="j-main-container" class="j-main-container">

        <?php if (!$eventgallery_firstRun): ?>
        <section class="card eg-event-glance eg-files-summary" aria-labelledby="eg-files-summary-heading" data-eg-files-summary>
            <h2 class="visually-hidden" id="eg-files-summary-heading"><?php echo esc_html($this->t('COM_EVENTGALLERY_FILES_SUMMARY_HEADING', $eventgallery_eventName)); ?></h2>
            <div class="eg-event-glance__image" data-eg-summary="image">
                <?php if ($eventgallery_summary['image'] !== null): ?>
                    <img src="<?php echo esc_url($eventgallery_summary['image']); ?>" alt="<?php echo esc_attr($this->t('COM_EVENTGALLERY_EVENT_GLANCE_IMAGE_ALT', $eventgallery_eventName)); ?>">
                <?php else: ?>
                    <span class="eg-event-glance__noimage"><span class="icon-images" aria-hidden="true"></span> <?php echo esc_html($this->t('COM_EVENTGALLERY_EVENT_GLANCE_NO_IMAGE')); ?></span>
                <?php endif; ?>
            </div>
            <dl class="eg-event-glance__tiles">
                <div class="eg-event-glance__tile" data-eg-summary="event">
                    <dt><?php echo esc_html($this->t('COM_EVENTGALLERY_FILES_SUMMARY_EVENT')); ?></dt>
                    <dd class="eg-event-glance__value"><a href="<?php echo esc_url($eventgallery_eventLink); ?>" data-eg-summary-event><?php echo esc_html($eventgallery_eventName); ?></a></dd>
                    <dd class="eg-event-glance__note"><code data-eg-summary-folder><?php echo esc_html($eventgallery_summary['folder']); ?></code></dd>
                    <dd><span class="badge bg-secondary" data-eg-badge="source" data-eg-source="<?php echo esc_attr((int)$eventgallery_summary['sourceId']); ?>"><?php echo esc_html($eventgallery_summary['source']); ?></span></dd>
                </div>
                <div class="eg-event-glance__tile" data-eg-summary="images">
                    <dt><?php echo esc_html($this->t('COM_EVENTGALLERY_EVENTS_HEADING_IMAGES')); ?></dt>
                    <dd class="eg-event-glance__value" data-eg-summary-total="<?php echo esc_attr($eventgallery_counts['total']); ?>"><?php echo esc_html($this->plural('COM_EVENTGALLERY_EVENTS_N_IMAGES', $eventgallery_counts['total'])); ?></dd>
                    <dd class="eg-event-glance__note"><?php
                        $eventgallery_numbers = [$this->t('COM_EVENTGALLERY_EVENT_GLANCE_PUBLISHED', $eventgallery_counts['published'])];
                        if ($eventgallery_summary['hitsCount']) {
                            $eventgallery_numbers[] = $this->plural('COM_EVENTGALLERY_EVENTS_N_HITS', $eventgallery_counts['hits']);
                        }
                        echo esc_html(implode(' · ', $eventgallery_numbers)); ?></dd>
                    <?php if ($eventgallery_counts['hidden'] > 0): ?>
                        <dd class="eg-event-glance__note"><?php echo esc_html($this->plural('COM_EVENTGALLERY_FILES_SUMMARY_N_HIDDEN', $eventgallery_counts['hidden'])); ?></dd>
                    <?php endif; ?>
                    <?php if ($eventgallery_summary['hitsCount'] && $this->canEdit): ?>
                        <dd class="eg-files-textbuttons">
                            <button type="button" class="eg-files-textbutton" data-eg-files-task="files.resethits"
                                    data-eg-files-confirm="<?php echo esc_attr($this->t('COM_EVENTGALLERY_BUTTON_RESET_FILES_HITS_MESSAGE')); ?>"><?php echo esc_html($this->t('COM_EVENTGALLERY_BUTTON_RESET_FILES_HITS')); ?></button>
                        </dd>
                    <?php endif; ?>
                </div>
                <div class="eg-event-glance__tile" data-eg-summary="order">
                    <dt><?php echo esc_html($this->t('COM_EVENTGALLERY_FILES_SUMMARY_ORDER')); ?></dt>
                    <dd class="eg-event-glance__value" data-eg-summary-order><?php echo esc_html($eventgallery_orderWords); ?></dd>
                    <dd class="eg-event-glance__note">
                        <?php if (!$eventgallery_summary['sortable']): ?>
                            <?php echo esc_html($this->t('COM_EVENTGALLERY_FILES_ORDER_NOTE_FIXED')); ?>
                        <?php elseif (!$this->canChange): ?>
                            <?php // the notes below say how to move the images, which this user may not ?>
                        <?php elseif ($this->isManualOrder): ?>
                            <?php echo esc_html($this->t($this->needsNumbering ? 'COM_EVENTGALLERY_FILES_ORDER_NOTE_NOT_NUMBERED' : 'COM_EVENTGALLERY_FILES_ORDER_NOTE_MANUAL')); ?>
                        <?php else: ?>
                            <?php echo esc_html($this->t('COM_EVENTGALLERY_FILES_ORDER_NOTE_COLUMN')); ?>
                        <?php endif; ?>
                        <?php if ($eventgallery_summary['shuffled']): ?>
                            <?php echo esc_html($this->t('COM_EVENTGALLERY_FILES_ORDER_NOTE_SHUFFLED')); ?>
                        <?php endif; ?>
                        <a href="<?php echo esc_url($eventgallery_eventLink); ?>"><?php echo esc_html($this->t('COM_EVENTGALLERY_FILES_ORDER_CHANGE')); ?></a>
                    </dd>
                    <?php if ($eventgallery_canNumber): ?>
                        <dd class="eg-files-textbuttons">
                            <button type="button" class="eg-files-textbutton" aria-haspopup="dialog" aria-controls="eg-files-number"
                                    data-eg-files-dialog-open="eg-files-number"><?php echo esc_html($this->t('COM_EVENTGALLERY_FILES_NUMBER_OPEN')); ?></button>
                            <button type="button" class="eg-files-textbutton" data-eg-files-task="files.clearOrdering"
                                    data-eg-files-confirm="<?php echo esc_attr($this->t('COM_EVENTGALLERY_EVENT_CLEAR_ORDERING_ALERT')); ?>"><?php echo esc_html($this->t('COM_EVENTGALLERY_EVENT_CLEAR_ORDERING')); ?></button>
                        </dd>
                    <?php endif; ?>
                </div>
                <div class="eg-event-glance__tile" data-eg-summary="formatset">
                    <dt><?php echo esc_html($this->t('COM_EVENTGALLERY_FILE_IMAGETYPESET')); ?></dt>
                    <dd class="eg-event-glance__value">
                        <?php if ($eventgallery_summary['formatSet'] !== null): ?>
                            <?php if ($this->offers('imagetypesets')): ?><a href="<?php echo esc_url($this->url('index.php?option=com_eventgallery&task=imagetypeset.edit&id=' . $eventgallery_summary['formatSet']['id'])); ?>" data-eg-summary-formatset="<?php echo esc_attr($eventgallery_summary['formatSet']['id']); ?>"><?php echo esc_html($eventgallery_summary['formatSet']['name']); ?></a><?php else: ?><?php echo esc_html($eventgallery_summary['formatSet']['name']); ?><?php endif; ?>

                        <?php else: ?>
                            <?php echo esc_html($this->t('COM_EVENTGALLERY_FILES_SUMMARY_NO_FORMATSET')); ?>
                        <?php endif; ?>
                    </dd>
                    <dd class="eg-event-glance__note"><?php echo esc_html($eventgallery_counts['ownSet'] > 0
                        ? $this->plural('COM_EVENTGALLERY_FILES_SUMMARY_N_OWN_SET', $eventgallery_counts['ownSet'])
                        : $this->t('COM_EVENTGALLERY_FILES_SUMMARY_NO_OWN_SET')); ?></dd>
                </div>
            </dl>
        </section>
        <?php endif; ?>

        <?php if (!$this->canEdit): ?>
            <p class="eg-form-status eg-form-status--info">
                <span class="icon-info-circle" aria-hidden="true"></span>
                <span><?php echo esc_html($this->t('COM_EVENTGALLERY_FILES_NO_EDITING_SUPPORT')); ?></span>
            </p>
        <?php endif; ?>
        <?php if (!empty($this->freeHints['googlephotos'])): ?>
            <p class="eg-form-hint"><?php echo esc_html($this->t('COM_EVENTGALLERY_GOOGLEPHOTOS_LIMITATIONS_HINT')); ?></p>
        <?php endif; ?>
        <?php if (!empty($this->freeHints['flickr'])): ?>
            <p class="eg-form-hint"><?php echo esc_html($this->t('COM_EVENTGALLERY_FLICKR_LIMITATIONS_HINT')); ?></p>
        <?php endif; ?>

        <?php if ($eventgallery_firstRun): ?>
            <div class="alert alert-info eg-files-empty" data-eg-empty="first-run">
                <?php // Flickr and Google Photos bring their images by themselves; the sync imports nothing for them ?>
                <p class="mb-2"><?php echo esc_html($this->t($eventgallery_summary['upload'] ? 'COM_EVENTGALLERY_FILES_EMPTY' : 'COM_EVENTGALLERY_FILES_EMPTY_ALBUM')); ?></p>
                <p class="mb-0 eg-list-empty__actions">
                    <?php if ($eventgallery_summary['upload']): ?>
                        <a class="btn btn-primary" href="<?php echo esc_url($eventgallery_uploadLink); ?>"><span class="icon-upload" aria-hidden="true"></span> <?php echo esc_html($this->t('COM_EVENTGALLERY_EVENT_TOOLBAR_UPLOAD')); ?></a>
                        <a class="btn btn-link" href="<?php echo esc_url($eventgallery_syncLink); ?>"><span class="icon-refresh" aria-hidden="true"></span> <?php echo esc_html($this->t('COM_EVENTGALLERY_SUBMENU_SYNC_DATABASE')); ?></a>
                    <?php else: ?>
                        <a class="btn btn-primary" href="<?php echo esc_url($eventgallery_eventLink); ?>"><span class="icon-edit" aria-hidden="true"></span> <?php echo esc_html($this->t('COM_EVENTGALLERY_EVENT_TOOLBAR_EDIT')); ?></a>
                    <?php endif; ?>
                </p>
            </div>
        <?php else: ?>

            <?php $this->showSearchTools(); ?>

            <?php if (empty($this->items)): ?>
                <div class="alert alert-info" data-eg-empty="no-results">
                    <span class="icon-info-circle" aria-hidden="true"></span><span class="visually-hidden"><?php echo esc_html($this->t('INFO')); ?></span>
                    <?php echo esc_html($this->t('JGLOBAL_NO_MATCHING_RESULTS')); ?>
                </div>
            <?php else: ?>

            <table class="table eg-list-table eg-files-table" id="filesList" data-eg-reorder="<?php echo esc_attr($this->canReorder ? 1 : 0); ?>">
                <caption class="visually-hidden">
                    <?php echo esc_html($this->t('COM_EVENTGALLERY_FILES_TABLE_CAPTION', $eventgallery_eventName, $eventgallery_orderWords)); ?>,
                    <span id="filteredBy"><?php echo esc_html($this->t('JGLOBAL_FILTERED_BY')); ?></span>
                </caption>
                <thead>
                    <tr>
                        <?php if ($eventgallery_withSelection): ?>
                            <td class="w-1 text-center eg-files-check">
                                <?php $this->showCheckAll(); ?>
                            </td>
                        <?php endif; ?>
                        <?php if ($this->canReorder): ?>
                            <th scope="col" class="w-1 text-center d-none d-md-table-cell"><?php echo esc_html($this->t('JGRID_HEADING_ORDERING')); ?></th>
                        <?php endif; ?>
                        <th scope="col" class="w-1"><span class="visually-hidden"><?php echo esc_html($this->t('COM_EVENTGALLERY_FILES_HEADING_IMAGE')); ?></span></th>
                        <th scope="col"><?php echo esc_html($this->t('COM_EVENTGALLERY_FILES_HEADING_TEXTS')); ?></th>
                        <?php if ($eventgallery_summary['hitsCount']): ?>
                            <th scope="col" class="w-1 text-end d-none d-md-table-cell"><?php echo esc_html($this->t('COM_EVENTGALLERY_FILES_HITS')); ?></th>
                        <?php endif; ?>
                        <?php if ($this->canEdit): ?>
                            <th scope="col" class="w-1 eg-files-controls-head">
                                <span class="eg-files-controls-head__words">
                                    <span><?php echo esc_html($this->t('JPUBLISHED')); ?></span>
                                    <span><?php echo esc_html($this->t('COM_EVENTGALLERY_FILES_BADGE_MAIN')); ?></span>
                                    <span class="visually-hidden"><?php echo esc_html($this->t('COM_EVENTGALLERY_FILES_HEADING_TEXTS')); ?></span>
                                </span>
                                <span class="icon-publish eg-files-controls-head__icon" aria-hidden="true"></span>
                            </th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($this->items as $eventgallery_i => $eventgallery_item):
                    $eventgallery_row = $this->rows[$eventgallery_i];
                    $eventgallery_id = $eventgallery_row['id'];
                    $eventgallery_fileName = $eventgallery_row['file'];
                    $eventgallery_position = $eventgallery_offset + $eventgallery_i + 1;
                    $eventgallery_editorId = 'eg-file-editor-' . $eventgallery_id;
                    $eventgallery_editLabel = $this->t('COM_EVENTGALLERY_FILES_EDIT_TEXTS', $eventgallery_fileName);
                    // the form of the inline editor opens through the edit task, which holds the id (FileController)
                    $eventgallery_editUrl = $this->url('index.php?option=com_eventgallery&task=file.edit&id=' . $eventgallery_id . '&tmpl=component&format=raw&reorder=' . ($this->canReorder ? 1 : 0), false);
                    ?>
                    <tr class="row<?php echo esc_attr($eventgallery_i % 2); ?>" id="file-<?php echo esc_attr($eventgallery_id); ?>" data-eg-file="<?php echo esc_attr($eventgallery_id); ?>"
                        data-eg-file-name="<?php echo esc_attr($eventgallery_fileName); ?>" data-eg-position="<?php echo esc_attr($eventgallery_position); ?>"
                        data-eg-published="<?php echo esc_attr($eventgallery_row['published'] ? 1 : 0); ?>" data-eg-main="<?php echo esc_attr($eventgallery_row['main'] ? 1 : 0); ?>"
                        data-eg-in-list="<?php echo esc_attr($eventgallery_row['inList'] ? 1 : 0); ?>">
                        <?php if ($eventgallery_withSelection): ?>
                            <td class="text-center eg-files-check">
                                <?php $this->showCheckbox($eventgallery_i, $eventgallery_id, $eventgallery_fileName); ?>
                            </td>
                        <?php endif; ?>
                        <?php if ($this->canReorder): ?>
                            <td class="text-center text-nowrap d-none d-md-table-cell eg-files-ordering">
                                <span class="eg-list-handle" draggable="true" data-eg-files-handle
                                      title="<?php echo esc_attr($this->t('COM_EVENTGALLERY_FILES_DRAG_TITLE')); ?>"><svg viewBox="0 0 14 16" width="12" height="16" fill="currentColor" aria-hidden="true" focusable="false"><circle cx="4" cy="3" r="1.5"></circle><circle cx="10" cy="3" r="1.5"></circle><circle cx="4" cy="8" r="1.5"></circle><circle cx="10" cy="8" r="1.5"></circle><circle cx="4" cy="13" r="1.5"></circle><circle cx="10" cy="13" r="1.5"></circle></svg><span class="visually-hidden"><?php echo esc_html($this->t('COM_EVENTGALLERY_FILES_DRAG_LABEL', $eventgallery_fileName)); ?></span></span>
                                <?php $this->show('list/arrows', [
                                    'i' => $eventgallery_i,
                                    'name' => $eventgallery_fileName,
                                    'up' => $eventgallery_position > 1 ? 'files.orderup' : '',
                                    'down' => $eventgallery_position < $eventgallery_total ? 'files.orderdown' : '',
                                ]); ?>
                            </td>
                        <?php endif; ?>
                        <td class="eg-files-thumb-cell">
                            <?php if ($eventgallery_row['thumb'] !== ''): ?>
                                <?php // the larger view; the name is the hidden text, the image has alt="" ?>
                                <a class="eg-files-thumb" href="<?php echo esc_url($eventgallery_row['large']); ?>" data-eg-file-thumb
                                   data-eg-lightbox="gallery" data-gid="gallery" data-pid="<?php echo esc_attr($eventgallery_id); ?>"
                                   data-type="<?php echo esc_attr($eventgallery_row['video'] ? 'video' : 'image'); ?>"
                                   data-width="<?php echo esc_attr($eventgallery_row['width']); ?>" data-height="<?php echo esc_attr($eventgallery_row['height']); ?>">
                                    <img src="<?php echo esc_url($eventgallery_row['thumb']); ?>" alt="" width="96" height="72" loading="lazy">
                                    <span class="visually-hidden"><?php echo esc_html($this->t('COM_EVENTGALLERY_FILES_SHOW_LARGER', $eventgallery_fileName)); ?></span>
                                </a>
                            <?php else: ?>
                                <?php $this->show('files/nothumb'); ?>
                            <?php endif; ?>
                        </td>
                        <th scope="row" class="eg-list-name" data-eg-file-texts>
                            <?php $this->show('files/texts', ['row' => $eventgallery_row, 'canEdit' => $this->canEdit]); ?>
                        </th>
                        <?php if ($eventgallery_summary['hitsCount']): ?>
                            <td class="text-end d-none d-md-table-cell eg-list-muted-inline" data-eg-file-hits><?php echo esc_html((int)$eventgallery_row['hits']); ?></td>
                        <?php endif; ?>
                        <?php if ($this->canEdit): ?>
                            <td class="eg-files-controls">
                                <div class="eg-files-controls__inner">
                                <span class="eg-files-controls__published">
                                    <?php $this->showPublished($eventgallery_row['published'], $eventgallery_i, 'files.', (bool)$this->canChange, $eventgallery_fileName); ?>
                                </span>
                                <?php // a user without core.edit.state sees the state on a disabled button, as in Joomla's lists
                                $eventgallery_main = $eventgallery_row['main'];
                                $eventgallery_mainTitle = $this->canChange
                                    ? ($eventgallery_main ? 'COM_EVENTGALLERY_FILES_MAIN_ON_TITLE' : 'COM_EVENTGALLERY_FILES_MAIN_OFF_TITLE')
                                    : ($eventgallery_main ? 'COM_EVENTGALLERY_FILES_BADGE_MAIN' : 'COM_EVENTGALLERY_FILES_NOT_MAIN'); ?>
                                <button type="button" class="<?php echo esc_attr('eg-files-star js-grid-item-action' . ($eventgallery_main ? ' eg-files-star--on' : '')); ?>"
                                        data-item-id="cb<?php echo esc_attr($eventgallery_i); ?>" data-item-task="<?php echo esc_attr($eventgallery_main ? 'files.isnotmainimage' : 'files.ismainimage'); ?>"
                                        data-eg-main-toggle aria-pressed="<?php echo esc_attr($eventgallery_main ? 'true' : 'false'); ?>"
                                        title="<?php echo esc_attr($this->t($eventgallery_mainTitle)); ?>"<?php if (!$this->canChange): ?> disabled<?php endif; ?>>
                                    <?php // the star of a main image is dark and filled, the star which makes one an outline: a shape, not only a colour ?><svg class="eg-files-star__icon" viewBox="0 0 24 24" width="18" height="18" fill="<?php echo esc_attr($eventgallery_main ? 'currentColor' : 'none'); ?>" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 3l2.8 5.9 6.4.8-4.7 4.4 1.2 6.4L12 17.4l-5.7 3.1 1.2-6.4L2.8 9.7l6.4-.8z"></path></svg><?php // the line ends here, as the line of the star always did ?>
                                    <span class="visually-hidden"><?php echo esc_html($this->t('COM_EVENTGALLERY_FILES_MAIN_TOGGLE', $eventgallery_fileName)); ?></span>
                                </button>
                                <?php if ($this->canEditInline): ?>
                                <button type="button" class="eg-files-edit" data-eg-file-edit="<?php echo esc_url($eventgallery_editUrl); ?>"
                                        aria-expanded="false" aria-controls="<?php echo esc_attr($eventgallery_editorId); ?>" title="<?php echo esc_attr($eventgallery_editLabel); ?>">
                                    <span class="icon-edit" aria-hidden="true"></span><span class="visually-hidden"><?php echo esc_html($eventgallery_editLabel); ?></span>
                                </button>
                                <?php endif; ?>
                                </div>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>

            <?php // how to get the handle and the arrows: only for a user who may move the images ?>
            <?php if ($this->canChange && $this->isManualOrder && $this->isFiltered): ?>
                <p class="eg-list-footnote d-none d-md-block" data-eg-reorder-note="filtered"><?php echo esc_html($this->t('COM_EVENTGALLERY_FILES_REORDER_NOTE_FILTERED')); ?></p>
            <?php elseif ($this->canChange && $eventgallery_summary['sortable'] && !$this->isManualOrder): ?>
                <p class="eg-list-footnote d-none d-md-block" data-eg-reorder-note="column"><?php echo esc_html($this->t('COM_EVENTGALLERY_FILES_REORDER_NOTE_COLUMN', $eventgallery_orderWords)); ?></p>
            <?php endif; ?>

            <?php // only with the table, as in Joomla's lists: an empty list said "1 - 0 / 0 items" ?>
            <?php $this->showListFooter(); ?>

            <?php endif; ?>
        <?php endif; ?>
    </div>

    <?php if ($eventgallery_canNumber): ?>
        <?php // "Number the images": a native dialog inside the list form, so its choices are posted with files.sort ?>
        <dialog class="eg-dialog eg-files-dialog" id="eg-files-number" aria-labelledby="eg-files-number-heading">
            <div class="eg-dialog__header">
                <h2 id="eg-files-number-heading"><?php echo esc_html($this->t('COM_EVENTGALLERY_FILES_NUMBER_HEADING', $eventgallery_eventName)); ?></h2>
                <button type="button" class="btn-close" data-eg-files-dialog-close aria-label="<?php echo esc_attr($this->t('JCLOSE')); ?>"></button>
            </div>
            <div class="eg-dialog__body">
                <p><?php echo esc_html($this->t('COM_EVENTGALLERY_FILES_NUMBER_INTRO')); ?></p>
                <div class="eg-files-dialog__choices">
                    <fieldset>
                        <legend><?php echo esc_html($this->t('COM_EVENTGALLERY_FILES_NUMBER_BY_LABEL')); ?></legend>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="sortattribute" id="eg-files-number-file" value="file" checked>
                            <label class="form-check-label" for="eg-files-number-file"><?php echo esc_html($this->t('COM_EVENTGALLERY_FILES_NUMBER_FILE')); ?></label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="sortattribute" id="eg-files-number-date" value="creation_date">
                            <label class="form-check-label" for="eg-files-number-date"><?php echo esc_html($this->t('COM_EVENTGALLERY_FILES_NUMBER_DATE')); ?></label>
                        </div>
                    </fieldset>
                    <fieldset>
                        <legend><?php echo esc_html($this->t('COM_EVENTGALLERY_FILE_SORTING_DIRECTION_LABEL')); ?></legend>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="sortdirection" id="eg-files-number-asc" value="asc" checked>
                            <label class="form-check-label" for="eg-files-number-asc"><?php echo esc_html($this->t('COM_EVENTGALLERY_FILES_NUMBER_DIRECTION_ASC')); ?></label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="sortdirection" id="eg-files-number-desc" value="desc">
                            <label class="form-check-label" for="eg-files-number-desc"><?php echo esc_html($this->t('COM_EVENTGALLERY_FILES_NUMBER_DIRECTION_DESC')); ?></label>
                        </div>
                    </fieldset>
                </div>
                <p class="eg-form-hint mb-0"><?php echo esc_html($this->t('COM_EVENTGALLERY_FILES_NUMBER_HINT')); ?></p>
            </div>
            <div class="eg-dialog__footer">
                <button type="button" class="btn btn-outline-secondary" data-eg-files-dialog-close><?php echo esc_html($this->t('JCANCEL')); ?></button>
                <button type="button" class="btn btn-primary" data-eg-files-task="files.sort"><?php echo esc_html($this->t('COM_EVENTGALLERY_FILES_NUMBER_APPLY')); ?></button>
            </div>
        </dialog>
    <?php endif; ?>

    <?php // what FileList.js puts in place of a thumbnail which does not load ?>
    <template data-eg-files-nothumb><?php $this->show('files/nothumb'); ?></template>

    <input type="hidden" name="task" value="" />
    <input type="hidden" name="boxchecked" value="0" />
    <input type="hidden" name="folderid" value="<?php echo esc_attr($eventgallery_folderId); ?>" />
    <input type="hidden" name="id" value="<?php echo esc_attr($eventgallery_folderId); ?>" />
    <?php // the place a dragged image moves to (files.moveto) ?>
    <input type="hidden" name="position" value="" data-eg-files-position />
    <?php // the token last: 86_forged_tasks.spec.js reads it as the last hidden input with the value 1 ?>
    <?php IF ($this->offers('formtoken')) { $this->show('form/token'); } ?>
</form>
