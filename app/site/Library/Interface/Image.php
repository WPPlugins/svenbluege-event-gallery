<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Interface;
use Svenbluege\Component\Eventgallery\Site\Library\Data\Exif;
use Svenbluege\Component\Eventgallery\Site\Library\ImageLineitem;

defined('ABSPATH') || exit;


interface Image
{

    /**
     * The <img> of a thumbnail: the thumbnail ladder in srcset, the sizes of the layout or
     * of a fixed box, the proportions as width and height, lazy or eager, the alt text
     * (File::getThumbnailTag()).
     *
     * @param array $options sizes, box, crop, class, loading, position, count, alt
     * @return string
     */
    public function getThumbnailTag(array $options = []): string;

    /**
     * The attributes of that <img>, name => value in the order they are printed
     * (File::getThumbnailAttributes()): what a template prints with $this->showThumbnail().
     *
     * @param array $options the options of getThumbnailTag()
     * @return array<string, string>
     */
    public function getThumbnailAttributes(array $options = []): array;

    /**
     * The thumbnail ladder: address => width, ascending.
     *
     * @return array<string, int>
     */
    public function getThumbnailLadder(): array;

    /**
     * The thumbnail ladder as a srcset.
     *
     * @return string
     */
    public function getThumbnailSrcSet(): string;

    public function getImageUrl($width, $height, $fullsize = false, $larger = false, $relative = false);

    /**
     * The sizes the lightbox may pick from, as a srcset.
     *
     * @return string
     */
    public function getImageSrcSet();

    public function getVideoUrl();

    public function getThumbUrl($width = 104, $height = 104, $larger = true, $relative = false);

    /**
     * Returns the download route of the image, for every storage: which file it hands out - the
     * large image or the original - is decided by the access policy, not by this address.
     *
     * @param   bool  $forceOriginalFile  unused since 7.0.0; it stays because $xhtml follows it
     * @param   bool  $xhtml              escaped for an HTML attribute (& as &amp;, the default) or the plain address
     *
     * @return mixed
     */
    public function getOriginalImageUrl($forceOriginalFile = false, bool $xhtml = true);

    /**
     * returns a url which provides the image url to be read by Facebook & stuff
     *
     * @param bool $xhtml escaped for an HTML attribute (& as &amp;, the default) or the plain address
     *
     * @return string
     */
    public function getSharingImageUrl(bool $xhtml = true);

    /**
     * returns the width of the image getSharingImageUrl() delivers
     *
     * @return int
     */
    public function getSharingImageWidth();

    /**
     * returns the height of the image getSharingImageUrl() delivers
     *
     * @return int
     */
    public function getSharingImageHeight();
    /**
     * @param ImageLineitem $lineitem
     *
     * @return string
     */
    public function getMiniCartThumb($lineitem);

    /**
     * @param ImageLineitem $lineitem
     *
     * @return string
     */
    public function getCartThumb($lineitem);

    /**
     * @param ImageLineitem $lineitem
     *
     * @return string
     */
    public function getOrderThumb($lineitem);

    /**
     * Returns an URL which can be used to show images even if they are protected
     *
     * @param ImageLineitem $lineitem
     *
     * @return string
     */
    public function getMailThumbUrl($lineitem);

    /**
     * @return Exif
     */
    public function getExif();

    /**
     * Delete the image from disk/cloud/whatever
     *
     * @return bool
     */
    public function deleteImageFile();

    public function createThumbnails();

}
