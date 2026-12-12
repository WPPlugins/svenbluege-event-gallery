<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('ABSPATH') || exit;

// What this template is handed under a name it also uses for a variable of its own.
$eventgallery_folder = $folder ?? null;
/**
 * One thumbnail of an event, in the way the option "Thumbnail link mode" says: a link to the
 * event, the lightbox, a plain link or the single image page (thumb_<mode>). The link to the
 * event of the file is prepared here for the one mode which prints it, the plain link
 * (thumb_link reads $this->link); until 7.0.0 the four thumbnail loops built it. The other
 * modes never read it - a thumbnail which links its event builds the link of the lists
 * (Helper\Route::eventLinkOf()), the single image page sets its own -, so it is not built for
 * them: it costs the search for the placement of the event and the tags of the event, once per
 * thumbnail.
 *
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration $this
 */
	// disable the content section of this option if turned off.
	if (!isset($this->showContent) || !$this->config->getEventsList()->doShowImageCaptionOverlay()) {
		$this->showContent = false;
	}

    $eventgallery_allowed_layouts = ['event', 'lightbox', 'link', 'singleimagepage'];

    $eventgallery_layout = $this->config->getEventsList()->getEventThumbnailLinkMode();
    if (!in_array($eventgallery_layout, $eventgallery_allowed_layouts)) {
        $eventgallery_layout = $eventgallery_allowed_layouts[0];
    }

    if ($eventgallery_layout === 'link') {
        $eventgallery_folder = $this->entry->getFolder();
        $this->link = $this->url(\Svenbluege\Component\Eventgallery\Site\Library\Helper\Route::createEventRoute($eventgallery_folder->getFolderName(), $eventgallery_folder->getTags(), $eventgallery_folder->getCategoryId(), $this->config->getMenuItem()->getMenuItemId()));
    }


	$this->show('event/inc/thumb_'.$eventgallery_layout);




