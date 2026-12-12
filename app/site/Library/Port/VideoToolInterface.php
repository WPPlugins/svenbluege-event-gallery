<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Port;

use Svenbluege\Component\Eventgallery\Site\Library\Common\Dimension;

defined('ABSPATH') || exit;

/**
 * What the application asks about the file of a video (Common\Video): its size, and a still
 * the thumbnails are made of. Reading a video needs ffmpeg, which each platform reaches in its
 * own way: Joomla through the library php-ffmpeg (Platform\Joomla\JoomlaVideoTool), the paid
 * WordPress plugin by starting the program itself. The free WordPress plugin registers no such
 * service and takes no videos.
 *
 * Neither method fails: a server without ffmpeg answers with a default size and the
 * placeholder image of the package.
 */
interface VideoToolInterface
{
    /** The width and height of the video. */
    public function dimension(string $path): Dimension;

    /**
     * Writes a still of the video as a JPEG.
     *
     * @param string $path   the file of the video
     * @param string $target the file to write
     */
    public function still(string $path, string $target): void;
}
