<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Mail;

defined('ABSPATH') || exit;

/**
 * A file a mail carries: a file on the disk (path) or bytes fetched for the mail (data). With a
 * content id it travels inside the mail, and the HTML shows it with `cid:<id>`; without one it
 * is a file the recipient can save.
 */
final class Attachment
{
    private function __construct(
        public readonly ?string $path,
        public readonly ?string $data,
        public readonly string $name,
        public readonly string $mime,
        public readonly ?string $cid
    ) {
    }

    /**
     * A file on the disk. The name is the one the recipient sees, the base name of the path when
     * none is given.
     */
    public static function file(string $path, string $name = '', string $mime = '', ?string $cid = null): self
    {
        return new self($path, null, $name === '' ? basename($path) : $name, $mime, $cid);
    }

    /**
     * Bytes which exist for the mail only, so that no file has to stay until it is sent.
     */
    public static function bytes(string $data, string $name, string $mime, ?string $cid = null): self
    {
        return new self(null, $data, $name, $mime, $cid);
    }

    public function isInline(): bool
    {
        return $this->cid !== null && $this->cid !== '';
    }
}
