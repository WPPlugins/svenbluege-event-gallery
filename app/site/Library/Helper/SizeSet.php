<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Helper;
defined('ABSPATH') || exit;

/**
 * The widths a thumbnail of a local or an S3 image is made in: COM_EVENTGALLERY_IMAGE_THUMBNAIL_SIZES
 * (160, 320, 512, 720, 1024) and the large image, COM_EVENTGALLERY_IMAGE_ORIGINAL_MAX_WIDTH (1600),
 * as the last size. A requested width gets the first size which is at least as wide, a width above
 * the large image the large image.
 */
class SizeSet
{
    /**
     * Sizes earlier versions made thumbnails in which the set no longer has (1440 until 7.0.0):
     * their files may still lie in the cache or in the thumbnail bucket, and they go when the
     * thumbnails of the image are deleted.
     */
    const FORMER_SIZES = [1440];

    /** @var int[] ascending, the large image last */
    public $availableSizes;

    public function __construct()
    {
        $this->availableSizes = COM_EVENTGALLERY_IMAGE_THUMBNAIL_SIZES;
        array_push($this->availableSizes, COM_EVENTGALLERY_IMAGE_ORIGINAL_MAX_WIDTH);

    }

    /**
     * @return int[] every size a thumbnail of an image may have been made in: the sizes of the
     *               set and the former sizes, ascending, each once
     */
    public function getSizesIncludingFormerOnes(): array
    {
        $sizes = array_values(array_unique(array_merge($this->availableSizes, self::FORMER_SIZES)));
        sort($sizes);

        return $sizes;
    }

    public function getMatchingSize($size)
    {
        $finalSize = $this->availableSizes[count($this->availableSizes) - 1];
        foreach ($this->availableSizes as $option) {
            if ($option >= $size) {
                return $option;
            }
        }
        return $finalSize;
    }

    /**
     * returns the width of an images to it matches both the requested height and width
     *
     * @param int $width
     * @param int $height
     * @param int $originalWidth
     * @param int $originalHeight
     * @return int
     */
    public function getSizeCode($width, $height, $originalWidth, $originalHeight)
    {
        if ($originalWidth <= 0) {
            $originalWidth = $this->availableSizes[0];
        }

        if ($originalHeight <= 0) {
            $originalHeight = $this->availableSizes[0];
        }

        $longSideSize = $width;

        if ($height > $width) {
            $longSideSize = $height;
        }

        if ($height == $width) {
            $ratio = $originalWidth /$originalHeight;
            if ($ratio > 1) {
                // landscape
                $longSideSize = $width * $ratio;
            } else {
                //portait
                $longSideSize = $width / $ratio;
            }
        }

        return $this->getMatchingSize($longSideSize);
    }
}
