<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Data;

use Svenbluege\Component\Eventgallery\Site\Library\Container;

defined('ABSPATH') || exit;

/**
 * Reads what the camera wrote down about an image from the image file, when the image is
 * uploaded or synchronised (File\LocalFile::updateMetadata()). The values it finds are an
 * Exif.
 *
 * Until the read path of the WordPress edition these methods were static methods of Exif
 * itself. Exif is loaded for every image a page shows, and the plugin of WordPress took it
 * with the classes which read an event; the reader came with the sync
 * (documentation_internal/decisions/names-without-platform.md,
 * decisions/folder-sync.md). Until then it handed the EXIF data of a WebP
 * file to PHP through a stream in memory - fopen(), fwrite(), fclose(), three calls the
 * scanner of WordPress.org reports. Now they pass through a file in the temporary folder of
 * the platform, which is gone when the data are read.
 */
class ExifReader
{
    /**
     * Reads the data of the camera from an image file.
     *
     * JPEG and TIFF files are read by PHP (exif_read_data()). A WebP file carries the same
     * structure in a chunk of its own, which WebpExif finds; from there on it goes the same
     * way, so every format gets the same values.
     *
     * @param string $filename the path of the image
     * @return Exif
     */
    public static function extract($filename) {

        $exif = new Exif();

        $exifData = self::read($filename);

        if (isset($exifData["IFD0"])) {
            if (isset($exifData["IFD0"]["Model"])) {
                $exif->model = $exifData["IFD0"]["Model"];
            }

            if (isset($exifData['IFD0']['Orientation'])) {
                $exif->orientation = $exifData['IFD0']['Orientation'];
            }
        }

        if (isset($exifData["EXIF"])) {
            if (isset($exifData["EXIF"]["ExposureTime"])) {
                $exif->exposuretime = self::exif_format_exposure($exifData["EXIF"]["ExposureTime"]);
            }

            if(isset($exifData["EXIF"]["ISOSpeedRatings"])) {
                $data = $exifData["EXIF"]["ISOSpeedRatings"];
                if (is_array($data)) {
                    $exif->iso = $exifData["EXIF"]["ISOSpeedRatings"][0];
                } else {
                    $exif->iso = $exifData["EXIF"]["ISOSpeedRatings"];
                }
            }

            if (isset($exifData["EXIF"]["FocalLength"])) {
                $focal_length = $exifData["EXIF"]["FocalLength"];
                $exif->focallength = sprintf('%.01f', self::exif_get_float($focal_length));
            }

            if (isset($exifData["EXIF"]["FocalLengthIn35mmFilm"])) {
                $focal_length = $exifData["EXIF"]["FocalLengthIn35mmFilm"];
                $exif->focallength35mm = sprintf('%.01f', self::exif_get_float($focal_length));
            }

            if (isset($exifData["EXIF"]["DateTimeOriginal"])) {
                $creation_date = $exifData["EXIF"]["DateTimeOriginal"];
                if (!empty($creation_date)) {
                    $creation_date = str_replace(':', '', $creation_date);
                    $creation_date = str_replace(' ', '', $creation_date);
                    $exif->creation_date = $creation_date;
                }
            }
        }

        if (isset($exifData["COMPUTED"]["ApertureFNumber"])) {
            $exif->fstop = str_replace('f/','', $exifData["COMPUTED"]["ApertureFNumber"]);
        }

        if ($exif->orientation == 6 || $exif->orientation == 8) {
            $exif->has90DegreeRotation = true;
        }

        return $exif;
    }

    /**
     * The EXIF data of a file, in the sections exif_read_data() returns them.
     *
     * @param string $filename the path of the image
     * @return array an empty array for a file without EXIF data, or of a format which has none
     */
    private static function read($filename) {
        if (!function_exists('exif_read_data')) {
            return [];
        }

        if (strtolower(pathinfo($filename, PATHINFO_EXTENSION)) !== 'webp') {
            $exifData = @exif_read_data($filename, 0, true);

            return is_array($exifData) ? $exifData : [];
        }

        $tiff = WebpExif::tiff($filename);
        if ($tiff === null) {
            return [];
        }

        // exif_read_data() reads a TIFF structure from a file: one of its own in the temporary
        // folder of the platform, written, read and deleted here
        $temporary = tempnam(Container::paths()->temporary(), 'eg');
        if ($temporary === false) {
            return [];
        }

        try {
            $exifData = file_put_contents($temporary, $tiff) === false ? [] : @exif_read_data($temporary, null, true);
        } finally {
            Container::disk()->delete($temporary);
        }

        return is_array($exifData) ? $exifData : [];
    }

    private static function exif_get_float($value) {
        $pos = strpos($value, '/');
        if ($pos === false) return (float) $value;
        $a = (float) substr($value, 0, $pos);
        $b = (float) substr($value, $pos+1);
        return ($b == 0) ? ($a) : ($a / $b);
    }

    /**
     * The exposure time as the site shows it: "1/250" for a part of a second, "2" for seconds.
     * The number is cut, not rounded - 20025/1000000 is "1/49" -, as the format of the EXIF
     * library cut it (its `%d`) until the library went on 2026-10-11: the rows of the images
     * hold these values, and ExifTest holds the reader to them.
     */
    private static function exif_format_exposure($value) {
        $v = explode('/', $value);
        try {
            if (count($v) == 2) {
                if ($v[0] / $v[1] < 1) {
                    return sprintf('1/%d', (int) ($v[1] / $v[0]));
                } else {
                    return sprintf('%d', (int) ($v[0] / $v[1]));
                }
            }
        } catch (\DivisionByZeroError $e) {
            $value = 0;
        }
        return $value;
    }


    /**
     * Converts a float into a fraction if the float is smaller than 1.
     *
     * @param $n
     * @param $tolerance
     * @return mixed|string
     */
    static function float2rat($n, $tolerance = 1.e-4) {
        $n = (float)$n;

        if ($n>=1 || $n<=0) {
            return $n;
        }
        $h1=1; $h2=0;
        $k1=0; $k2=1;
        $b = 1/$n;
        do {
            $b = 1/$b;
            $a = floor($b);
            $aux = $h1; $h1 = $a*$h1+$h2; $h2 = $aux;
            $aux = $k1; $k1 = $a*$k1+$k2; $k2 = $aux;
            $b = $b-$a;
        } while (abs($n-$h1/$k1) > $n*$tolerance);

        return "$h1/$k1";
    }
}
