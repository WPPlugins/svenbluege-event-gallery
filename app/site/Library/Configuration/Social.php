<?php

namespace Svenbluege\Component\Eventgallery\Site\Library\Configuration;

use Svenbluege\Component\Eventgallery\Site\Library\Database\Localizablestring;

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('ABSPATH') || exit;

class Social extends Configuration
{
    public function doUseSocialSharingButton() {
        return $this->get('use_social_sharing_button', 0) == 1;
    }

    public function getSharingLinkType() {
        return $this->get('social_sharing_link_type', 'singleimage');
    }

    public function doUseFacebook() {
        return $this->get('use_social_sharing_facebook', 0) == 1;
    }

    public function doUseTwitter() {
        return $this->get('use_social_sharing_twitter', 0) == 1;
    }

    public function doUseLinkedIn() {
        return $this->get('use_social_sharing_linkedin', 0) == 1;
    }

    public function doUsePinterest() {
        return $this->get('use_social_sharing_pinterest', 0) == 1;
    }

    public function doUseEmail() {
        return $this->get('use_social_sharing_email', 0) == 1;
    }

    public function doUseDownload() {
        return $this->get('use_social_sharing_download', 0) == 1;
    }

    /**
     * Defines if the visitor can send the image itself embedded into an email.
     *
     * @return bool
     */
    public function doUseEmailImage() {
        return $this->get('use_social_sharing_email_image', 0) == 1;
    }

    /**
     * The maximum size of an image we embed into an email. Larger images are downscaled to the largest
     * thumbnail. Returns the value in bytes.
     *
     * @return int
     */
    public function getEmailImageMaxSizeInBytes() {
        $sizeInMegabytes = (float)$this->get('social_sharing_email_image_max_size', 10);

        if ($sizeInMegabytes <= 0) {
            $sizeInMegabytes = 10;
        }

        return (int)($sizeInMegabytes * 1024 * 1024);
    }

    public function doShowDedicatedDownloadButton() {
        return $this->get('use_dedicated_download_button', 0) == 1;
    }

    /**
     * Check if there is a sharing option enabled so we can decide to show the sharing icon:
     * every service of the share dialog counts, the download only while it has no button of
     * its own. Until 7.0.0 LinkedIn was left out, so a site which offered only LinkedIn
     * showed no share button.
     *
     * @return bool
     */
    public function isThereEnoughSharingOptionsForTheSharingDialog() {
        return  $this->doUseEmail() ||
                $this->doUseEmailImage() ||
                $this->doUseFacebook() ||
                $this->doUseImageReporting() ||
                $this->doUseLinkedIn() ||
                $this->doUsePinterest() ||
                $this->doUseTwitter() ||
                ($this->doUseDownload() && !$this->doShowDedicatedDownloadButton());
    }

    /**
     * @return bool
     */
    public function doShareArticleLinks()  {
        return $this->get('do_share_article_links', 0) == 1;
    }
    /**
     * @return bool
     */
    public function doDownloadOriginalImages() {
        return $this->get('download_original_images', 0) > 0;
    }

    /**
     * @return bool
     */
    public function doLowResImages() {
        return $this->get('download_original_images', 0) == 0 || $this->get('download_original_images', 0) == 2;
    }

    public function getRedirectURL() {
        $ls = new Localizablestring($this->get('download_original_images_redirect', ''));
        return $ls->get();
    }

    /**
     * @return array
     */
    public function getDefaultOriginalImageDownloadUsergroups() {
        return $this->get('download_original_images_usergroup', [1]);
    }

    public function doUseImageReporting() {
        return $this->get('use_image_reporting', 0) == 1;
    }
}
