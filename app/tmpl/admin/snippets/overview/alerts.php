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
 * The alerts of the overview page: the Download ID which is missing (Extended on Joomla), and the
 * images without thumbnails, which media/backend/js/MissingThumbnails.js fills in and shows.
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 * @var array|null $this->downloadIdAlert the sentence key and its two links (overview/sentence), or null
 * @var string $this->missingThumbnailsUrl the address which counts the images without thumbnails, with the token
 */

?>

<?php if ($this->downloadIdAlert !== null): ?>
    <div class="alert alert-primary">
        <?php $this->show('overview/sentence', ['sentence' => $this->t($this->downloadIdAlert['sentence']), 'parts' => $this->downloadIdAlert['parts']]); ?>
    </div>
<?php endif; ?>

<?php // filled and shown by media/backend/js/MissingThumbnails.js; the words of the event list ?>
<div class="alert alert-primary" hidden id="alertformissingthumbnails"
    data-eg-missing-thumbnails-url="<?php echo esc_url($this->missingThumbnailsUrl); ?>">
    <?php echo esc_html($this->t('COM_EVENTGALLERY_EVENTS_MISSING_THUMBNAILS')); ?>
<?php if ($this->offers('thumbnailgenerator')): ?>
    <a href="<?php echo esc_url($this->url('index.php?option=com_eventgallery&view=thumbnailgenerator')); ?>"><?php echo esc_html($this->t('COM_EVENTGALLERY_EVENTS_MISSING_THUMBNAILS_LINK')); ?></a>
<?php endif; ?>
</div>
