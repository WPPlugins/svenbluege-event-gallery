<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Design;

defined('ABSPATH') || exit;

/**
 * The arithmetic of colours the derivation needs, on colours written #rrggbb: a mix of two,
 * a colour from hue, saturation and lightness, and the contrast of two after WCAG 2.
 */
final class Colour
{
    public static function isHex(string $value): bool
    {
        return preg_match('/^#[0-9a-f]{6}$/i', $value) === 1;
    }

    /** @return int[] red, green, blue */
    private static function channels(string $hex): array
    {
        return [hexdec(substr($hex, 1, 2)), hexdec(substr($hex, 3, 2)), hexdec(substr($hex, 5, 2))];
    }

    /** @param float[] $channels */
    private static function hex(array $channels): string
    {
        return '#' . implode('', array_map(
            static fn(float $c): string => str_pad(dechex((int) round(max(0, min(255, $c)))), 2, '0', STR_PAD_LEFT),
            $channels
        ));
    }

    /** $a moved towards $b by $share (0: $a, 1: $b), channel by channel. */
    public static function mix(string $a, string $b, float $share): string
    {
        $from = self::channels($a);
        $to = self::channels($b);

        return self::hex(array_map(static fn(int $f, int $t): float => $f + ($t - $f) * $share, $from, $to));
    }

    /** A colour from hue (degrees), saturation and lightness (both 0 to 100). */
    public static function hsl(float $hue, float $saturation, float $lightness): string
    {
        $s = $saturation / 100;
        $l = $lightness / 100;
        $a = $s * min($l, 1 - $l);
        $channel = static function (int $n) use ($hue, $l, $a): float {
            $k = fmod($n + $hue / 30, 12);

            return 255 * ($l - $a * max(-1, min($k - 3, 9 - $k, 1)));
        };

        return self::hex([$channel(0), $channel(8), $channel(4)]);
    }

    public static function luminance(string $hex): float
    {
        $linear = array_map(static function (int $c): float {
            $c /= 255;

            return $c <= .03928 ? $c / 12.92 : (($c + .055) / 1.055) ** 2.4;
        }, self::channels($hex));

        return .2126 * $linear[0] + .7152 * $linear[1] + .0722 * $linear[2];
    }

    public static function contrast(string $a, string $b): float
    {
        $la = self::luminance($a);
        $lb = self::luminance($b);

        return (max($la, $lb) + .05) / (min($la, $lb) + .05);
    }
}
