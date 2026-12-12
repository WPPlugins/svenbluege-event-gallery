<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Download;

use Svenbluege\Component\Eventgallery\Site\Library\Common\ImageProcessor;
use Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Exception\ThumbnailBusyException;
use Svenbluege\Component\Eventgallery\Site\Library\Exception\TranslatedException;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\SizeSet;

defined('ABSPATH') || exit;

/**
 * The files of a local event: the original is the file in the originals folder of the event
 * when there is one, else the file itself; the large image is the cached thumbnail of the
 * lightbox size, rendered when it is missing. Both stay where they are.
 */
final class LocalFileSource extends FileSource
{
    public function fetchLarge(): LocalCopy
    {
        if (!$this->file->isImage()) {
            return $this->fetchOriginal();
        }

        return LocalCopy::of($this->thumbnail($this->file->getFolderName(), $this->file->getFileName(), COM_EVENTGALLERY_IMAGE_ORIGINAL_MAX_WIDTH));
    }

    public function fetchOriginal(): LocalCopy
    {
        $folder = Container::paths()->images() . $this->file->getFolderName() . DIRECTORY_SEPARATOR;
        $path = $folder . COM_EVENTGALLERY_IMAGE_ORIGINAL_SUBFOLDER . DIRECTORY_SEPARATOR . $this->file->getFileName();

        if (!file_exists($path)) {
            $path = $folder . $this->file->getFileName();
        }

        if (!is_file($path)) {
            throw new TranslatedException('COM_EVENTGALLERY_SINGLEIMAGE_NO_PUBLISHED_MESSAGE', 404);
        }

        return LocalCopy::of($path);
    }

    /**
     * The cached thumbnail - for a video of its still. When the size is not cached yet, the
     * smallest cached size above it is scaled down into a temporary file, without a second
     * watermark or sharpening: a few milliseconds, where rendering it from the original of a
     * camera takes a large part of a second and over 100 MB - the mail of a checkout fetches up to
     * 50 of them, and the cart pulls 320 or 512 pixels, rarely 160. Only a file without any cached
     * size is rendered from its original, into the cache.
     */
    public function fetchThumbnail(int $size, int $timeout = self::TIMEOUT): LocalCopy
    {
        $folder = $this->file->getFolderName();
        $name = $this->file->getFileName();
        $isMainImage = $this->file->isMainImage();

        if (!is_file(ImageProcessor::calculateCacheThumbnailName($size, true, $name, $folder, $isMainImage))) {
            foreach ((new SizeSet())->availableSizes as $larger) {
                $cached = ImageProcessor::calculateCacheThumbnailName($larger, false, $name, $folder, $isMainImage);
                if ($larger > $size && is_file($cached) && filesize($cached) > 0) {
                    return LocalCopy::temporary(ImageProcessor::createThumbnailToFile($cached, '', Main::getInstance(), $size, false, null, false));
                }
            }
        }

        return LocalCopy::of($this->thumbnail($folder, $name, $size));
    }

    /**
     * The cached thumbnail of the size. When another request still renders it after the wait,
     * the file is rendered here anyway: a download, a share preview or a mail has no 503 to send.
     */
    private function thumbnail(string $folder, string $name, int $width): string
    {
        try {
            return ImageProcessor::createThumbnail($folder, $name, $width);
        } catch (ThumbnailBusyException) {
            return ImageProcessor::createThumbnail($folder, $name, $width, true, true, null, true, true);
        }
    }
}
