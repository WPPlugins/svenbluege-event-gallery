<?php

namespace Svenbluege\Component\Eventgallery\Site\Library\Configuration;

use Svenbluege\Component\Eventgallery\Site\Library\View\Attributes;

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('ABSPATH') || exit;

class EventsList extends Configuration
{
    public function getMaxEventsPerPage() {
        return (int)$this->get('max_events_per_page', 12);
    }

    public function getMaxImagesPerPage() {
        return (int)$this->get('max_images_per_page', 20);
    }

    public function getTags() {
        return $this->get('tags', []);
    }

    public function getEventLayout() {
        return $this->get('event_layout', '_:imagelist');
    }

    public function getEventsLayout() {
        return $this->get('events_layout', 'default');
    }

    public function getGreetings() {
        return $this->get('greetings', '');
    }

    public function getSortByEvents() {
        return $this->get('sort_events_by', 'ordering');
    }

    public function getSortFilesByColumn() {
        return $this->get('sort_files_by_column', 'ordering');
    }

    public function getSortFilesByDirection() {
        return $this->get('sort_files_by_direction', 'ASC');
    }

    public function doShuffleImages() {
        return $this->get('shuffle_images', 0) == 1;
    }

    public function getCatId() {
        return $this->get('catid', '');
    }

    public function doShowImageCount() {
        return $this->get('show_imagecount', 1) == 1;
    }

    public function doShowEventHits() {
        return $this->get('show_eventhits', 0) == 1;
    }

    public function doShowImageCaptionOverlay() {
        return $this->get('show_image_caption_overlay', 0) == 1;
    }

    public function doEventPaging() {
        return $this->get('use_event_paging', 0) == 1;
    }

    public function doHideMainImageForPasswordProtectedEvent() {
        return $this->get('hide_mainimage_for_password_protected_event', 0) == 1;
    }

    public function doHideMainImageForUserGroupProtectedEvent() {
        return $this->get('hide_mainimage_for_usergroup_protected_event', 0) == 1;
    }

    public function doUseBackButton() {
        return $this->get('use_back_button', 0) == 1;
    }

    /**
     * The headings which can hold the name of an event (the option "Event Headline"), in
     * capitals as the option stores them.
     */
    public const EVENT_HEAD_TAGS = ['H1', 'H2', 'H3', 'H4', 'H5', 'H6'];

    /**
     * The heading which holds the name of an event: one of EVENT_HEAD_TAGS, H1 for anything
     * else the option holds. The snippet event/inc/heading has the markup of each of them -
     * a template prints no tag whose name is a value (concepts/output-contract.md).
     */
    public function getEventHeadTag(): string {
        $tagname = strtoupper(trim((string) $this->get('event_header_tag', 'H1')));

        return in_array($tagname, self::EVENT_HEAD_TAGS, true) ? $tagname : 'H1';
    }

    /**
     * The name of an event in its heading, as a string: for a template which is not converted
     * to the output contract and for an override. A converted template shows the snippet
     * event/inc/heading, the twin which prints the same (OutputContractTwinsTest).
     *
     * @param string $text the name of the event, a text of an editor: printed as it is
     * @param string $cssClass the classes of the heading
     */
    public function renderEventHeadTag($text, $cssClass) {
        $tagname = $this->getEventHeadTag();
        return "<$tagname class=\"" . Attributes::escape($cssClass) . "\">$text</$tagname>";
    }

    /**
     * Is used to steer the thumbnail rendering internally.
     *
     * @return mixed
     */
    public function getEventThumbnailLinkMode() {
        return $this->get('event_thumb_link_mode', 'lightbox');
    }

    public function getBreakpointJSON() {
        return $this->get('breakpoints_events_tiles', '{"breakpoints": []}');
    }
}
