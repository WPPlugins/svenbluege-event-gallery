<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Data;

use Svenbluege\Component\Eventgallery\Site\Library\Common\FileBytes;

defined('ABSPATH') || exit;

/**
 * Finds the EXIF data in a WebP file.
 *
 * PHP reads the EXIF data of JPEG and TIFF files (exif_read_data()) and knows nothing of
 * WebP. But a WebP file keeps its EXIF data as the same TIFF structure a JPEG file carries,
 * in a chunk of its own: the file is a RIFF container, a list of chunks with a name of four
 * letters and a length each, and the chunk "EXIF" is that structure. This class walks the
 * list and hands the structure out, for exif_read_data() to read. No library is needed for
 * it - until 7.0.0 one was bundled for this alone.
 */
final class WebpExif
{
    /** No camera writes more; a chunk which claims to be larger is not read into memory. */
    private const MAXIMUM_LENGTH = 16 * 1024 * 1024;

    /** A file has a handful of chunks; an animation a few per frame. More than this is no image. */
    private const MAXIMUM_CHUNKS = 100000;

    /**
     * The EXIF data of a WebP file as a TIFF structure.
     *
     * @return string|null null when the file is no WebP file, has no EXIF data, or is damaged
     */
    public static function tiff(string $filename): ?string
    {
        // only the heads of the chunks are read, and the chunk with the EXIF data
        $file = new FileBytes($filename);

        $header = $file->read(0, 12);
        if (\strlen($header) !== 12 || !str_starts_with($header, 'RIFF') || substr($header, 8, 4) !== 'WEBP') {
            return null;
        }

        $offset = 12;

        for ($chunk = 0; $chunk < self::MAXIMUM_CHUNKS; $chunk++) {
            $head = $file->read($offset, 8);
            if (\strlen($head) !== 8) {
                return null;
            }
            $offset += 8;

            $name = substr($head, 0, 4);
            $length = unpack('V', substr($head, 4, 4))[1];

            if ($name !== 'EXIF') {
                // a chunk of odd length is followed by a padding byte
                $offset += $length + ($length & 1);
                continue;
            }

            if ($length < 8 || $length > self::MAXIMUM_LENGTH) {
                return null;
            }

            $data = $file->read($offset, $length);
            if (\strlen($data) !== $length) {
                return null;
            }

            // some programs put the marker of a JPEG segment in front of the structure
            if (str_starts_with($data, "Exif\0\0")) {
                $data = substr($data, 6);
            }

            // a TIFF structure starts with its byte order and the number 42
            return str_starts_with($data, "II*\0") || str_starts_with($data, "MM\0*") ? $data : null;
        }

        return null;
    }
}
