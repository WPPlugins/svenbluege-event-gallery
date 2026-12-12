<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Access;

use Svenbluege\Component\Eventgallery\Site\Library\Configuration\Social;

defined('ABSPATH') || exit;

/**
 * One entry of the share dialog. Every channel has a switch in the options
 * (Social) and one per event (the attribute of the same name, on by default).
 */
enum SharingChannel: string
{
    case Facebook = 'use_social_sharing_facebook';
    case Twitter = 'use_social_sharing_twitter';
    case LinkedIn = 'use_social_sharing_linkedin';
    case Pinterest = 'use_social_sharing_pinterest';
    case Email = 'use_social_sharing_email';
    case EmailImage = 'use_social_sharing_email_image';
    case Download = 'use_social_sharing_download';
    case Report = 'use_image_reporting';

    /**
     * Whether the options switch this channel on for the whole site.
     */
    public function isEnabledIn(Social $social): bool
    {
        return match ($this) {
            self::Facebook => $social->doUseFacebook(),
            self::Twitter => $social->doUseTwitter(),
            self::LinkedIn => $social->doUseLinkedIn(),
            self::Pinterest => $social->doUsePinterest(),
            self::Email => $social->doUseEmail(),
            self::EmailImage => $social->doUseEmailImage(),
            self::Download => $social->doUseDownload(),
            self::Report => $social->doUseImageReporting(),
        };
    }

    /**
     * Whether the channel posts a link which the network fetches itself: such
     * a network sees the page as a guest, so a protected event cannot be
     * shared there.
     */
    public function fetchesThePage(): bool
    {
        return $this === self::Facebook || $this === self::Pinterest;
    }
}
