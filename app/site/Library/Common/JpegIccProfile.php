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
 * The colour profile of a JPEG file: reads it from one file and writes it into another.
 *
 * A photo taken in Adobe RGB or edited for a wide gamut display says so with an ICC profile.
 * GD, which makes the thumbnails, drops it - and a thumbnail without it is shown as sRGB,
 * with duller or shifted colours next to its original. So the profile of the original is
 * put into every thumbnail.
 *
 * A JPEG file is a list of segments: a marker, a length, content. The profile lives in
 * segments of the kind APP2 which start with "ICC_PROFILE" and two numbers - which piece
 * this is and how many there are -, because a segment holds less than 64 kB and a profile
 * can be larger (ICC.1:2010, annex B.4). Reading collects the pieces in their order;
 * writing cuts the profile into pieces and puts them behind the segments a file starts
 * with (JFIF, EXIF), in place of a profile the file may have.
 *
 * Written from the specification. It replaces the library jpeg-icc, whose licence was
 * unclear (decisions/image-metadata.md).
 */
final class JpegIccProfile
{
    private const SIGNATURE = "ICC_PROFILE\0";

    /** What fits into one segment: 65535 for the length field, less the field, the signature and the two numbers. */
    private const PIECE = 65535 - 2 - 12 - 2;

    private const APP0 = 0xE0;
    private const APP1 = 0xE1;
    private const APP2 = 0xE2;
    private const START_OF_SCAN = 0xDA;
    private const END_OF_IMAGE = 0xD9;

    /**
     * The colour profile of a JPEG file.
     *
     * Only the heads of the segments are read, and the profile (FileBytes): an original of
     * 20 MB costs a few kB.
     *
     * @return string|null null when the file is no JPEG file, has no profile or an incomplete one
     */
    public static function read(string $filename): ?string
    {
        $file = new FileBytes($filename);
        if ($file->read(0, 2) !== "\xFF\xD8") {
            return null;
        }

        $offset = 2;
        $pieces = [];
        $count = null;

        while (($segment = self::nextSegment($file, $offset)) !== null) {
            [$marker, $length] = $segment;

            if ($marker !== self::APP2 || $length < 14) {
                $offset += $length;
                continue;
            }

            $head = $file->read($offset, 14);
            if (\strlen($head) !== 14) {
                return null;
            }
            if (!str_starts_with($head, self::SIGNATURE)) {
                // an APP2 segment of something else, FlashPix for one
                $offset += $length;
                continue;
            }

            $number = \ord($head[12]);
            $of = \ord($head[13]);
            $data = $file->read($offset + 14, $length - 14);
            if (\strlen($data) !== $length - 14 || $number < 1 || $number > $of || ($count !== null && $of !== $count)) {
                return null;
            }
            $offset += $length;

            $count = $of;
            $pieces[$number] = $data;

            if (\count($pieces) === $count) {
                ksort($pieces);

                return implode('', $pieces);
            }
        }

        return null;
    }

    /**
     * Writes a colour profile into a JPEG file, in place of the one it may have.
     *
     * @return bool false when the file is no JPEG file or the profile is empty or too large for the format
     */
    public static function write(string $filename, string $profile): bool
    {
        $pieces = $profile === '' ? [] : str_split($profile, self::PIECE);
        if ($pieces === [] || \count($pieces) > 255) {
            return false;
        }

        $jpeg = @file_get_contents($filename);
        if (!\is_string($jpeg) || !str_starts_with($jpeg, "\xFF\xD8")) {
            return false;
        }

        // The segments in front of the image data, each as the bytes it is - without a
        // profile which is there already.
        $segments = [];
        $offset = 2;
        $size = \strlen($jpeg);
        while ($offset + 4 <= $size && $jpeg[$offset] === "\xFF") {
            $marker = \ord($jpeg[$offset + 1]);
            if ($marker === self::START_OF_SCAN || $marker === self::END_OF_IMAGE) {
                break;
            }
            if ($marker === 0xFF) {
                // a fill byte in front of a marker
                $offset++;
                continue;
            }
            if ($marker === 0x01 || ($marker >= 0xD0 && $marker <= 0xD8)) {
                $segments[] = [$marker, substr($jpeg, $offset, 2)];
                $offset += 2;
                continue;
            }

            $length = unpack('n', substr($jpeg, $offset + 2, 2))[1];
            if ($length < 2 || $offset + 2 + $length > $size) {
                return false;
            }

            $bytes = substr($jpeg, $offset, 2 + $length);
            $isProfile = $marker === self::APP2 && substr($bytes, 4, 12) === self::SIGNATURE;
            if (!$isProfile) {
                $segments[] = [$marker, $bytes];
            }
            $offset += 2 + $length;
        }

        // behind what a file starts with: the JFIF segment, the EXIF data, XMP
        $position = 0;
        while ($position < \count($segments) && ($segments[$position][0] === self::APP0 || $segments[$position][0] === self::APP1)) {
            $position++;
        }

        $written = '';
        foreach ($pieces as $index => $piece) {
            $written .= "\xFF" . \chr(self::APP2) . pack('n', 2 + 14 + \strlen($piece))
                . self::SIGNATURE . \chr($index + 1) . \chr(\count($pieces)) . $piece;
        }

        $head = implode('', array_column(\array_slice($segments, 0, $position), 1));
        $tail = implode('', array_column(\array_slice($segments, $position), 1));

        return file_put_contents($filename, "\xFF\xD8" . $head . $written . $tail . substr($jpeg, $offset)) !== false;
    }

    /**
     * The next segment in front of the image data: its marker and the length of its content.
     *
     * @param int $offset where the segment starts in the file; where its content starts afterwards
     * @return array{0: int, 1: int}|null null at the image data, at the end of the file or at something which is no segment
     */
    private static function nextSegment(FileBytes $file, int &$offset): ?array
    {
        if ($file->read($offset, 1) !== "\xFF") {
            return null;
        }
        $offset++;

        // any number of fill bytes may stand in front of a marker
        do {
            $byte = $file->read($offset, 1);
            $offset++;
        } while ($byte === "\xFF");

        if ($byte === '') {
            return null;
        }

        $marker = \ord($byte);
        if ($marker === self::START_OF_SCAN || $marker === self::END_OF_IMAGE) {
            return null;
        }
        if ($marker === 0x01 || ($marker >= 0xD0 && $marker <= 0xD8)) {
            // a marker which stands alone
            return [$marker, 0];
        }

        $length = $file->read($offset, 2);
        if (\strlen($length) !== 2) {
            return null;
        }
        $offset += 2;
        $length = unpack('n', $length)[1];

        return $length < 2 ? null : [$marker, $length - 2];
    }
}
