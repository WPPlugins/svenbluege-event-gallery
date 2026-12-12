<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Download;

use Svenbluege\Component\Eventgallery\Site\Library\Container;

defined('ABSPATH') || exit;

/**
 * A file of an event on the local disk, as a FileSource provides it: the file itself or a
 * cached thumbnail, which stay, or a temporary copy of an object of S3 or of an image at
 * Google or Flickr, which release() removes once the bytes went out.
 */
final class LocalCopy
{
    private function __construct(
        public readonly string $path,
        private readonly bool $temporary
    ) {
    }

    /**
     * A file which stays where it is.
     */
    public static function of(string $path): self
    {
        return new self($path, false);
    }

    /**
     * A file which release() removes.
     */
    public static function temporary(string $path): self
    {
        return new self($path, true);
    }

    public function isTemporary(): bool
    {
        return $this->temporary;
    }

    /**
     * Removes a temporary copy, through the disk of the platform (Port\DiskInterface).
     */
    public function release(): void
    {
        if ($this->temporary && is_file($this->path)) {
            Container::disk()->delete($this->path);
        }
    }
}
