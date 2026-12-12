<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Exception;

use Svenbluege\Component\Eventgallery\Site\Library\Container;

defined('ABSPATH') || exit;

/**
 * PHP runs without a memory limit, and the image has more pixels than
 * COM_EVENTGALLERY_IMAGE_MAX_PIXELS (Helper\ImageMemory::shortfallOf()). Without a limit nothing
 * stops one image from taking the memory of the host, so the fixed maximum takes the place of
 * the limit. A NotEnoughMemoryException, so the upload, the Thumbnail Generator and the thumbnail
 * routes handle it as one.
 */
class TooManyPixelsException extends NotEnoughMemoryException
{
    /** the language key of describe(), a text of the backend */
    const KEY = 'COM_EVENTGALLERY_THUMBNAIL_TOO_MANY_PIXELS';

    public function __construct(string $filename, int $width, int $height, int $neededBytes, public readonly int $maxPixels)
    {
        parent::__construct($filename, $width, $height, $neededBytes, -1, 0);
        $this->message = sprintf(
            'Too many pixels for the thumbnails of %s: the image has %d x %d pixels, PHP has no memory limit, and the maximum is %d megapixels (COM_EVENTGALLERY_IMAGE_MAX_PIXELS).',
            basename($filename),
            $width,
            $height,
            self::megapixels($maxPixels)
        );
    }

    public function describe(): string
    {
        $translator = Container::translator();

        if (!$translator->has(self::KEY)) {
            return $this->getMessage();
        }

        return $translator->t(self::KEY, $this->width, $this->height, self::megapixels($this->width * $this->height), self::megapixels($this->maxPixels));
    }

    /** the pixels in megapixels, rounded up */
    public static function megapixels(int $pixels): int
    {
        return (int)ceil($pixels / 1000000);
    }
}
