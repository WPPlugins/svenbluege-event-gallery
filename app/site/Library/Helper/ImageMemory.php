<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Helper;

use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Exception\NotEnoughMemoryException;
use Svenbluege\Component\Eventgallery\Site\Library\Exception\TooManyPixelsException;
use Svenbluege\Component\Eventgallery\Site\Library\Port\ApplicationInterface;

defined('ABSPATH') || exit;

/**
 * Whether the memory limit of PHP leaves room to make the thumbnails of an image. GD holds the
 * decoded image with four bytes per pixel, so a photo of 24 megapixels takes about 92 MB before a
 * single thumbnail exists; a request which runs out of memory ends with a fatal error of PHP and
 * no word about why. ImageProcessor::loadImage() asks before it decodes anything, the upload asks
 * for the file it stores (architecture/component.md, "Thumbnails").
 *
 * neededBytes() is the least the thumbnails of an image take, measured with the thumbnail run and
 * with one size of photos from 6 to 45 megapixels, JPEG and PNG
 * (decisions/frontend-rework-7-0-0.md, answer 40): four bytes per pixel for the decoded
 * image, the file buffer and 8 MB for the
 * working copies of the sizes. A thumbnail run took 4 to 19 MB more, one size 8 MB more than the
 * run. So an image is refused only when it cannot fit - a photo of 24 megapixels still gets its
 * thumbnails with a limit of 128 MB, as it did before -, and one in that band of a few megabytes
 * may still end in a fatal error.
 */
class ImageMemory
{
    /** GD: one int per pixel of a true colour image */
    const BYTES_PER_PIXEL = 4;

    /** the least the working copies of the sizes (1600 px and the next one) take besides */
    const WORKING_BYTES = 8 * 1024 * 1024;

    /** the share a suggested memory limit adds to the least an image takes */
    const SUGGESTION_MARGIN = 1.25;

    /** the memory limit the System Check recommends: it warns below it (SystemcheckModel) */
    const RECOMMENDED_BYTES = 256 * 1024 * 1024;

    /**
     * The memory limit of PHP in bytes, -1 for none.
     *
     * @param string|null $value a value of memory_limit, the one of PHP by default
     */
    public static function limitBytes(?string $value = null): int
    {
        $value = trim($value ?? (string)ini_get('memory_limit'));
        if ($value === '' || $value === '-1') {
            return -1;
        }

        $number = (int)$value;
        switch (strtolower(substr($value, -1))) {
            case 'g':
                return $number * 1024 * 1024 * 1024;
            case 'm':
                return $number * 1024 * 1024;
            case 'k':
                return $number * 1024;
        }

        return $number;
    }

    /**
     * Gives a web request without a memory limit the recommended one, so that one request
     * cannot take the memory of the whole host - a shared host caps the account, not the
     * request, and the kernel then ends PHP-FPM (issue #2695). The command line keeps "no
     * limit": a thumbnail run of large photos may need more.
     *
     * @param string|null $sapi the SAPI, PHP's own by default
     * @return bool whether a limit was set
     */
    public static function capUnlimited(?string $sapi = null): bool
    {
        if (($sapi ?? PHP_SAPI) === 'cli' || self::limitBytes() >= 0 || !Container::has(ApplicationInterface::class)) {
            return false;
        }

        return Container::application()->limitMemory(self::RECOMMENDED_BYTES);
    }

    /**
     * The least the thumbnails of an image take on top of what the request holds already.
     *
     * @param int $width
     * @param int $height
     * @param int $fileSize the bytes of the file
     */
    public static function neededBytes(int $width, int $height, int $fileSize): int
    {
        return self::BYTES_PER_PIXEL * max(0, $width) * max(0, $height)
            + max(0, $fileSize)
            + self::WORKING_BYTES;
    }

    /**
     * Why the thumbnails of this file cannot be made with the memory limit of PHP, or null when
     * they can (or when the file is no image GD reads, a video for example). Without a limit
     * (-1: the command line, a host of WordPress without one) an image above
     * COM_EVENTGALLERY_IMAGE_MAX_PIXELS is refused instead (TooManyPixelsException), so that one
     * image cannot take the memory of the host.
     *
     * @param string $filename
     * @param int|null $limitBytes the memory limit, the one of PHP by default
     * @param int|null $usedBytes what the request holds, memory_get_usage(true) by default
     */
    public static function shortfallOf(string $filename, ?int $limitBytes = null, ?int $usedBytes = null): ?NotEnoughMemoryException
    {
        $limit = $limitBytes ?? self::limitBytes();

        $size = @getimagesize($filename);
        if ($size === false || empty($size[0]) || empty($size[1])) {
            return null;
        }

        $needed = self::neededBytes((int)$size[0], (int)$size[1], (int)@filesize($filename));

        if ($limit < 0) {
            if ((int)$size[0] * (int)$size[1] <= COM_EVENTGALLERY_IMAGE_MAX_PIXELS) {
                return null;
            }

            return new TooManyPixelsException($filename, (int)$size[0], (int)$size[1], $needed, COM_EVENTGALLERY_IMAGE_MAX_PIXELS);
        }

        $used = $usedBytes ?? memory_get_usage(true);

        if ($used + $needed <= $limit) {
            return null;
        }

        // the next 64 MB above what the request would take with a margin - neededBytes() is the
        // least -, and never less than the recommendation
        $suggested = max(self::RECOMMENDED_BYTES, (int)ceil(self::SUGGESTION_MARGIN * ($used + $needed) / (64 * 1048576)) * 64 * 1048576);

        return new NotEnoughMemoryException($filename, (int)$size[0], (int)$size[1], $needed, $limit, $suggested);
    }

    /**
     * @throws NotEnoughMemoryException when the thumbnails of the file cannot be made with the
     *                                  memory limit of PHP
     */
    public static function check(string $filename): void
    {
        $shortfall = self::shortfallOf($filename);

        if ($shortfall !== null) {
            throw $shortfall;
        }
    }
}
