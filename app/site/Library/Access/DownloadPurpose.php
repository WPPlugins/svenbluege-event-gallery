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
 * What an image leaves the site for. The purpose decides which switches the
 * policy reads, which size goes out, whether the bytes are an attachment and
 * what the download log records.
 */
enum DownloadPurpose: string
{
    /** the download button of the share dialog and the dedicated download icon */
    case Button = 'button';

    /** og:image, the image_src link and the sitemap: what a crawler fetches to show a preview */
    case SharePreview = 'share_preview';

    /** the image embedded into the mail of "Send image by email" */
    case Mail = 'mail';

    /** a purchased file of a paid order */
    case Purchase = 'purchase';
}
