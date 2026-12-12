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
 * The grid of an event: a grid of tiles (auto-fill, or the columns the breakpoint editor writes), every
 * thumbnail an eg-tile of event/inc/thumb which keeps its own aspect ratio. A column carries the
 * proportions of its image (--eg-ratio) when the size of the image is known, so the thumbnail knows
 * its width before the image arrives and its corner controls know whether they fit (gridlist.less).
 *
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration $this
 */
use Svenbluege\Component\Eventgallery\Site\Library\Helper\ThumbnailOptions;


$this->showBreakpoints($this->config->getEventGrid()->getBreakpointJSON(), 'div.eventgallery-event-gridlist');
?>

<div class="eventgallery-event-gridlist">
	<div class="eventgallery-gridlist eventgallery-thumbnails thumbnails" <?php $this->showAttributes($this->config->getSlider()->getAttributes('.thumbnail-container')); ?>>
	    <?php $eventgallery_index = 0; foreach ($this->entries as $eventgallery_entry) : /** @var \Svenbluege\Component\Eventgallery\Site\Library\File\File $entry */ ?>
	        <div class="eventgallery-gridlist-tile thumbnail-container"<?php IF ($eventgallery_entry->getWidth() > 0 && $eventgallery_entry->getHeight() > 0): ?> style="--eg-ratio: <?php echo esc_attr(number_format($eventgallery_entry->getAspectRatio(), 4, '.', '')); ?>"<?php ENDIF ?>>
	            <div class="event-thumbnails">
	                <?php $this->entry=$eventgallery_entry; $this->cssClass=""; $this->thumbnail = $this->thumbnailOptions($eventgallery_index++, ['sizes' => ThumbnailOptions::SIZES_GRID]); $this->show('event/inc/thumb'); ?>
	            </div>
	        </div>

	    <?php endforeach ?>
	</div>
</div>
