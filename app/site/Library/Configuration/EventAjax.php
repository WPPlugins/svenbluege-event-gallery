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

class EventAjax extends Configuration
{
    public function getThumbnailSize() {
        return (int)$this->get('event_ajax_list_thumbnail_size', 75);
    }

    /**
     * The maximum height in pixels a single page of thumbnails may use, including
     * the intro content on the first page. The gallery distributes the thumbnails
     * across as many pages as needed to stay below that height, which keeps the
     * number of rows sane on small screens.
     *
     * The default of 280px is roughly three rows of thumbnails with the default
     * thumbnail size of 75px: a theme based on Bootstrap renders such a thumb as
     * 85px because of the padding and border of .img-thumbnail, which makes a row
     * 90px high including the 5px grid gap.
     *
     * @return int
     */
    public function getMaxHeight() {
        return (int)$this->get('event_ajax_list_max_height', 280);
    }

    public function doShowInfoInline() {
        return $this->get('event_ajax_show_info_inline', 1) == 1;
    }
}
