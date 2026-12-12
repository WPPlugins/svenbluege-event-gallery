<?php

namespace Svenbluege\Component\Eventgallery\Site\Library\Configuration;

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('ABSPATH') || exit;

/**
 * The options of the pageable list of an event: an image list whose thumbnails link to the
 * single image page, with a row height and a height of the first thumbnail of its
 * own, which event/pageable.php hands to the image list.
 */
class EventPageable extends Configuration
{
    public function getThumbnailHeight() {
        return (int)$this->get('event_default_list_thumbnail_height', 250);
    }

    public function getFirstItemRowHeight() {
        return (int)$this->get('event_default_list_thumbnail_first_item_height', 2);
    }

    public function doShowImageHits() {
        return (int)$this->get('show_singlepage_imagehits', 1) == 1;
    }

    public function doShowImageCaptionOverlay() {
        return $this->get('show_default_image_caption_overlay', 0) == 1;
    }

}
