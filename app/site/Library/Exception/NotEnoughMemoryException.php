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
 * The memory limit of PHP is too low to make the thumbnails of an image (Helper\ImageMemory).
 * Thrown before the image is decoded: running out of memory in the middle is a fatal error of PHP
 * which ends the request without a word, so the upload and the Thumbnail Generator could only say
 * "the server could not process the file".
 *
 * The message is English, for the logs; describe() says it in the language of the backend, where
 * the site owner reads it.
 */
class NotEnoughMemoryException extends \RuntimeException
{
    /** the language key of describe(), a text of the backend */
    const KEY = 'COM_EVENTGALLERY_THUMBNAIL_NOT_ENOUGH_MEMORY';

    public function __construct(
        public readonly string $filename,
        public readonly int $width,
        public readonly int $height,
        public readonly int $neededBytes,
        public readonly int $limitBytes,
        public readonly int $suggestedBytes
    ) {
        parent::__construct(sprintf(
            'Not enough memory for the thumbnails of %s: the image has %d x %d pixels, its thumbnails need at least %d MB, the memory limit of PHP is %d MB.',
            basename($filename),
            $width,
            $height,
            self::megabytes($neededBytes),
            self::megabytes($limitBytes)
        ));
    }

    /**
     * What happened and what helps, in the language of the backend; the English message where the
     * texts of the backend are not loaded.
     */
    public function describe(): string
    {
        $translator = Container::translator();

        if (!$translator->has(self::KEY)) {
            return $this->getMessage();
        }

        return $translator->t(
            self::KEY,
            $this->width,
            $this->height,
            self::megabytes($this->neededBytes),
            self::megabytes($this->limitBytes),
            self::megabytes($this->suggestedBytes)
        );
    }

    /**
     * @return int the bytes in MB, rounded up: "need at least 106 MB"
     */
    public static function megabytes(int $bytes): int
    {
        return (int)ceil($bytes / 1048576);
    }
}
