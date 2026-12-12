<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */


use Svenbluege\Component\Eventgallery\Site\Library\Folder\Folder;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\EventCover;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\ThumbnailOptions;

defined('ABSPATH') || exit;

/**
 * The image list of the events: justified rows of whole covers which fill the width, laid
 * out by EventgalleryImageList.js like the image list of an event, from the data attributes
 * of the list (the height of a row, the rows of the first cover, the last row).
 * Until the script has run, and without JavaScript, the stylesheet draws the rows
 * (imagelist.less, eg-rows) from --eg-row-height and the proportions of every cover
 * (--eg-ratio; a locked cover is a square, Helper\EventCover - which is asked with the cover,
 * so the row and the snippet which prints the cover take one decision). A cover has no position in an
 * event, so its tag gets the sizes of the rows and the loading only.
 *
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration $this
 */
$eventgallery_imagelist = $this->config->getEventsImagelist();
$eventgallery_fill = isset($this->dofilllastrow) && $this->dofilllastrow == true;
// the option "Height of a row on a narrow list" of the site, in percent
$eventgallery_narrow = $this->config->getGeneral()->getNarrowRowShare();
// the events with a cover, and the width the script draws every cover in (ThumbnailOptions::rows())
$eventgallery_covers = [];
foreach ($this->entries as $eventgallery_entry) { /** @var Folder $entry */
    $eventgallery_cover = $eventgallery_entry->getFiles(0, 1, 1)[0] ?? null;
    if ($eventgallery_cover !== null) {
        $eventgallery_covers[] = [$eventgallery_cover, EventCover::aspectRatio($eventgallery_cover, EventCover::isLocked($eventgallery_entry, $this->config->getEventsList(), $eventgallery_cover))];
    }
}
$eventgallery_widths = ThumbnailOptions::rowWidths(array_column($eventgallery_covers, 1), $eventgallery_imagelist->getThumbnailHeight(), $eventgallery_imagelist->getFirstItemRowHeight(), $eventgallery_fill, $eventgallery_narrow);
// and in the list of a phone, where a row holds one to three images
$eventgallery_phone = ThumbnailOptions::rowWidths(array_column($eventgallery_covers, 1), $eventgallery_imagelist->getThumbnailHeight(), $eventgallery_imagelist->getFirstItemRowHeight(), $eventgallery_fill, $eventgallery_narrow, ThumbnailOptions::ROWS_PHONE_LIST_WIDTH);
?>

<div class="eventgallery-events"<?php IF (($this->rendermode ?? '') !== 'module'): ?> id="events"<?php ENDIF ?>>

    <div class="eventgallery-thumbnails eventgallery-imagelist eventgallery-events-imagelist eg-rows thumbnails"
         data-rowheight="<?php echo esc_attr((int) $eventgallery_imagelist->getThumbnailHeight()); ?>"
         data-firstimagerowheight="<?php echo esc_attr((int) $eventgallery_imagelist->getFirstItemRowHeight()); ?>"
         data-dofilllastrow="<?php echo esc_attr($eventgallery_fill ? 'true' : 'false'); ?>"
         data-narrowrowshare="<?php echo esc_attr($eventgallery_narrow); ?>"
         style="--eg-row-height: <?php echo esc_attr((int) $eventgallery_imagelist->getThumbnailHeight()); ?>px; --eg-row-share: <?php echo esc_attr($eventgallery_narrow); ?>cqi">
        <?php foreach ($eventgallery_covers as $eventgallery_index => [$eventgallery_cover, $eventgallery_ratio]) : ?>

            <div class="thumbnail-container" style="--eg-ratio: <?php echo esc_attr(number_format($eventgallery_ratio, 4, '.', '')); ?>">
                <?php $this->showContent=true; $this->entry=$eventgallery_cover; $this->cssClass=""; $this->thumbnail = $this->thumbnailOptions($eventgallery_index, ['sizes' => ThumbnailOptions::rows($eventgallery_ratio, $eventgallery_imagelist->getThumbnailHeight(), $eventgallery_widths[$eventgallery_index], $eventgallery_index === 0 && count($eventgallery_covers) > 1 ? $eventgallery_imagelist->getFirstItemRowHeight() : 1, $eventgallery_narrow, $eventgallery_phone[$eventgallery_index])], false); $this->show('event/inc/thumb_event'); ?>
            </div>

        <?php endforeach ?>
    </div>

    <?php $this->show('events/inc/paging_bottom'); ?>

</div>
