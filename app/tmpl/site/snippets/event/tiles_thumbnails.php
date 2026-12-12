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
 * The tiles of an event: a masonry of columns (as many as the width allows, or the columns the
 * breakpoint editor writes) read row-wise - images 1, 2, 3 ... from left to right, every tile
 * in the shortest column, which EventgalleryTilesCollection.js stacks in the grid of
 * tiles-list.less -, every tile an eg-tile of event/inc/thumb with the title and the caption
 * as a block of text below it. A tile carries the proportions of its image (--eg-ratio) when
 * the size of the image is known, so the box of the image has its final height before the file
 * arrives and keeps it after (the masonry measures the tiles before the first paint).
 *
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration $this
 */
use Svenbluege\Component\Eventgallery\Site\Library\Helper\ThumbnailOptions;
$this->showBreakpoints($this->config->getEventTiles()->getBreakpointJSON(), 'div.eventgallery-tiles-list');
?>

<div class="eventgallery-tiles-list eventgallery-event-tiles-list">
    <div class="eventgallery-tiles eventgallery-thumbnails thumbnails">
        <?php $eventgallery_index = 0; foreach ($this->entries as $eventgallery_entry) : /** @var \Svenbluege\Component\Eventgallery\Site\Library\File\File $entry */ ?>
            <div class="eventgallery-tile thumbnail-container"<?php IF ($eventgallery_entry->getWidth() > 0 && $eventgallery_entry->getHeight() > 0): ?> style="--eg-ratio: <?php echo esc_attr(number_format($eventgallery_entry->getAspectRatio(), 4, '.', '')); ?>"<?php ENDIF ?>>
                <div class="wrapper">
                    <div class="event-thumbnails">
                        <?php $this->showContent=false; $this->entry=$eventgallery_entry; $this->cssClass=""; $this->thumbnail = $this->thumbnailOptions($eventgallery_index++, ['sizes' => ThumbnailOptions::SIZES_TILES]); $this->show('event/inc/thumb'); ?>
                    </div>
                     <?php $this->showContent=true; $this->captionOverlay=false; $this->entry=$eventgallery_entry; $this->show('event/inc/thumbs_content'); $this->captionOverlay=true; ?>
                </div>
            </div>
        <?php endforeach ?>
    </div>
</div>
