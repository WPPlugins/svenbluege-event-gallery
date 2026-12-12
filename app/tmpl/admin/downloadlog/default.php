<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Administrator\Library\Downloadlog\DownloadlogListData;
use Svenbluege\Component\Eventgallery\Administrator\Library\Downloadlog\UserAgent;
use Svenbluege\Component\Eventgallery\Site\Library\Common\Downloadlog;
use Svenbluege\Component\Eventgallery\Site\Library\Container;

defined('ABSPATH') || exit;

/**
 * The download log, newest first: the image as the row header - its thumbnail, the event as the
 * link to the event form and the file name as the link to the image form -, when (in the time zone
 * of the user), the type in words, who - the account, the order of a purchase, or a guest, with
 * the Bot badge -, and the browser in its short form with the full user agent below it. Below md
 * when, type, who and browser move under the image. The building blocks are those of every small
 * list (lists.css). See documentation_internal/concepts/download-log.md.
 *
 * On the view context of the backend, on Joomla and in the WordPress plugin: every value through
 * its context, the search tools and the footer printed by the platform, the token as a snippet
 * (concepts/output-contract.md). The view names isFiltered, loggingOn, total and optionsUrl (the
 * options, null for who may not open them). Export posts this form and answers with a file, so the
 * form names that task (data-eg-file-task): the script of the backend takes it out of the form after
 * the post, and a filter which then changes shows the list again.
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 */

$eventgallery_count = count($this->items);
// the options are no part of the two sentences which name them: each is split at its placeholder
$eventgallery_logOff = explode('%s', $this->t('COM_EVENTGALLERY_DOWNLOADLOG_OFF'), 2);
$eventgallery_emptyOff = explode('%s', $this->t('COM_EVENTGALLERY_DOWNLOADLOG_EMPTY_OFF'), 2);

?>

<form action="<?php echo esc_url($this->url('index.php?option=com_eventgallery&view=downloadlog')); ?>"
      method="post" name="adminForm" id="adminForm" data-eg-file-task="downloadlog.export">

    <div id="j-main-container" class="j-main-container">
        <p class="eg-list-intro"><?php echo esc_html($this->t('COM_EVENTGALLERY_DOWNLOADLOG_INTRO')); ?></p>

        <?php // an empty log says it in its empty state instead ?>
        <?php if (!$this->loggingOn && ($eventgallery_count > 0 || $this->isFiltered)): ?>
            <p class="eg-list-warning" data-eg-log-off><?php echo wp_kses_post($eventgallery_logOff[0]); ?><?php if (isset($eventgallery_logOff[1])): ?><?php if ($this->optionsUrl !== null): ?><a href="<?php echo esc_url($this->optionsUrl); ?>"><?php echo esc_html($this->t('JTOOLBAR_OPTIONS')); ?></a><?php else: ?><?php echo esc_html($this->t('JTOOLBAR_OPTIONS')); ?><?php endif; ?><?php echo wp_kses_post($eventgallery_logOff[1]); ?><?php endif; ?></p>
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
                <?php if ($this->loggingOn): ?><?php echo esc_html($this->t('COM_EVENTGALLERY_DOWNLOADLOG_EMPTY')); ?><?php else: ?><?php echo wp_kses_post($eventgallery_emptyOff[0]); ?><?php if (isset($eventgallery_emptyOff[1])): ?><?php if ($this->optionsUrl !== null): ?><a href="<?php echo esc_url($this->optionsUrl); ?>"><?php echo esc_html($this->t('JTOOLBAR_OPTIONS')); ?></a><?php else: ?><?php echo esc_html($this->t('JTOOLBAR_OPTIONS')); ?><?php endif; ?><?php echo wp_kses_post($eventgallery_emptyOff[1]); ?><?php endif; ?><?php endif; ?>
            </div>
        <?php else : ?>

        <table class="table eg-list-table eg-downloadlog" id="downloadlogList">
            <caption class="visually-hidden"><?php echo esc_html($this->t('COM_EVENTGALLERY_DOWNLOADLOG_TABLE_CAPTION')); ?></caption>
            <thead>
                <tr>
                    <th scope="col"><?php echo esc_html($this->t('COM_EVENTGALLERY_DOWNLOADLOG_HEADING_IMAGE')); ?></th>
                    <th scope="col" class="d-none d-md-table-cell"><?php echo esc_html($this->t('COM_EVENTGALLERY_DOWNLOADLOG_HEADING_WHEN')); ?></th>
                    <th scope="col" class="d-none d-md-table-cell"><?php echo esc_html($this->t('COM_EVENTGALLERY_DOWNLOADLOG_TYPE')); ?></th>
                    <th scope="col" class="d-none d-md-table-cell"><?php echo esc_html($this->t('COM_EVENTGALLERY_DOWNLOADLOG_HEADING_WHO')); ?></th>
                    <th scope="col" class="d-none d-lg-table-cell"><?php echo esc_html($this->t('COM_EVENTGALLERY_DOWNLOADLOG_HEADING_BROWSER')); ?></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach (array_values($this->items) as $eventgallery_i => $eventgallery_item) :
                $eventgallery_event = DownloadlogListData::event($eventgallery_item);
                $eventgallery_fileName = (string)$eventgallery_item->file;
                $eventgallery_thumb = DownloadlogListData::thumbnail($eventgallery_item);
                $eventgallery_when = !empty($eventgallery_item->created) ? Container::dates()->format((string)$eventgallery_item->created, 'DATE_FORMAT_LC5') : '';
                $eventgallery_type = Downloadlog::getTypeDisplayName((string)$eventgallery_item->type);
                $eventgallery_isBot = (int)($eventgallery_item->isbot ?? 0) === 1;
                $eventgallery_browser = UserAgent::short((string)$eventgallery_item->browser);

                if (!empty($eventgallery_item->juserid)) {
                    $eventgallery_who = trim((string)$eventgallery_item->juser_name) !== '' ? (string)$eventgallery_item->juser_name : (string)$eventgallery_item->juser_username;
                    $eventgallery_whoNote = (string)$eventgallery_item->juser_email;
                } elseif ((string)$eventgallery_item->type === Downloadlog::TYPE_PURCHASE_FILE) {
                    $eventgallery_who = trim((string)$eventgallery_item->order_number) !== ''
                        ? $this->t('COM_EVENTGALLERY_DOWNLOADLOG_WHO_ORDER', (string)$eventgallery_item->order_number)
                        : $this->t('COM_EVENTGALLERY_DOWNLOADLOG_WHO_ORDER_GONE');
                    $eventgallery_whoNote = (string)$eventgallery_item->order_email;
                } else {
                    $eventgallery_who = $this->t('COM_EVENTGALLERY_DOWNLOADLOG_WHO_GUEST');
                    $eventgallery_whoNote = '';
                }
                ?>
                <tr class="row<?php echo esc_attr($eventgallery_i % 2); ?>">
                    <th scope="row" class="eg-list-name">
                        <div class="eg-reports__image">
                            <?php if ($eventgallery_thumb !== ''): ?>
                                <img class="eg-list-thumb" src="<?php echo esc_url($eventgallery_thumb); ?>" alt="" width="64" height="48" loading="lazy">
                            <?php else: ?>
                                <span class="eg-list-thumb" aria-hidden="true"></span>
                            <?php endif; ?>
                            <span class="eg-reports__about">
                                <?php if (!empty($eventgallery_item->folder_id)): ?>
                                    <a class="eg-list-name__link" href="<?php echo esc_url($this->url('index.php?option=com_eventgallery&task=event.edit&id=' . (int)$eventgallery_item->folder_id)); ?>"><?php echo esc_html($eventgallery_event); ?></a>
                                <?php else: ?>
                                    <span class="eg-list-name__link"><?php echo esc_html($eventgallery_event); ?></span>
                                <?php endif; ?>
                                <?php if (!empty($eventgallery_item->file_id)): ?>
                                    <a class="eg-list-code" href="<?php echo esc_url($this->url('index.php?option=com_eventgallery&task=file.edit&id=' . (int)$eventgallery_item->file_id . '&return=' . urlencode(base64_encode('index.php?option=com_eventgallery&view=downloadlog')))); ?>"
                                       aria-label="<?php echo esc_attr($this->t('COM_EVENTGALLERY_DOWNLOADLOG_OPEN_IMAGE', $eventgallery_fileName)); ?>"><?php echo esc_html($eventgallery_fileName); ?></a>
                                <?php else: ?>
                                    <span class="eg-list-code"><?php echo esc_html($eventgallery_fileName); ?></span>
                                <?php endif; ?>
                                <span class="eg-reports__phone d-md-none">
                                    <span class="eg-list-muted"><?php echo esc_html(implode(' · ', array_filter([$eventgallery_when, $eventgallery_type, $eventgallery_who]))); ?></span>
                                    <?php if ($eventgallery_browser !== '' || $eventgallery_isBot): ?>
                                        <span class="eg-list-muted">
                                            <?php echo esc_html($eventgallery_browser); ?>
                                            <?php if ($eventgallery_isBot): ?><span class="badge eg-badge-warning"><?php echo esc_html($this->t('COM_EVENTGALLERY_DOWNLOADLOG_BOT')); ?></span><?php endif; ?>
                                        </span>
                                    <?php endif; ?>
                                </span>
                            </span>
                        </div>
                    </th>
                    <td class="d-none d-md-table-cell text-nowrap"><?php echo esc_html($eventgallery_when); ?></td>
                    <td class="d-none d-md-table-cell text-nowrap"><?php echo esc_html($eventgallery_type); ?></td>
                    <td class="d-none d-md-table-cell">
                        <span class="d-block"><?php echo esc_html($eventgallery_who); ?>
                            <?php if ($eventgallery_isBot): ?><span class="badge eg-badge-warning" data-eg-badge="bot"><?php echo esc_html($this->t('COM_EVENTGALLERY_DOWNLOADLOG_BOT')); ?></span><?php endif; ?>
                        </span>
                        <?php if ($eventgallery_whoNote !== ''): ?>
                            <span class="eg-list-muted eg-reports__email"><?php echo esc_html($eventgallery_whoNote); ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="d-none d-lg-table-cell">
                        <?php if ($eventgallery_browser !== ''): ?>
                            <span class="d-block"><?php echo esc_html($eventgallery_browser); ?></span>
                        <?php endif; ?>
                        <span class="eg-list-muted eg-downloadlog__agent"><?php echo esc_html((string)$eventgallery_item->browser); ?></span>
                    </td>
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
