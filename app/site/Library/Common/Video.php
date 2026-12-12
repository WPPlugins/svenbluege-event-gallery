<?php

namespace Svenbluege\Component\Eventgallery\Site\Library\Common;

use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\File\File;

defined('ABSPATH') || exit;

/**
 * The size and the still of a video, which the platform reads (Port\VideoToolInterface).
 */
class Video
{
    /**
     * @param $path
     * @return Dimension
     */
    public static function getDimension($path) {
        return Container::videoTool()->dimension((string) $path);
    }

    /**
     * Extract an image from a video and save it to a given file.
     *
     * @param $file File
     * @param $image_file string
     * @param $target_file string
     * @return void
     */
    public static function extractImage($file, $image_file, $target_file) {
        Container::videoTool()->still((string) $image_file, (string) $target_file);
    }
}
