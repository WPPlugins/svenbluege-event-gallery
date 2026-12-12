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
 * The squares of an event: a grid of tiles (auto-fill, or the columns the breakpoint editor writes) of the
 * same height, every thumbnail an eg-tile of event/inc/thumb cropped to the square.
 *
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration $this
 */

use Svenbluege\Component\Eventgallery\Site\Library\Helper\ThumbnailOptions;
$this->showBreakpoints($this->config->getEventSquare()->getBreakpointJSON(), 'div.eventgallery-square-list');
?>

<div class="eventgallery-square-list eventgallery-event-square-list">
    <div class="eventgallery-squares eventgallery-thumbnails thumbnails" <?php $this->showAttributes($this->config->getSlider()->getAttributes('.thumbnail-container')); ?> >
        <?php $eventgallery_index = 0; foreach ($this->entries as $eventgallery_entry) : /** @var \Svenbluege\Component\Eventgallery\Site\Library\File\File $entry */ ?>
            <div class="eventgallery-square thumbnail-container">
                    <div class="event-thumbnails">
                        <?php $this->showContent=false; $this->entry=$eventgallery_entry; $this->cssClass=""; $this->thumbnail = $this->thumbnailOptions($eventgallery_index++, ['sizes' => ThumbnailOptions::SIZES_GRID]); $this->show('event/inc/thumb'); ?>
                    </div>
            </div>
        <?php endforeach ?>
    </div>
</div>
