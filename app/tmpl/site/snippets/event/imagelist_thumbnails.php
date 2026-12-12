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
 * The image list of an event: justified rows of whole thumbnails which fill the width, laid
 * out by EventgalleryImageList.js from the data attributes of the list - the height of a row
 * (the option "Height of a thumbnail"), the number of rows
 * the first thumbnail spans and whether the last row fills the width ($this->dofilllastrow).
 * Until the script has run, and without JavaScript, the stylesheet draws the rows
 * (imagelist.less, eg-rows) from the height of a row (--eg-row-height) and the proportions
 * of every image (--eg-ratio). Every thumbnail is an eg-tile of event/inc/thumb in its
 * .thumbnail-container.
 *
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration $this
 */
use Svenbluege\Component\Eventgallery\Site\Library\Helper\ThumbnailOptions;

$eventgallery_imagelist = $this->config->getEventImagelist();
$eventgallery_fill = isset($this->dofilllastrow) && $this->dofilllastrow == true;
// the option "Height of a row on a narrow list" of the site, in percent
$eventgallery_narrow = $this->config->getGeneral()->getNarrowRowShare();
$eventgallery_ratios = [];
foreach ($this->entries as $eventgallery_entry) {
    $eventgallery_ratios[] = $eventgallery_entry->getAspectRatio();
}
// the width the script draws every image in (ThumbnailOptions::rows())
$eventgallery_widths = ThumbnailOptions::rowWidths($eventgallery_ratios, $eventgallery_imagelist->getThumbnailHeight(), $eventgallery_imagelist->getFirstItemRowHeight(), $eventgallery_fill, $eventgallery_narrow);
// and in the list of a phone, where a row holds one to three images
$eventgallery_phone = ThumbnailOptions::rowWidths($eventgallery_ratios, $eventgallery_imagelist->getThumbnailHeight(), $eventgallery_imagelist->getFirstItemRowHeight(), $eventgallery_fill, $eventgallery_narrow, ThumbnailOptions::ROWS_PHONE_LIST_WIDTH);
?>

<div class="eventgallery-thumbnails eventgallery-imagelist eg-rows thumbnails"
     data-rowheight="<?php echo esc_attr((int) $eventgallery_imagelist->getThumbnailHeight()); ?>"
     data-firstimagerowheight="<?php echo esc_attr((int) $eventgallery_imagelist->getFirstItemRowHeight()); ?>"
     data-dofilllastrow="<?php echo esc_attr($eventgallery_fill ? 'true' : 'false'); ?>"
     data-narrowrowshare="<?php echo esc_attr($eventgallery_narrow); ?>"
     style="--eg-row-height: <?php echo esc_attr((int) $eventgallery_imagelist->getThumbnailHeight()); ?>px; --eg-row-share: <?php echo esc_attr($eventgallery_narrow); ?>cqi">
    <?php $eventgallery_index = 0; foreach ($this->entries as $eventgallery_entry) : /** @var \Svenbluege\Component\Eventgallery\Site\Library\File\File $entry */ ?>
        <div class="thumbnail-container" style="--eg-ratio: <?php echo esc_attr(number_format($eventgallery_entry->getAspectRatio(), 4, '.', '')); ?>">
            <?php $this->showContent=true; $this->entry=$eventgallery_entry; $this->cssClass=""; $this->thumbnail = $this->thumbnailOptions($eventgallery_index, ['sizes' => ThumbnailOptions::rows($eventgallery_entry->getAspectRatio(), $eventgallery_imagelist->getThumbnailHeight(), $eventgallery_widths[$eventgallery_index], $eventgallery_index === 0 && count($eventgallery_ratios) > 1 ? $eventgallery_imagelist->getFirstItemRowHeight() : 1, $eventgallery_narrow, $eventgallery_phone[$eventgallery_index])]); $eventgallery_index++; $this->show('event/inc/thumb'); ?>
        </div>
    <?php endforeach ?>
</div>
