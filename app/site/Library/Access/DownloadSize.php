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
 * The size of an image the policy hands out (concepts/downloads-and-sharing.md,
 * "Two sizes").
 */
enum DownloadSize: string
{
    /** nothing goes out */
    case None = 'none';

    /** the lightbox size, COM_EVENTGALLERY_IMAGE_ORIGINAL_MAX_WIDTH; public anyway */
    case Large = 'large';

    /** the uploaded file, or what the storage has closest to it */
    case Original = 'original';
}
