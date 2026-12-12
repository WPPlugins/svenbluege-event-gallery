<?php

namespace Svenbluege\Component\Eventgallery\Site\Library\Configuration;

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Site\Library\View\Attributes;

defined('ABSPATH') || exit;

class Slider extends Configuration
{
    /**
     * @return bool
     */
    public function isSliderEnabled() {
        return $this->get('use_slider', 0) == 1;
    }

    /**
     * @return int
     */
    public function getNumberOfRows() {
        return (int)$this->get('slider_rows', 1);
    }

    /**
     * @return int
     */
    public function getAutoplay() {
        return (int)$this->get('slider_autoplay', 0);
    }

    /**
     * The data attributes of a slider for SliderStarter.js. A slider of more than one slide always
     * has its arrows since the review of #1894: the option slider_shownav ("Show Nav", "Show the
     * arrows") is gone, and an older tag which says slider_shownav=0 shows them as well.
     *
     * As a list, name => value, none without a slider: what a template prints with
     * $this->showAttributes() (concepts/output-contract.md), and what
     * getJavaScriptConfigurationString() returns as a string.
     *
     * @param string $elementSelector the items which go into the slides
     * @return array<string, string>
     */
    public function getAttributes($elementSelector): array {
        if (!$this->isSliderEnabled()) {
            return [];
        }

        return [
            'data-slider' => '1',
            'data-slider-autoplay' => (string) $this->getAutoplay(),
            'data-slider-number-of-rows-per-slide' => (string) $this->getNumberOfRows(),
            'data-slider-slides-elements-selector' => (string) $elementSelector,
        ];
    }

    /**
     * The data attributes of a slider as they stand in a tag (getAttributes()), for a template
     * which is not converted to the output contract and for an override.
     *
     * @param string $elementSelector the items which go into the slides
     * @return string
     */
    public function getJavaScriptConfigurationString($elementSelector) {
        return Attributes::render($this->getAttributes($elementSelector));
    }
}
