<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Common;

use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\SizeSet;

defined('ABSPATH') || exit;

/**
 * The file a thumbnail of a local image has in the cache: below the folder of the
 * thumbnails (Port\PathsInterface::thumbnails()) one folder per event, and in it
 * `nocrop_<size>_<file>`, with `mainimage_` in front for the main image of an event, which
 * may have no watermark.
 *
 * Everything which looks for a cached thumbnail or writes one asks here - the address of a
 * thumbnail which the web server hands out as a file (LocalFile), the thumbnail run and the
 * rendering on demand (ImageProcessor), the script which serves a cached one
 * (helpers/image.php on Joomla) -, so the name has one implementation. The class names no
 * platform and loads nothing which does: saying where a thumbnail is needs no image library.
 */
final class ThumbnailName
{
    /**
     * @param int|string $width           the width asked for
     * @param bool       $doFindMatchingSize true: the size of the size set which serves the width
     *                                    (SizeSet::getMatchingSize()); false: the width as it is -
     *                                    a size earlier versions made has no size of the set
     * @param string     $filename        the name of the image
     * @param string     $foldername      the folder of its event
     * @param bool       $isMainImage     whether the image is the main image of its event
     *
     * @return string the path of the thumbnail, whether the file exists or not
     */
    public static function path($width, $doFindMatchingSize, $filename, $foldername, $isMainImage): string
    {
        $file = self::clean($filename);
        $folder = self::clean($foldername);
        $width = (int) $width;

        $saveAsSize = $doFindMatchingSize ? (new SizeSet())->getMatchingSize($width) : $width;

        $directory = Container::paths()->thumbnails() . $folder . DIRECTORY_SEPARATOR . ($isMainImage ? 'mainimage_' : '');

        // The name without underscores is the one of old versions. A cache which still holds
        // such a file keeps it: the thumbnail is found, served and deleted under that name.
        $former = $directory . 'nocrop' . $saveAsSize . $file;
        if (file_exists($former)) {
            return $former;
        }

        return $directory . 'nocrop_' . $saveAsSize . '_' . $file;
    }

    /**
     * Every file which is a thumbnail of one image in one size, and of no other image: the
     * name of today, plain and as the main image of its event, each with its WebP sibling -
     * and the name of old versions, where it is the name of this image alone. Who deletes the
     * thumbnails of an image which is gone asks here (File\LocalFile::deleteThumbnailsOf()), so
     * nothing is deleted by a pattern which another image could match: `a.jpg` is not
     * `aa.jpg`, `7.jpg` is not `007.jpg`.
     *
     * Two names on the disk are the names of two images, and are not named:
     * - the thumbnails of a file or a folder whose name holds what clean() takes out (`..`, a
     *   slash, a backslash): `a..jpg` and `a.jpg` share theirs. Nothing is named at all;
     * - the name of old versions of a file whose name starts with a digit: the size and the
     *   name run into each other, `nocrop16000.jpg` is `0.jpg` in 1600 px and `00.jpg` in 160.
     *
     * @param int    $size       the size as it is (no matching: a former size has none)
     * @param string $filename   the name of the image, as its row has it
     * @param string $foldername the folder of its event
     *
     * @return string[] paths, whether the files exist or not
     */
    public static function filesOf(int $size, string $filename, string $foldername): array
    {
        if ($filename === '' || $foldername === '' || self::clean($filename) !== $filename || self::clean($foldername) !== $foldername) {
            return [];
        }

        $directory = Container::paths()->thumbnails() . $foldername . DIRECTORY_SEPARATOR;
        $names = ['nocrop_' . $size . '_' . $filename];
        if (preg_match('/^[0-9]/', $filename) !== 1) {
            $names[] = 'nocrop' . $size . $filename;
        }

        $files = [];
        foreach ($names as $name) {
            foreach (['', 'mainimage_'] as $mainImage) {
                $files[] = $directory . $mainImage . $name;
                $files[] = self::webpSibling($directory . $mainImage . $name);
            }
        }

        return $files;
    }

    /**
     * The WebP sibling a thumbnail may have beside it: the file the answer to a request makes
     * of a JPEG thumbnail for a browser which accepts WebP (ThumbnailResponse). The code which
     * deletes thumbnails asks here, so it loads nothing which serves one - the plugin of
     * WordPress holds the classes which make and delete thumbnails before it holds the one
     * which serves them.
     *
     * @param string $path the path of a thumbnail (path())
     */
    public static function webpSibling(string $path): string
    {
        return $path . '.webp';
    }

    /**
     * Removes what would lead out of the folder: a slash, a backslash and `..`. The dots go
     * last: a removed separator brings dots together (`./.`).
     */
    private static function clean($value): string
    {
        return str_replace(['/', '\\', '..'], '', (string) $value);
    }
}
