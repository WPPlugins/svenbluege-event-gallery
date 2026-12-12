<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Site\Library\Access\DownloadPurpose;
use Svenbluege\Component\Eventgallery\Site\Library\Access\Reason;

defined('ABSPATH') || exit;

// What this template is handed under a name it also uses for a variable of its own.
$eventgallery_file = $file ?? null;
/**
 * The download control of a thumbnail, a corner button of the eg-tile (option "Dedicated
 * Download Button"). The access policy says whether the visitor may download the image
 * through the download channel of the sharing; a refusal with the redirect address of
 * "Original File Access" links that address instead, any other refusal prints nothing.
 *
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration $this
 * @var \Svenbluege\Component\Eventgallery\Site\Library\File\File $file
 */

$eventgallery_file = $this->entry;

IF ($this->config->getSocial()->doShowDedicatedDownloadButton()):
    $eventgallery_decision = $this->access()->download($eventgallery_file, DownloadPurpose::Button);

    IF ($eventgallery_decision->allowed):?>
        <button type="button" class="eg-tile__control eg-tile__control--download eg-download" data-download="<?php echo esc_attr($eventgallery_file->getFileName()); ?>" data-href="<?php echo esc_url($eventgallery_file->getOriginalImageUrl()); ?>" aria-label="<?php echo esc_attr($this->t('COM_EVENTGALLERY_LIGHTBOX_DOWNLOAD')) ?>" title="<?php echo esc_attr($this->t('COM_EVENTGALLERY_LIGHTBOX_DOWNLOAD')) ?>"><?php $this->showIcon('download'); ?></button>
    <?php ELSEIF ($eventgallery_decision->because(Reason::DOWNLOAD_OFF) && !empty($eventgallery_decision->redirectUrl)):?>
        <button type="button" class="eg-tile__control eg-tile__control--download eg-download" data-href="<?php echo esc_url($eventgallery_decision->redirectUrl); ?>" aria-label="<?php echo esc_attr($this->t('COM_EVENTGALLERY_LIGHTBOX_DOWNLOAD')) ?>" title="<?php echo esc_attr($this->t('COM_EVENTGALLERY_LIGHTBOX_DOWNLOAD')) ?>"><?php $this->showIcon('download'); ?></button>
    <?php ENDIF;
ENDIF;
