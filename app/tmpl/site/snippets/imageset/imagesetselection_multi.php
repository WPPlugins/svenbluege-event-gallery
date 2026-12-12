<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Site\Library\View\Attributes;

defined('ABSPATH') || exit;
/**
 * The format dialog for a selection of images: the content of the eg-dialog
 * of Overlay.js, with the header, the body of formats and the footer.
 *
 * @var \Svenbluege\Component\Eventgallery\Site\View\Cart\RawView $this
 * @var \Svenbluege\Component\Eventgallery\Site\Library\File\File[] $this->files
 */

$eventgallery_entries = $this->files;

if (!$this->config->getCart()->doUseCart()) {
    return;
}

/*
 * The script needs to know which images the dialog stands for. Only the
 * images which passed the checks are listed, so a request built from this
 * list matches what the dialog shows. The script sends the list back to the
 * server as it reads it, so a name with an entity in it stays what it is
 * (Attributes::typed()).
 */
$eventgallery_items = [];
foreach ($eventgallery_entries as $eventgallery_entry) {
    $eventgallery_items[] = ['folder' => $eventgallery_entry->getFolderName(), 'file' => $eventgallery_entry->getFileName()];
}
?>

<div class="imagetypeselection-container imagetypeselection-multi"
     data-items="<?php echo esc_attr(Attributes::typed(json_encode($eventgallery_items))) ?>">
    <?php $this->show('imageset/imageselection/header_multi'); ?>

    <div class="eg-dialog__body imagetypeselection">
        <?php IF (count($eventgallery_entries) == 0 || count($this->imagetypegroups) == 0): ?>
            <div class="eg-empty noimagetypes"><p class="eg-empty__text"><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGESET_NO_IMAGETYPES')) ?></p></div>
        <?php ELSE: ?>
            <?php IF ($this->commonImageTypeCount == 0): ?>
                <div class="eg-notice eg-notice--warning eventgallery-multi-nocommon" role="alert">
                    <?php $this->showIcon('warning', 'eg-notice__icon'); ?>
                    <div class="eg-notice__body"><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGESET_MULTI_NO_COMMON_IMAGETYPES')) ?></div>
                </div>
            <?php ELSEIF (count($this->unavailableImageTypes) > 0): ?>
                <div class="eg-notice eg-notice--warning eventgallery-multi-partial" role="alert">
                    <?php $this->showIcon('warning', 'eg-notice__icon'); ?>
                    <div class="eg-notice__body"><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGESET_MULTI_PARTIAL')) ?></div>
                </div>
            <?php ENDIF; ?>
            <?php $this->show('imageset/imageselection/details'); ?>
        <?php ENDIF; ?>
    </div>

    <?php $this->show('imageset/imageselection/footer_multi'); ?>
</div>
