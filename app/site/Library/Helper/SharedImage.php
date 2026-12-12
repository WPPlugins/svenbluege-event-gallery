<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Helper;

use Svenbluege\Component\Eventgallery\Site\Library\Container;

defined('ABSPATH') || exit;

/**
 * Holds an image which was prepared to be shared with someone. Since the file might be a temporary
 * one, the caller has to call cleanup() as soon as the file is not needed anymore.
 */
class SharedImage
{
    /**
     * @var string the absolute path to the image on the local disk
     */
    private $path;

    /**
     * @var string the mime type of the image
     */
    private $mime;

    /**
     * @var string the file name we use when we hand the image over to someone
     */
    private $filename;

    /**
     * @var bool true if this is the original image and not the largest thumbnail
     */
    private $isOriginal;

    /**
     * @var bool true if the file is a temporary one which has to be removed after usage
     */
    private $isTemporary;

    public function __construct($path, $mime, $filename, $isOriginal, $isTemporary)
    {
        $this->path = $path;
        $this->mime = $mime;
        $this->filename = $filename;
        $this->isOriginal = $isOriginal;
        $this->isTemporary = $isTemporary;
    }

    public function getPath()
    {
        return $this->path;
    }

    public function getMime()
    {
        return $this->mime;
    }

    public function getFilename()
    {
        return $this->filename;
    }

    public function isOriginal()
    {
        return $this->isOriginal;
    }

    /**
     * @return int the size of the image in bytes
     */
    public function getSize()
    {
        if (!file_exists($this->path)) {
            return 0;
        }

        return filesize($this->path);
    }

    /**
     * Removes the file from the disk in case it was a temporary one. Cached thumbnails are kept.
     */
    public function cleanup()
    {
        if (!$this->isTemporary) {
            return;
        }

        if (file_exists($this->path)) {
            Container::disk()->delete($this->path);
        }
    }
}
