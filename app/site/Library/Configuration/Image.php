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

class Image extends Configuration
{
    public function doUseLegacyImageRendering() {
        return $this->get('use_legacy_image_rendering', 0) == 1;
    }

    public function getImageQuality() {
        return (int)$this->get('image_quality', 80);
    }

    public function doUseSharpening() {
        return $this->get('use_sharpening', 1) == 1;
    }

    public function doUseSharpeningForOriginalSizes() {
        return $this->get('use_sharpening_for_originalsize', 0) == 1;
    }

    public function getImageSharpenMatrix() {
        return $this->get('image_sharpenMatrix', '[[-1,-1,-1],[-1,16,-1],[-1,-1,-1]]');
    }

    public function doAutoRotate() {
        return $this->get('use_autorotate', 1) == 1;
    }

    public function doUseIPTCData() {
        return $this->get('use_iptc_data', 1) == 1;
    }

    public function doOverwriteWithIPTCData() {
        return $this->get('overwrite_with_iptc_data', 0) == 1;
    }

    public function doUseHtaccessToProtectOriginalFiles() {
        return $this->get('use_htacces_to_protect_original_files', 1) == 1;
    }

    public function doUsePrecalculatedThumbnailsForLocalFiles() {
        return $this->get('use_precalculated_thumbnails_for_local_files', 0) == 1;
    }

    /**
     * The quality of the WebP sibling of a thumbnail, or null when the site makes no WebP
     * thumbnails: the option "WebP thumbnails" is off, or config_override.php defines
     * COM_EVENTGALLERY_THUMBNAILS_AS_WEBP as false (Common\ThumbnailResponse).
     */
    public function getWebpQuality(): ?int {
        return COM_EVENTGALLERY_THUMBNAILS_AS_WEBP && $this->get('thumbnails_as_webp', 1) == 1 ? $this->getImageQuality() : null;
    }

    public function doUseLazyLoadingForImages() {
        return $this->get('use_lazyloading_for_images', 1) == 1;
    }

    public function doUseWatermarkForMainImages() {
        return $this->get('use_watermark_for_mainimages', 1) == 1;
    }

    public function getBust() {
        return $this->get('image_url_bust', '');
    }

    public function hasBust() {
        return !empty($this->getBust());
    }

    public function getMaxParallelRequests() {
        return 4;
    }

    public function getMaxItemsPerBatch() {
        return 5;
    }

    public function doResizeOnUpload() {
        return (bool)$this->get('upload_image_doresize', 0) == 1;
    }

    public function getResizeImageSize() {
        return (int)$this->get('upload_image_resize_size', 2000);
    }

}



