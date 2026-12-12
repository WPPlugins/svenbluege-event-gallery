<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Helper;

use Svenbluege\Component\Eventgallery\Site\Library\Common\Quoted;
use Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Download\FileSource;
use Svenbluege\Component\Eventgallery\Site\Library\Download\LocalCopy;
use Svenbluege\Component\Eventgallery\Site\Library\File\File;

defined('ABSPATH') || exit;

/**
 * The thumbnail of a line item for the mails about an order and for the mail thumbnail route
 * (the action mailthumb of Download\DownloadApi, which the order pages use as well): a size of
 * the thumbnail set from the storage of its event (FileSource::fetchThumbnail()), and always a
 * JPEG.
 *
 * Every mail program shows a JPEG; WebP is not shown by all of them (Outlook for Windows). The
 * thumbnails of the site are not always JPEG: a browser which accepts WebP gets the WebP sibling
 * of a local thumbnail (ThumbnailResponse), and the thumbnails of an original which is a PNG, a
 * GIF or a WebP are WebP files (ImageProcessor::saveThumbnail()), locally and in S3. A thumbnail
 * which is no JPEG is therefore converted here, on white, from the thumbnail - a small image, so
 * the work is small on any host. The share preview of a video (the action image of Download\DownloadApi)
 * takes its still from here as well, in the large size: a network wants a JPEG too.
 */
final class MailThumbnail
{
    /** seconds one fetch of a thumbnail at Flickr or Google Photos may take */
    const REMOTE_TIMEOUT = 5;

    /**
     * The size of the thumbnail set a mail thumbnail of this width comes in.
     */
    public static function sizeFor(int $width): int
    {
        return (int) (new SizeSet())->getMatchingSize($width);
    }

    /**
     * The thumbnail of the file as a JPEG. release() the copy once its bytes are read.
     *
     * @param File $file
     * @param int $width COM_EVENTGALLERY_IMAGE_THUMBNAIL_IN_MAIL_WIDTH or _LARGE_WIDTH
     * @param int $timeout seconds a fetch from Flickr or Google Photos may take
     * @throws \Exception when the thumbnail could not be fetched or is no image
     */
    public static function fetch(File $file, int $width = COM_EVENTGALLERY_IMAGE_THUMBNAIL_IN_MAIL_WIDTH, int $timeout = self::REMOTE_TIMEOUT): LocalCopy
    {
        $copy = FileSource::for($file)->fetchThumbnail(self::sizeFor($width), $timeout);

        try {
            $jpeg = self::asJpeg($copy);
        } catch (\Throwable $e) {
            $copy->release();
            throw $e;
        }

        if ($jpeg !== $copy) {
            $copy->release();
        }

        return $jpeg;
    }

    /**
     * The copy itself when it is a JPEG, else a temporary JPEG of it.
     *
     * @throws \Exception when the file is no image GD can read
     */
    public static function asJpeg(LocalCopy $copy): LocalCopy
    {
        $info = @getimagesize($copy->path);
        if ($info === false || empty($info['mime'])) {
            throw new \Exception('The thumbnail is not an image.');
        }

        if ($info['mime'] === 'image/jpeg') {
            return $copy;
        }

        $image = @imagecreatefromstring((string) file_get_contents($copy->path));
        if ($image === false) {
            throw new \Exception('The thumbnail could not be read: ' . json_encode($info['mime'], Quoted::FLAGS));
        }

        // a transparent PNG or WebP stands on white, as on the page of a mail
        $width = imagesx($image);
        $height = imagesy($image);
        $canvas = imagecreatetruecolor($width, $height);
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        imagealphablending($canvas, true);
        imagecopy($canvas, $image, 0, 0, 0, 0, $width, $height);

        $path = tempnam(Container::paths()->temporary(), 'eg_mt');
        $written = imagejpeg($canvas, $path, max(1, min(100, (int) Main::getInstance()->getImage()->getImageQuality())));
        unset($image, $canvas);

        if (!$written || !is_file($path) || filesize($path) === 0) {
            if (is_file($path)) {
                Container::disk()->delete($path);
            }
            throw new \Exception('The thumbnail could not be written as a JPEG.');
        }

        return LocalCopy::temporary($path);
    }
}
