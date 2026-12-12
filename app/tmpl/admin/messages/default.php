<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Administrator\Library\Report\ImageReportListData;
use Svenbluege\Component\Eventgallery\Site\Library\Container;

defined('ABSPATH') || exit;

/**
 * The image reports, newest first: the image as the row header - its thumbnail, "event / file" as
 * the link to the image form, Edit event and View on the site, a badge while the image is
 * unpublished or gone -, the message, when it came and from whom, and - for a user with
 * core.edit.state - the button which unpublishes or publishes the image and keeps the report. Below
 * md message, sender and button move under the image.
 * The building blocks are those of every small list (lists.css). See
 * documentation_internal/concepts/image-reports.md.
 *
 * On the view context of the backend, on Joomla and in the WordPress plugin: every value through
 * its context, the check boxes, the search tools and the footer printed by the platform, the
 * message, the sender and the button of a row as snippets (messages/message, messages/sender,
 * messages/action), each shown in its column and below md under the image, the token as a snippet
 * (concepts/output-contract.md). The view names isFiltered, reportingOn, canChange, optionsUrl
 * (the options, null for who may not open them) and siteRoot (the root of the site, null on a
 * platform where an image has no page of its own).
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 */

$eventgallery_count = count($this->items);
// the options are no part of the two sentences which name them: each is split at its placeholder
$eventgallery_reportingOff = explode('%s', $this->t('COM_EVENTGALLERY_MESSAGES_REPORTING_OFF'), 2);
$eventgallery_emptyOff = explode('%s', $this->t('COM_EVENTGALLERY_MESSAGES_EMPTY_OFF'), 2);

?>

<form action="<?php echo esc_url($this->url('index.php?option=com_eventgallery&view=messages')); ?>"
      method="post" name="adminForm" id="adminForm">

    <div id="j-main-container" class="j-main-container">
        <p class="eg-list-intro"><?php echo esc_html($this->t('COM_EVENTGALLERY_MESSAGES_DESCRIPTION')); ?></p>

        <?php if (!$this->reportingOn && ($eventgallery_count > 0 || $this->isFiltered)): ?>
            <p class="eg-list-warning">
                <?php echo wp_kses_post($eventgallery_reportingOff[0]); ?><?php if (isset($eventgallery_reportingOff[1])): ?><?php if ($this->optionsUrl !== null): ?><a href="<?php echo esc_url($this->optionsUrl); ?>"><?php echo esc_html($this->t('JTOOLBAR_OPTIONS')); ?></a><?php else: ?><?php echo esc_html($this->t('JTOOLBAR_OPTIONS')); ?><?php endif; ?><?php echo wp_kses_post($eventgallery_reportingOff[1]); ?><?php endif; ?>
            </p>
        <?php endif; ?>

        <?php if ($eventgallery_count > 0 || $this->isFiltered): ?>
            <?php $this->showSearchTools(); ?>
        <?php endif; ?>

        <?php if ($eventgallery_count === 0 && $this->isFiltered): ?>
            <div class="alert alert-info">
                <span class="icon-info-circle" aria-hidden="true"></span><span class="visually-hidden"><?php echo esc_html($this->t('INFO')); ?></span>
                <?php echo esc_html($this->t('JGLOBAL_NO_MATCHING_RESULTS')); ?>
            </div>
        <?php elseif ($eventgallery_count === 0): ?>
            <div class="alert alert-info eg-list-empty" data-eg-empty>
                <span class="icon-info-circle" aria-hidden="true"></span><span class="visually-hidden"><?php echo esc_html($this->t('INFO')); ?></span>
                <?php echo esc_html($this->t('COM_EVENTGALLERY_MESSAGES_EMPTY')); ?>
                <?php if ($this->reportingOn): ?><?php echo esc_html($this->t('COM_EVENTGALLERY_MESSAGES_EMPTY_ON')); ?><?php else: ?><?php echo wp_kses_post($eventgallery_emptyOff[0]); ?><?php if (isset($eventgallery_emptyOff[1])): ?><?php if ($this->optionsUrl !== null): ?><a href="<?php echo esc_url($this->optionsUrl); ?>"><?php echo esc_html($this->t('JTOOLBAR_OPTIONS')); ?></a><?php else: ?><?php echo esc_html($this->t('JTOOLBAR_OPTIONS')); ?><?php endif; ?><?php echo wp_kses_post($eventgallery_emptyOff[1]); ?><?php endif; ?><?php endif; ?>
            </div>
        <?php else : ?>

        <table class="table eg-list-table eg-reports" id="messageList">
            <caption class="visually-hidden"><?php echo esc_html($this->t('COM_EVENTGALLERY_MESSAGES_TABLE_CAPTION')); ?></caption>
            <thead>
                <tr>
                    <td class="w-1 text-center">
                        <?php $this->showCheckAll(); ?>
                    </td>
                    <th scope="col"><?php echo esc_html($this->t('COM_EVENTGALLERY_MESSAGES_HEADING_IMAGE')); ?></th>
                    <th scope="col" class="d-none d-md-table-cell"><?php echo esc_html($this->t('COM_EVENTGALLERY_MESSAGES_HEADING_REPORT')); ?></th>
                    <th scope="col" class="d-none d-md-table-cell"><?php echo esc_html($this->t('COM_EVENTGALLERY_MESSAGES_HEADING_REPORTED')); ?></th>
                    <th scope="col" class="w-1 d-none d-md-table-cell"><span class="visually-hidden"><?php echo esc_html($this->t('COM_EVENTGALLERY_MESSAGES_HEADING_ACTIONS')); ?></span></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach (array_values($this->items) as $eventgallery_i => $eventgallery_item) :
                $eventgallery_id = (int)$eventgallery_item->id;
                $eventgallery_name = ImageReportListData::name($eventgallery_item);
                $eventgallery_fileName = (string)$eventgallery_item->file;
                $eventgallery_exists = !empty($eventgallery_item->file_id);
                $eventgallery_published = $eventgallery_exists && (int)$eventgallery_item->file_published === 1;
                $eventgallery_thumb = ImageReportListData::thumbnail($eventgallery_item);
                $eventgallery_siteLink = ImageReportListData::siteLink($eventgallery_item, $this->siteRoot);
                $eventgallery_message = ['message' => trim((string)$eventgallery_item->message)];
                $eventgallery_sender = [
                    'date' => !empty($eventgallery_item->created) ? Container::dates()->format((string)$eventgallery_item->created, 'DATE_FORMAT_LC5') : '',
                    'email' => trim((string)$eventgallery_item->email),
                ];
                $eventgallery_action = ['i' => $eventgallery_i, 'exists' => $eventgallery_exists, 'published' => $eventgallery_published, 'file' => $eventgallery_fileName];
                ?>
                <tr class="row<?php echo esc_attr($eventgallery_i % 2); ?>">
                    <td class="text-center">
                        <?php $this->showCheckbox($eventgallery_i, $eventgallery_id, $this->t('COM_EVENTGALLERY_MESSAGES_SELECT', $eventgallery_fileName)); ?>
                    </td>
                    <th scope="row" class="eg-list-name">
                        <div class="eg-reports__image">
                        <?php if ($eventgallery_thumb !== ''): ?>
                            <img class="eg-list-thumb" src="<?php echo esc_url($eventgallery_thumb); ?>" alt="" width="64" height="48" loading="lazy">
                        <?php else: ?>
                            <span class="eg-list-thumb" aria-hidden="true"></span>
                        <?php endif; ?>
                        <span class="eg-reports__about">
                            <?php if ($eventgallery_exists): ?>
                                <a class="eg-list-name__link" href="<?php echo esc_url($this->url('index.php?option=com_eventgallery&task=file.edit&id=' . (int)$eventgallery_item->file_id . '&return=' . urlencode(base64_encode('index.php?option=com_eventgallery&view=messages')))); ?>"
                                   title="<?php echo esc_attr($this->t('COM_EVENTGALLERY_MESSAGES_OPEN_IMAGE')); ?>"><?php echo esc_html($eventgallery_name); ?></a>
                            <?php else: ?>
                                <span class="eg-list-name__link"><?php echo esc_html($eventgallery_name); ?></span>
                            <?php endif; ?>
                            <?php if (!empty($eventgallery_item->folder_id) || $eventgallery_siteLink !== ''): ?>
                                <span class="eg-reports__links">
                                    <?php if (!empty($eventgallery_item->folder_id)): ?>
                                        <a href="<?php echo esc_url($this->url('index.php?option=com_eventgallery&task=event.edit&id=' . (int)$eventgallery_item->folder_id)); ?>"
                                           aria-label="<?php echo esc_attr($this->t('COM_EVENTGALLERY_MESSAGES_EDIT_EVENT_OF', $eventgallery_name)); ?>"><?php echo esc_html($this->t('COM_EVENTGALLERY_MESSAGES_EDIT_EVENT')); ?></a>
                                    <?php endif; ?>
                                    <?php if ($eventgallery_siteLink !== ''): ?>
                                        <a href="<?php echo esc_url($eventgallery_siteLink); ?>" target="_blank" rel="noopener"
                                           aria-label="<?php echo esc_attr($this->t('COM_EVENTGALLERY_MESSAGES_VIEW_ON_SITE_OF', $eventgallery_fileName)); ?>"><?php echo esc_html($this->t('COM_EVENTGALLERY_MESSAGES_VIEW_ON_SITE')); ?></a>
                                    <?php endif; ?>
                                </span>
                            <?php endif; ?>
                            <?php if (!$eventgallery_published): ?>
                                <span class="eg-list-badges">
                                    <?php if (!$eventgallery_exists): ?>
                                        <span class="badge eg-badge-neutral" data-eg-badge="gone"><?php echo esc_html($this->t('COM_EVENTGALLERY_MESSAGES_IMAGE_DELETED')); ?></span>
                                    <?php else: ?>
                                        <span class="badge eg-badge-warning" data-eg-badge="unpublished"><?php echo esc_html($this->t('COM_EVENTGALLERY_MESSAGES_IMAGE_UNPUBLISHED')); ?></span>
                                    <?php endif; ?>
                                </span>
                            <?php endif; ?>
                            <span class="eg-reports__phone d-md-none">
                                <?php $this->show('messages/message', $eventgallery_message); ?>
                                <?php $this->show('messages/sender', $eventgallery_sender); ?>
                                <?php if ($eventgallery_exists && $this->canChange): ?>
                                    <span class="eg-reports__action"><?php $this->show('messages/action', $eventgallery_action); ?></span>
                                <?php endif; ?>
                            </span>
                        </span>
                        </div>
                    </th>
                    <td class="d-none d-md-table-cell"><?php $this->show('messages/message', $eventgallery_message); ?></td>
                    <td class="d-none d-md-table-cell eg-reports__sender"><?php $this->show('messages/sender', $eventgallery_sender); ?></td>
                    <td class="text-end d-none d-md-table-cell"><?php $this->show('messages/action', $eventgallery_action); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <?php $this->showListFooter(); ?>
        <?php endif; ?>
    </div>

    <?php if ($this->offers('formtoken')) { $this->show('form/token'); } ?>
    <input type="hidden" name="task" value="" />
    <input type="hidden" name="boxchecked" value="0" />

</form>
