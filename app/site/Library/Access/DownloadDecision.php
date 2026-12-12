<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Access;

defined('ABSPATH') || exit;

/**
 * The answer of the access policy to "may this image leave the site for that
 * purpose": allowed or refused, and if allowed in which size, as an attachment
 * or shown, and under which type of the download log - or not logged at all.
 * A refusal for DOWNLOAD_OFF may carry the address the options say to send the
 * visitor to instead.
 */
final class DownloadDecision extends Decision
{
    /**
     * The types of the download log: how an image left the site. The policy names one with
     * every download it allows and logs (logType); the log stores the word and shows it
     * (Common\Downloadlog, whose TYPE_* constants are these). They stand here because the
     * decision is made on every platform, also where nothing writes a log yet.
     */
    public const LOG_DOWNLOAD_FULL = 'download_full';
    public const LOG_DOWNLOAD_ORIGINAL = 'download_original';
    public const LOG_PURCHASE_FILE = 'purchase';
    public const LOG_SHARE_EMAIL_FULL = 'share_email_full';
    public const LOG_SHARE_EMAIL_ORIGINAL = 'share_email_original';

    public function __construct(
        bool $allowed,
        ?Reason $reason = null,
        public readonly DownloadSize $size = DownloadSize::None,
        public readonly bool $attachment = false,
        public readonly ?string $logType = null,
        public readonly ?string $redirectUrl = null
    ) {
        parent::__construct($allowed, $reason);
    }

    public static function allowSize(DownloadSize $size, bool $attachment, ?string $logType): self
    {
        return new self(true, null, $size, $attachment, $logType);
    }

    public static function refuseWithRedirect(Reason $reason, ?string $redirectUrl): self
    {
        return new self(false, $reason, DownloadSize::None, false, null, $redirectUrl ?: null);
    }

    public function isOriginal(): bool
    {
        return $this->allowed && $this->size === DownloadSize::Original;
    }
}
