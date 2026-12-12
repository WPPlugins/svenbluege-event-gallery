<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Common;

defined('ABSPATH') || exit;

/**
 * The bytes of a file on the server, a piece at a time: for the classes which look for
 * something in the head of an image file - the colour profile and the EXIF data of a JPEG
 * file (JpegIccProfile, JpegExif), the EXIF data of a WebP file (Data\WebpExif) - and have no
 * use for the megabytes of the image behind it.
 *
 * A piece is read with file_get_contents(), from an offset and with a length: reading a file
 * of the server is the same on every platform, so the application does it itself and asks no
 * port (Port\DiskInterface), and file_get_contents() is the function the directory of
 * WordPress.org accepts for it, where it refuses fopen(), fread() and fclose() in the code of
 * a plugin (decisions/names-without-platform.md).
 *
 * Every call of file_get_contents() opens the file, so a piece is read with what follows it
 * (WINDOW) and the next pieces are answered from memory: the segments in front of the image
 * data of a JPEG file are found with a handful of reads instead of four per segment.
 */
final class FileBytes
{
    /** What one read takes at least: the heads of the segments of a file lie close together. */
    public const WINDOW = 8192;

    private string $filename;

    /** The bytes of the last read, and where they start in the file. */
    private string $window = '';
    private int $start = 0;

    public function __construct(string $filename)
    {
        $this->filename = $filename;
    }

    /**
     * The bytes of the file from an offset on.
     *
     * @param int $offset where the piece starts, from the start of the file
     * @param int $length how many bytes
     *
     * @return string the piece; shorter than asked for where the file ends, and empty behind
     *                its end, for a length of nothing and for a file which cannot be read or
     *                has no name
     */
    public function read(int $offset, int $length): string
    {
        // no name is no file: file_get_contents() would not warn about it, it would throw
        if ($this->filename === '' || $offset < 0 || $length <= 0) {
            return '';
        }

        $inWindow = $offset - $this->start;
        if ($inWindow < 0 || $inWindow + $length > \strlen($this->window)) {
            // the warning of a file which is missing, or of an offset behind its end, is the answer ''
            $bytes = @file_get_contents($this->filename, false, null, $offset, max($length, self::WINDOW));
            $this->window = \is_string($bytes) ? $bytes : '';
            $this->start = $offset;
            $inWindow = 0;
        }

        return substr($this->window, $inWindow, $length);
    }
}
