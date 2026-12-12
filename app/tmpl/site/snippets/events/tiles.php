<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
use Svenbluege\Component\Eventgallery\Site\Library\Helper\ThumbnailOptions;

defined('ABSPATH') || exit;
/**
 * The tiles of the events: a masonry of eg-card--event cards read row-wise, every card in the
 * shortest column (EventgalleryTilesCollection.js, the grid of tiles-list.less), as many
 * columns as the width allows or the columns the breakpoint editor writes.
 *
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration $this
 */
$this->showBreakpoints($this->config->getEventsList()->getBreakpointJSON(), "div.eventgallery-tiles-list");
?>

<div class="eventgallery-tiles-list eventgallery-events-tiles-list">

    <div class="eventgallery-tiles">
		<?php $eventgallery_index = 0; foreach($this->entries as $eventgallery_entry) :?>
			<?php $this->entry = $eventgallery_entry; $this->thumbnail = $this->thumbnailOptions($eventgallery_index++, ['sizes' => ThumbnailOptions::SIZES_CARDS], false);?>
			<?php $this->show('events/tiles_event'); ?>
		<?php endforeach?>	</div>

    <?php $this->show('events/inc/paging_bottom'); ?>

</div>
