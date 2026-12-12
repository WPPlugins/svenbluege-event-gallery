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
 * Reads the EXIF APP1 segment of a JPEG file, adapts it for thumbnails (upright orientation,
 * no embedded camera thumbnail), and writes it into thumbnail JPEG files.
 *
 * Replaces the external PEL library.
 */
final class JpegExif
{
    private const SIGNATURE = "Exif\0\0";
    private const TAG_ORIENTATION = 0x0112;
    private const TAG_EXIF_IFD = 0x8769;
    private const TAG_GPS_IFD = 0x8825;

    private const APP0 = 0xE0;
    private const APP1 = 0xE1;
    private const START_OF_SCAN = 0xDA;
    private const END_OF_IMAGE = 0xD9;

    /**
     * Reads the EXIF APP1 payload from a JPEG file without decoding the whole image: only
     * the heads of the segments and the payload are read (FileBytes).
     *
     * @param string $filename
     * @return string|null the APP1 payload starting with "Exif\0\0", or null if none
     */
    public static function read(string $filename): ?string
    {
        if ($filename === '' || !is_file($filename)) {
            return null;
        }

        $file = new FileBytes($filename);
        if ($file->read(0, 2) !== "\xFF\xD8") {
            return null;
        }

        $offset = 2;

        while (($segment = self::nextSegment($file, $offset)) !== null) {
            [$marker, $length] = $segment;

            if ($marker !== self::APP1 || $length < 6) {
                $offset += $length;
                continue;
            }

            $head = $file->read($offset, 6);
            if ($head !== self::SIGNATURE) {
                // an APP1 segment of something else, XMP for one
                $offset += $length;
                continue;
            }

            $data = $file->read($offset + 6, $length - 6);
            if (\strlen($data) !== $length - 6) {
                return null;
            }

            return $head . $data;
        }

        return null;
    }

    /**
     * Reads the orientation tag (1-8) from the EXIF payload or JPEG file.
     *
     * @param string $filenameOrPayload
     * @return int|null null if not found or no EXIF
     */
    public static function readOrientation(string $filenameOrPayload): ?int
    {
        $payload = str_starts_with($filenameOrPayload, self::SIGNATURE)
            ? $filenameOrPayload
            : self::read($filenameOrPayload);

        if ($payload === null || \strlen($payload) < 14) {
            return null;
        }

        $endian = substr($payload, 6, 2);
        if ($endian === 'II') {
            $u16 = 'v';
            $u32 = 'V';
        } elseif ($endian === 'MM') {
            $u16 = 'n';
            $u32 = 'N';
        } else {
            return null;
        }

        $magic = unpack($u16, substr($payload, 8, 2))[1];
        if ($magic !== 42) {
            return null;
        }

        $ifd0Offset = unpack($u32, substr($payload, 10, 4))[1];
        $ifd0Pos = 6 + $ifd0Offset;
        if ($ifd0Pos + 2 > \strlen($payload)) {
            return null;
        }

        $count = unpack($u16, substr($payload, $ifd0Pos, 2))[1];
        if ($ifd0Pos + 2 + $count * 12 > \strlen($payload)) {
            return null;
        }

        for ($i = 0; $i < $count; $i++) {
            $entryPos = $ifd0Pos + 2 + $i * 12;
            $tag = unpack($u16, substr($payload, $entryPos, 2))[1];
            if ($tag === self::TAG_ORIENTATION) {
                $val = unpack($u16, substr($payload, $entryPos + 8, 2))[1];
                return $val >= 1 && $val <= 8 ? $val : 1;
            }
        }

        return null;
    }

    /**
     * Prepares an EXIF APP1 payload for a thumbnail:
     * - sets the Orientation tag to the desired value (default 1: normal / upright)
     * - unlinks IFD1 (sets next IFD offset to 0) to strip the embedded camera thumbnail
     * - safely truncates unused trailing thumbnail data when IFD1 is beyond IFD0 data
     *
     * @param string $app1Payload
     * @param int|null $orientation desired orientation (1-8), or null to keep original
     * @return string
     */
    public static function prepareThumbnailExif(string $app1Payload, ?int $orientation = 1): string
    {
        if (\strlen($app1Payload) < 14 || !str_starts_with($app1Payload, self::SIGNATURE)) {
            return $app1Payload;
        }

        $endian = substr($app1Payload, 6, 2);
        if ($endian === 'II') {
            $u16 = 'v';
            $u32 = 'V';
        } elseif ($endian === 'MM') {
            $u16 = 'n';
            $u32 = 'N';
        } else {
            return $app1Payload;
        }

        $magic = unpack($u16, substr($app1Payload, 8, 2))[1];
        if ($magic !== 42) {
            return $app1Payload;
        }

        $ifd0Offset = unpack($u32, substr($app1Payload, 10, 4))[1];
        $ifd0Pos = 6 + $ifd0Offset;
        if ($ifd0Pos + 2 > \strlen($app1Payload)) {
            return $app1Payload;
        }

        $count = unpack($u16, substr($app1Payload, $ifd0Pos, 2))[1];
        $entriesEnd = $ifd0Pos + 2 + $count * 12;
        if ($entriesEnd + 4 > \strlen($app1Payload)) {
            return $app1Payload;
        }

        // 1. Update Orientation tag if requested
        if ($orientation !== null && $orientation >= 1 && $orientation <= 8) {
            $valBytes = pack($u16, $orientation);
            for ($i = 0; $i < $count; $i++) {
                $entryPos = $ifd0Pos + 2 + $i * 12;
                $tag = unpack($u16, substr($app1Payload, $entryPos, 2))[1];
                if ($tag === self::TAG_ORIENTATION) {
                    $app1Payload = substr_replace($app1Payload, $valBytes, $entryPos + 8, 2);
                    break;
                }
            }
        }

        // 2. Unlink IFD1 (strip embedded preview thumbnail)
        $ifd1Offset = unpack($u32, substr($app1Payload, $entriesEnd, 4))[1];
        $app1Payload = substr_replace($app1Payload, "\x00\x00\x00\x00", $entriesEnd, 4);

        // 3. Truncate trailing thumbnail bytes if IFD1 offset is at/after IFD0 and no IFD0 tag points past it
        if ($ifd1Offset > $ifd0Offset && (6 + $ifd1Offset) < \strlen($app1Payload)) {
            $maxOffset = self::maxReferencedOffset($app1Payload, $ifd0Pos, $count, $u16, $u32);
            if ($maxOffset <= $ifd1Offset) {
                $app1Payload = substr($app1Payload, 0, 6 + $ifd1Offset);
            }
        }

        return $app1Payload;
    }

    /**
     * Injects an EXIF APP1 payload into a JPEG file, replacing any existing EXIF APP1 segment.
     * The segment is written directly behind APP0 (JFIF) if present, or behind SOI.
     *
     * @param string $filename
     * @param string $app1Payload
     * @return bool
     */
    public static function write(string $filename, string $app1Payload): bool
    {
        if ($filename === '' || !is_file($filename) || \strlen($app1Payload) > 65533 || !str_starts_with($app1Payload, self::SIGNATURE)) {
            return false;
        }

        $jpeg = @file_get_contents($filename);
        if (!\is_string($jpeg) || !str_starts_with($jpeg, "\xFF\xD8")) {
            return false;
        }

        $segments = [];
        $offset = 2;
        $size = \strlen($jpeg);
        while ($offset + 4 <= $size && $jpeg[$offset] === "\xFF") {
            $marker = \ord($jpeg[$offset + 1]);
            if ($marker === self::START_OF_SCAN || $marker === self::END_OF_IMAGE) {
                break;
            }
            if ($marker === 0xFF) {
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
            $isExif = $marker === self::APP1 && substr($bytes, 4, 6) === self::SIGNATURE;
            if (!$isExif) {
                $segments[] = [$marker, $bytes];
            }
            $offset += 2 + $length;
        }

        $position = 0;
        if ($position < \count($segments) && $segments[$position][0] === self::APP0) {
            $position++;
        }

        $written = "\xFF\xE1" . pack('n', 2 + \strlen($app1Payload)) . $app1Payload;

        $head = implode('', array_column(\array_slice($segments, 0, $position), 1));
        $tail = implode('', array_column(\array_slice($segments, $position), 1));

        return file_put_contents($filename, "\xFF\xD8" . $head . $written . $tail . substr($jpeg, $offset)) !== false;
    }

    private static function maxReferencedOffset(string $payload, int $ifdPos, int $count, string $u16, string $u32): int
    {
        $max = ($ifdPos - 6) + 2 + $count * 12 + 4;
        $subIfds = [];
        $typeSizes = [1 => 1, 2 => 1, 3 => 2, 4 => 4, 5 => 8, 7 => 1, 9 => 4, 10 => 8];

        for ($i = 0; $i < $count; $i++) {
            $entryPos = $ifdPos + 2 + $i * 12;
            $tag = unpack($u16, substr($payload, $entryPos, 2))[1];
            $type = unpack($u16, substr($payload, $entryPos + 2, 2))[1];
            $cnt = unpack($u32, substr($payload, $entryPos + 4, 4))[1];
            $offset = unpack($u32, substr($payload, $entryPos + 8, 4))[1];

            if ($tag === self::TAG_EXIF_IFD || $tag === self::TAG_GPS_IFD) {
                $subIfds[] = $offset;
            }

            $size = ($typeSizes[$type] ?? 1) * $cnt;
            if ($size > 4) {
                $end = $offset + $size;
                if ($end > $max) {
                    $max = $end;
                }
            }
        }

        foreach ($subIfds as $subOffset) {
            $subPos = 6 + $subOffset;
            if ($subPos + 2 > \strlen($payload)) {
                continue;
            }
            $subCount = unpack($u16, substr($payload, $subPos, 2))[1];
            if ($subPos + 2 + $subCount * 12 > \strlen($payload)) {
                continue;
            }
            $subEnd = $subOffset + 2 + $subCount * 12 + 4;
            if ($subEnd > $max) {
                $max = $subEnd;
            }
            for ($j = 0; $j < $subCount; $j++) {
                $subEntryPos = $subPos + 2 + $j * 12;
                $type = unpack($u16, substr($payload, $subEntryPos + 2, 2))[1];
                $cnt = unpack($u32, substr($payload, $subEntryPos + 4, 4))[1];
                $offset = unpack($u32, substr($payload, $subEntryPos + 8, 4))[1];
                $size = ($typeSizes[$type] ?? 1) * $cnt;
                if ($size > 4) {
                    $end = $offset + $size;
                    if ($end > $max) {
                        $max = $end;
                    }
                }
            }
        }

        return $max;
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
