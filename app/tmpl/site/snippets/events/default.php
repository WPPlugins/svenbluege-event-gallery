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
 * The grid of events: eg-card--event cards in a grid. The wrapper carries the id "events" on
 * a page of the component (the hook custom CSS had since 6.0) and the class
 * eventgallery-events everywhere; a module prints the class only, so a page with the list
 * and a module of it holds the id once. The columns of the breakpoint editor go to the page
 * (showBreakpoints(): on Joomla the style element in front of the list, as ever), the options
 * of the slider are attributes of the list (showAttributes()).
 *
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration $this
 */
$this->showBreakpoints($this->config->getEventsList()->getBreakpointJSON(), ".eventgallery-events");
?>

<div class="eventgallery-events"<?php IF (($this->rendermode ?? '') !== 'module'): ?> id="events"<?php ENDIF ?>>

    <div class="eventgallery-events-gridlist" <?php $this->showAttributes($this->config->getSlider()->getAttributes('.item-container')); ?>>
        <?php $eventgallery_index = 0; foreach($this->entries as $eventgallery_entry) :?>
            <?php $this->entry = $eventgallery_entry; $this->thumbnail = $this->thumbnailOptions($eventgallery_index++, ['sizes' => ThumbnailOptions::SIZES_CARDS], false); ?>
            <?php $this->show('events/default_event'); ?>
        <?php endforeach?>    </div>

    <?php $this->show('events/inc/paging_bottom'); ?>

</div>
