<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('ABSPATH') || exit;

/**
 * The layout "pageable" of an event: the image list whose thumbnails link to the single image
 * page, with the sizes of the options of this layout.
 *
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration $this
 */
$this->config->set('event_thumb_link_mode','singleimagepage');

$this->config->set('event_image_list_thumbnail_height', $this->config->getEventPageable()->getThumbnailHeight());
$this->config->set('event_image_list_thumbnail_first_item_height', $this->config->getEventPageable()->getFirstItemRowHeight());
$this->config->set('show_image_caption_overlay', $this->config->getEventPageable()->doShowImageCaptionOverlay());

$this->bodySnippet = 'event/imagelist';

$this->show('event/page');
