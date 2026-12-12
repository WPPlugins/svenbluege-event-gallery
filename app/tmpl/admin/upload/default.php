<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Administrator\Library\Backend\UploadScreen;

defined('ABSPATH') || exit;

/**
 * The upload screen of one event: the card which names the event and what the server takes, and
 * the element the uploader mounts on with its addresses, its limits and its texts - or the
 * warning of an event which takes no files, or whose folder has no plain name. On the view
 * context of the backend, the body of the upload page of the Joomla backend, of the Joomla site
 * (site/tmpl/upload) and of the WordPress plugin: Backend\UploadScreen says what belongs to the
 * event, the view hands what is the platform's - client, maxFileSize, csrfToken, tokenHeader,
 * doneUrl, googlePickerUrls, searchIndexUrl (View\Upload\HtmlView of both clients of Joomla,
 * Admin\UploadScreen of the plugin). Every value through its context. See
 * documentation_internal/concepts/upload-screen.md.
 *
 * @var UploadScreen $screen
 */
$eventgallery_screen = $this->uploadScreen;

// Only somebody in the backend can do anything about php.ini.
$eventgallery_isAdministrator = $this->client === 'administrator';

// the limit of a file in a sentence; nothing where there is none
$eventgallery_limitText = $eventgallery_screen->limitText((int) $this->maxFileSize);

?>

    <?php IF (!$eventgallery_screen->takesFiles()): ?>
        <div class="card mb-3">
            <div class="card-body">
                <div class="alert alert-warning mb-0" role="alert">
                    <?php echo esc_html($this->t('COM_EVENTGALLERY_EVENT_UPLOAD_NOT_SUPPORTED')); ?>
                </div>
            </div>
        </div>
    <?php ELSEIF (!$eventgallery_screen->hasPlainName()): ?>
        <div class="card mb-3">
            <div class="card-body">
                <?php // This branch prints the name which is NOT safe - whatever the safe name removes is still in it. ?>
                <?php echo esc_html($this->t('COM_EVENTGALLERY_SYNC_DATABASE_SYNC_ERROR_FOLDERNAME', $eventgallery_screen->folderName(), $eventgallery_screen->safeFolderName()));?>
            </div>
        </div>
    <?php ELSE: ?>
        <div class="card mb-3" data-eg-upload-intro>
            <div class="card-body">
                <h2 class="h4 mb-1" data-eg-upload-event><?php echo esc_html($eventgallery_screen->eventName()) ?></h2>
                <?php IF ($eventgallery_screen->namesTheFolder()): ?>
                    <p class="small text-muted"><?php echo esc_html($eventgallery_screen->folderName()) ?></p>
                <?php ENDIF ?>
                <p class="mb-1"><?php echo esc_html($this->t('COM_EVENTGALLERY_EVENT_UPLOAD_INTRO')); ?></p>
                <p class="mb-0 small text-muted" data-eg-upload-limits>
                    <?php echo esc_html($this->t('COM_EVENTGALLERY_EVENT_UPLOAD_INTRO_TYPES', $eventgallery_screen->types())); ?>
                    <?php IF ($eventgallery_limitText !== ''): ?>
                        <?php echo esc_html($this->t('COM_EVENTGALLERY_EVENT_UPLOAD_INTRO_LIMIT', $eventgallery_limitText)); ?>
                        <?php // Only somebody in the backend can do anything about php.ini. ?>
                        <?php IF ($eventgallery_isAdministrator): ?>
                            <?php echo esc_html($this->t('COM_EVENTGALLERY_EVENT_UPLOAD_LIMIT_SOURCE')); ?>
                        <?php ENDIF ?>
                    <?php ENDIF ?>
                </p>
            </div>
        </div>
            <?php
            // Where the summary of a finished run leads (doneUrl): the files of the event in the
            // back end; on the site the way back which the button of the event handed over and
            // the site view checked; nothing where the platform has no such page. The addresses of
            // the two tasks are internal ones, which the URL builder of the platform makes the
            // address of the task or of its route.
            ?>
            <div id="uploader"
                 data-client="<?php echo esc_attr($this->client) ?>"
                 data-locale="<?php echo esc_attr($eventgallery_screen->locale()) ?>"
                 data-event-name="<?php echo esc_attr($eventgallery_screen->eventName()) ?>"
                 data-done-url="<?php echo esc_url($this->doneUrl) ?>"
                 data-max-file-size="<?php echo esc_attr((int) $this->maxFileSize) ?>"
                 data-accept="<?php echo esc_attr($eventgallery_screen->accept()) ?>"
                 data-allowed-extensions="<?php echo esc_attr($eventgallery_screen->extensionsJson()) ?>"
                 data-max-image-size="<?php echo esc_attr($eventgallery_screen->resizeSize()) ?>"
                 data-do-resize="<?php echo esc_attr($eventgallery_screen->resizes() ? 'true' : 'false') ?>"
                 data-csrf-token="<?php echo esc_attr($this->csrfToken) ?>"
                 data-token-header="<?php echo esc_attr($this->tokenHeader) ?>"
                 data-upload-url="<?php echo esc_url($this->url($eventgallery_screen->uploadAddress(), false)); ?>"
                 data-exists-url="<?php echo esc_url($this->url($eventgallery_screen->existsAddress(), false)); ?>"
                 <?php IF ($this->googlePickerUrls !== []): ?>
                 <?php // The Google Photos tasks live in the administrator's GooglephotosaccountController; the
                       // site and the WordPress plugin have none: no addresses, and the script shows no Google tab. ?>
                 data-google-picker-url-manage-accounts="<?php echo esc_url($this->googlePickerUrls['manage-accounts'] ?? '') ?>"
                 data-google-picker-url-get-accounts="<?php echo esc_url($this->googlePickerUrls['get-accounts'] ?? '') ?>"
                 data-google-picker-url-new-session="<?php echo esc_url($this->googlePickerUrls['new-session'] ?? '') ?>"
                 data-google-picker-url-get-session="<?php echo esc_url($this->googlePickerUrls['get-session'] ?? '') ?>"
                 data-google-picker-url-get-images="<?php echo esc_url($this->googlePickerUrls['get-images'] ?? '') ?>"
                 data-google-picker-url-get-image="<?php echo esc_url($this->googlePickerUrls['get-image'] ?? '') ?>"
                 <?php ENDIF ?>
                 <?php IF ($this->searchIndexUrl !== ''): ?>
                 <?php // where the index is built again when an upload could not update it; only for
                       // somebody who may open Smart Search, the others read the words alone ?>
                 data-search-index-url="<?php echo esc_url($this->searchIndexUrl) ?>"
                 <?php ENDIF ?>
                 data-i18n="<?php echo esc_attr($eventgallery_screen->texts()) ?>"
            ></div>

    <?PHP ENDIF ?>
