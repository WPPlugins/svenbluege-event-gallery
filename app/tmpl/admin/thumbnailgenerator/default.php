<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Administrator\Library\Backend\BatchTexts;

defined('ABSPATH') || exit;

/**
 * The Thumbnail Creator: the line of what it does, the note of the console command where the
 * platform has one, the help, and the element the panel mounts on with its addresses, its batch
 * size and its texts. On the view context of the backend: the view hands the token, the sizes and
 * the command (View\Thumbnailgenerator\HtmlView, Admin\ToolScreens of the WordPress plugin);
 * every value through its context. The translations of the help hold markup (<b>, <i>), so a
 * translation prints as it is, as the page printed it before. See
 * documentation_internal/concepts/maintenance-screens.md.
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\View\Thumbnailgenerator\HtmlView $this
 */

// the texts of S3 and its switch only where the platform has S3 accounts
$eventgallery_s3 = $this->offers('s3accounts');

?>

<p class="eg-list-intro"><?php echo wp_kses_post($this->t($eventgallery_s3 ? 'COM_EVENTGALLERY_THUMBNAILGENERATOR_INTRO' : 'COM_EVENTGALLERY_THUMBNAILGENERATOR_INTRO_LOCAL')); ?></p>
<?php if ($this->cliCommand !== '') :
    // the command is no part of the translation: the sentence is split at its placeholder
    $eventgallery_cliHint = explode('%s', $this->t('COM_EVENTGALLERY_BATCHRUN_CLI_HINT'), 2); ?>
<p class="eg-list-intro" data-eg-cli-hint><?php echo esc_html($eventgallery_cliHint[0]); ?><?php if (isset($eventgallery_cliHint[1])) : ?><code><?php echo esc_html($this->cliCommand); ?></code><?php echo esc_html($eventgallery_cliHint[1]); ?><?php endif; ?></p>
<?php endif; ?>

<details class="card eg-disclosure eg-list-help" data-eg-remember-open="eventgallery.thumbnailgenerator.help">
    <summary class="card-header"><?php echo wp_kses_post($this->t('COM_EVENTGALLERY_THUMBNAILGENERATOR_HOW')); ?></summary>
    <div class="card-body">
        <p><?php echo wp_kses_post($this->t('COM_EVENTGALLERY_THUMBNAILGENERATOR_HOW_SCAN')); ?></p>
<?php if ($eventgallery_s3) : ?>
        <p><?php echo wp_kses_post($this->t('COM_EVENTGALLERY_THUMBNAILGENERATOR_HOW_COST')); ?></p>
<?php endif; ?>
        <p class="mb-0"><?php echo wp_kses_post($this->t('COM_EVENTGALLERY_THUMBNAILGENERATOR_HOW_LOCAL')); ?></p>
    </div>
</details>

<div id="thumbnailcreator"
     data-csrf-token="<?php echo esc_attr($this->csrfToken) ?>"
     data-token-header="<?php echo esc_attr($this->tokenHeader) ?>"
     data-load-folders-url="<?php echo esc_url($this->url('index.php?option=com_eventgallery&format=json&task=thumbnailgenerator.init', false));?>"
     data-file-sync-url="<?php echo esc_url($this->url('index.php?option=com_eventgallery&format=json&task=thumbnailgenerator.processfile', false));?>"
     data-folder-sync-url="<?php echo esc_url($this->url('index.php?option=com_eventgallery&format=json&task=thumbnailgenerator.processfolder', false));?>"
     data-file-batch-size="<?php echo esc_attr($this->batchSize) ?>"
     data-max-parallel-requests="<?php echo esc_attr($this->parallelRequests) ?>"
     data-i18n="<?php echo esc_attr(BatchTexts::json(array_merge([
         'COM_EVENTGALLERY_THUMBNAILGENERATOR_GETMISSINGTHUMBNAILS',
         'COM_EVENTGALLERY_THUMBNAILGENERATOR_START_THUMBNAILCREATION',
         'COM_EVENTGALLERY_THUMBNAILGENERATOR_SCAN_ONLY',
     ], $eventgallery_s3 ? [
         'COM_EVENTGALLERY_THUMBNAILGENERATOR_REFRESHETAGS_LABEL',
         'COM_EVENTGALLERY_THUMBNAILGENERATOR_REFRESHETAGS_DESC',
     ] : [], [
         'COM_EVENTGALLERY_THUMBNAILGENERATOR_START_BUTTON',
         'COM_EVENTGALLERY_SYNC_SELECT_AN_EVENT_HINT',
         'COM_EVENTGALLERY_THUMBNAILGENERATOR_N_IMAGES_WITHOUT_THUMBNAILS',
         'COM_EVENTGALLERY_THUMBNAILGENERATOR_N_IMAGES_WITHOUT_THUMBNAILS_1',
         'COM_EVENTGALLERY_THUMBNAILGENERATOR_STATUS_MISSING',
         'COM_EVENTGALLERY_THUMBNAILGENERATOR_COMPLETE',
         'COM_EVENTGALLERY_THUMBNAILGENERATOR_MISSING_SUMMARY',
         'COM_EVENTGALLERY_THUMBNAILGENERATOR_FILTER_MISSING',
         'COM_EVENTGALLERY_SYNC_EVENT_FAILED',
         'COM_EVENTGALLERY_SYNC_FILE_NO_ANSWER',
         'COM_EVENTGALLERY_BATCHRUN_SORT_DATE_DESC',
         'COM_EVENTGALLERY_BATCHRUN_SORT_DATE_ASC',
         'COM_EVENTGALLERY_BATCHRUN_SORT_NAME_ASC',
         'COM_EVENTGALLERY_BATCHRUN_SORT_NAME_DESC',
         'COM_EVENTGALLERY_BATCHRUN_FILTER_NEW',
     ]))); ?>"
></div>

<form action="<?php echo esc_url($this->url('index.php')); ?>" method="post" name="adminForm" id="adminForm">
    <input type="hidden" name="option" value="com_eventgallery" />
    <input type="hidden" name="task" value="" />
    <?php IF ($this->offers('formtoken')) { $this->show('form/token'); } ?>
</form>
