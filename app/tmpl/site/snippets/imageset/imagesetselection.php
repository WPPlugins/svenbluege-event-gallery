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
 * The format dialog for one image: the content of the eg-dialog of Overlay.js.
 * The header with the preview and the title, the body with the formats (the
 * only part which scrolls) and the footer with the cart line and the buttons.
 *
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration $this
 * @var \Svenbluege\Component\Eventgallery\Site\Library\File\File $this->file
 */

$eventgallery_entry = $this->file;
$eventgallery_event = $eventgallery_entry->getFolder();
$this->imageset = $eventgallery_entry->getImageTypeSet();

if (!$eventgallery_event->isCartable()  || !$this->config->getCart()->doUseCart()) {
    return;
}

?>

<div class="imagetypeselection-container">
    <?php $this->show('imageset/imageselection/header'); ?>

    <div class="eg-dialog__body imagetypeselection">
        <?php IF (count($this->imageset->getImageTypes(true, $eventgallery_entry->getType())) == 1): ?>
            <?php $this->show('imageset/imageselection/single'); ?>
        <?php ELSE: ?>
            <?php $this->show('imageset/imageselection/multiple'); ?>
        <?php ENDIF; ?>
    </div>

    <?php $this->show('imageset/imageselection/footer'); ?>
</div>
