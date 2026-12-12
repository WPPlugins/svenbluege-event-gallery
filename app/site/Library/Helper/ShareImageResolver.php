<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Helper;

use Svenbluege\Component\Eventgallery\Site\Library\Access\DownloadSize;
use Svenbluege\Component\Eventgallery\Site\Library\Common\SafeName;
use Svenbluege\Component\Eventgallery\Site\Library\Download\FileSource;
use Svenbluege\Component\Eventgallery\Site\Library\File\File;

defined('ABSPATH') || exit;

/**
 * Provides the image file which is embedded into a mail - the one which shares an image and the
 * one which reports it - as a local file, in the size the access policy decided
 * (ImageAccess::download() with the purpose Mail, or the large image for a report). The bytes
 * come from the FileSource of the storage, like those of every download.
 */
class ShareImageResolver
{
    /**
     * Provides the image file for the given file object as a local file.
     *
     * @param File $file the file we want to share
     * @param DownloadSize $size the original or the large image
     *
     * @return SharedImage
     * @throws \Exception if the image can't be provided
     */
    public static function resolve($file, DownloadSize $size)
    {
        $copy = FileSource::for($file)->fetch($size);

        $imagesize = getimagesize($copy->path);
        $mime = is_array($imagesize) ? $imagesize['mime'] : null;

        if (empty($mime)) {
            $copy->release();
            throw new \Exception('The file is not a supported image.');
        }

        return new SharedImage($copy->path, $mime, self::createFilename($file, $mime), $size === DownloadSize::Original, $copy->isTemporary());
    }

    /**
     * Remote services like Google Photos don't use a file name with an extension. Since we hand the
     * file over to an email client we make sure the name has a matching extension.
     *
     * @param File $file
     * @param string $mime
     *
     * @return string
     */
    private static function createFilename($file, $mime)
    {
        $filename = SafeName::file($file->getFileName());

        if ($filename === '') {
            $filename = 'image';
        }

        $extensions = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
        ];

        if (!isset($extensions[$mime])) {
            return $filename;
        }

        $expectedExtension = $extensions[$mime];
        $currentExtension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        // jpeg and jpg are both fine for a jpeg image.
        if ($currentExtension == $expectedExtension || ($expectedExtension == 'jpg' && $currentExtension == 'jpeg')) {
            return $filename;
        }

        return $filename . '.' . $expectedExtension;
    }
}
