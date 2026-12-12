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
 * The options of the image list of the events: the height of a row of covers and
 * the number of rows the first cover spans (EventgalleryImageList.js).
 */
class EventsImagelist extends Configuration
{
    public function getThumbnailHeight() {
        return (int)$this->get('events_image_list_thumbnail_height', 250);
    }

    public function getFirstItemRowHeight() {
        return (int)$this->get('events_image_list_thumbnail_first_item_height', 2);
    }
}
