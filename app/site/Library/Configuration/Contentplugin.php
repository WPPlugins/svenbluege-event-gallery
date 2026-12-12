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

class Contentplugin extends Configuration
{
    public function getImageContentPluginImageWidth() {
        return (int)$this->get('image_content_plugin_image_width', 50);
    }

    /**
     * The option stores 'true' or 'false' (the values of its radio), which == 1 never took for true.
     */
    public function getImageContentPluginImageCrop() {
        return in_array((string)$this->get('image_content_plugin_image_crop', 'true'), ['true', '1'], true);
    }

    public function getImageContentPluginMode() {
        return $this->get('image_content_plugin_image_mode', 'link');
    }

    public function getImageContentPluginCssClass() {
        return $this->get('image_content_plugin_cssclass', '');
    }

    public function getImageContentPluginUseCart() {
        return $this->get('image_content_plugin_use_cart', 0) == 1;
    }

    public function getImageContentPluginAttr() {
        return $this->get('image_content_plugin_attr', 'image');
    }

    public function getEventContentPluginAttr() {
        return $this->get('event_content_plugin_attr', 'images');
    }

    public function getEventContentPluginLinkMode() {
        return $this->get('event_content_plugin_link_mode', 'lightbox');
    }

    public function getEventContentPluginImageMode() {
        return $this->get('event_content_plugin_image_mode', 'thumbnails');
    }

    public function getEventContentPluginImageWidth() {
        return (int)$this->get('event_content_plugin_image_width', 50);
    }

    /**
     * @return string 1:1, 4:3, 3:2, or none: the images keep their own aspect ratio. The option
     *                stored none as '' until 7.0, which a tag could not tell from a left-out
     *                ratio, and the plugin renders 1:1 for that.
     */
    public function getEventContentPluginImageRatio() {
        $ratio = (string)$this->get('event_content_plugin_image_ratio', 'none');

        return $ratio === '' ? 'none' : $ratio;
    }

    public function getEventContentPluginMaxImages() {
        return (int)$this->get('event_content_plugin_max_images', 5);
    }

    public function getEventContentPluginOffset() {
        return (int)$this->get('event_content_plugin_offset', 0);
    }

    public function getEventContentPluginUseCart() {
        return $this->get('event_content_plugin_use_cart', 0) == 1;
    }

    public function getEventContentPluginUseSlider() {
        return $this->get('event_content_plugin_use_slider', 0) == 1;
    }

    public function getEventContentPluginSliderRows() {
        return (int)$this->get('event_content_plugin_slider_rows', 1);
    }

    /**
     * @return int the time in milliseconds a slide stays, 0 for no autoplay
     */
    public function getEventContentPluginSliderAutoPlay() {
        return max(0, (int)$this->get('event_content_plugin_slider_autoplay', 0));
    }

    /**
     * What a new event tag of the editor button starts with: the options, by the names of the
     * parameters of the tag (documentation_internal/concepts/content-plugin.md) - a string for a
     * word, an int for a number, a bool for a switch. The option "attr" holds text_intro and
     * text_full; the tag writes them as attr=text with type=intro or full, so type is null for any
     * other attr.
     *
     * @return array{attr: string, type: ?string, mode: string, linkmode: string, thumb_width: int,
     *     image_ratio: string, max_images: int, offset: int, use_cart: bool, use_slider: bool,
     *     slider_rows: int, slider_autoplay: int}
     */
    public function getEventTagDefaults(): array {
        $attr = (string)$this->getEventContentPluginAttr();
        $type = null;
        if (in_array($attr, ['text_intro', 'text_full'], true)) {
            $type = substr($attr, 5);
            $attr = 'text';
        }

        return [
            'attr' => $attr,
            'type' => $type,
            'mode' => (string)$this->getEventContentPluginImageMode(),
            'linkmode' => (string)$this->getEventContentPluginLinkMode(),
            'thumb_width' => $this->getEventContentPluginImageWidth(),
            'image_ratio' => $this->getEventContentPluginImageRatio(),
            'max_images' => $this->getEventContentPluginMaxImages(),
            'offset' => $this->getEventContentPluginOffset(),
            'use_cart' => $this->getEventContentPluginUseCart(),
            'use_slider' => $this->getEventContentPluginUseSlider(),
            'slider_rows' => $this->getEventContentPluginSliderRows(),
            'slider_autoplay' => $this->getEventContentPluginSliderAutoPlay(),
        ];
    }

    /**
     * What a new image tag of the editor button starts with, as getEventTagDefaults().
     *
     * @return array{attr: string, mode: string, crop: bool, thumb_width: int, cssclass: string, use_cart: bool}
     */
    public function getImageTagDefaults(): array {
        return [
            'attr' => (string)$this->getImageContentPluginAttr(),
            'mode' => (string)$this->getImageContentPluginMode(),
            'crop' => $this->getImageContentPluginImageCrop(),
            'thumb_width' => $this->getImageContentPluginImageWidth(),
            'cssclass' => (string)$this->getImageContentPluginCssClass(),
            'use_cart' => $this->getImageContentPluginUseCart(),
        ];
    }

}
