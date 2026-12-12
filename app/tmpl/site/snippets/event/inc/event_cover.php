<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\EventCover;
use Svenbluege\Component\Eventgallery\Site\Library\View\PageAssets;

defined('ABSPATH') || exit;

/**
 * The cover of an event in a list of events or categories: its first image, or the
 * locked image when the event is locked for the visitor and the options say to hide
 * the cover of a password protected or a user group protected event, or when the
 * thumbnail routes would not send the visitor the first image
 * (Helper\EventCover::isLocked(), the one decision). Every list layout prints the cover
 * through this snippet, so they all take the same decision.
 * The image is the thumbnail of the view context (showThumbnail(), the tag of
 * File::getThumbnailTag()) with the options the list set in $this->thumbnail (the sizes of the
 * layout, lazy or eager; a cover has no position in an event, so an image without words is
 * named after its event; an alt of the list - "" for the tile of a subcategory - stands on the
 * image and on the lock alike). The locked image is the snippet event/inc/event_cover_locked,
 * which this snippet hands the address of the image: where the media files of the package are
 * is the platform's to say (the paths port, assetUrl(): on Joomla the path of the root of the
 * site and the constant COM_EVENTGALLERY_IMAGE_NO_ACCESS, as this snippet wrote it itself).
 *
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration $this
 * @var \Svenbluege\Component\Eventgallery\Site\Library\Folder\Folder $event the event
 * @var \Svenbluege\Component\Eventgallery\Site\Library\File\File|null $cover its first image
 */
$eventgallery_event = $this->coverEvent;
$eventgallery_cover = $this->coverFile;

if (EventCover::isLocked($eventgallery_event, $this->config->getEventsList(), $eventgallery_cover)) {
    // the lock stands for the state of the event, which the name beside it does not say - unless
    // the list gives the cover an alt of its own (the tile of a subcategory, whose words name its
    // link and which is not locked itself)
    $this->show('event/inc/event_cover_locked', [
        'src' => Container::paths()->assetUrl(PageAssets::NO_ACCESS_IMAGE, true),
        'alt' => $this->thumbnail['alt'] ?? $this->t('COM_EVENTGALLERY_EVENT_COVER_LOCKED_ALT'),
    ]);
} elseif ($eventgallery_cover !== null) {
    $this->showThumbnail($eventgallery_cover, $this->thumbnail ?? []);
}
