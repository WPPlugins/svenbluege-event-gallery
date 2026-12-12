<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Administrator\Library\Backend;

use Svenbluege\Component\Eventgallery\Site\Library\Container;

defined('ABSPATH') || exit;

/**
 * What Clear Cache lists: the caches of the paths port (Port\PathsInterface::cacheFolders()) with
 * the number of their files and their size. The image cache is listed per folder - one per
 * event -, every other cache as a whole; the heading of the image cache carries the sum of its
 * folders. A cache the platform does not have is not in the
 * listing: Joomla has all five, the WordPress plugin the image cache only. The cache template
 * makes its groups and rows of the listing, and the model of the Joomla screen is a shell over
 * it. See documentation_internal/concepts/maintenance-screens.md, "Server side".
 */
final class CacheListing
{
    /**
     * The listing of the caches of the platform.
     *
     * @return array<string, mixed> `images` => [folder => entry], and per other cache of the
     *         platform (CacheApi::CACHES) its entry; an entry is count (files), size (formatted,
     *         what the screen prints) and bytes (what the screen sorts by)
     */
    public static function ofThePlatform(): array
    {
        return self::of(Container::paths()->cacheFolders());
    }

    /**
     * The listing of the caches given.
     *
     * @param array<string, string> $caches name => folder, as cacheFolders() names them
     *
     * @return array<string, mixed> see ofThePlatform()
     */
    public static function of(array $caches): array
    {
        $listing = [];
        $listing['images'] = isset($caches['images']) ? self::foldersBelow($caches['images']) : [];
        foreach (CacheApi::CACHES as $name) {
            if (isset($caches[$name])) {
                $listing[$name] = self::filesIn($caches[$name]);
            }
        }

        return $listing;
    }

    /**
     * The folders directly below a path, each with what filesIn() says of it.
     *
     * @return array<string|int, array{count: int, size: string, bytes: int}>
     */
    private static function foldersBelow(string $path): array
    {
        $result = [];
        if (!file_exists($path)) {
            return $result;
        }

        foreach ((array) scandir($path) as $value) {
            if (!in_array($value, ['.', '..'], true) && is_dir($path . DIRECTORY_SEPARATOR . $value)) {
                $result[$value] = self::filesIn($path . DIRECTORY_SEPARATOR . $value);
            }
        }

        return $result;
    }

    /**
     * The files directly in a folder: their number and their size. A folder in it is not counted.
     *
     * @return array{count: int, size: string, bytes: int}
     */
    private static function filesIn(string $path): array
    {
        $count = 0;
        $size = 0;

        if (!file_exists($path)) {
            return ['count' => 0, 'size' => self::formatted(0), 'bytes' => 0];
        }

        if (substr($path, -strlen(DIRECTORY_SEPARATOR)) !== DIRECTORY_SEPARATOR) {
            $path .= DIRECTORY_SEPARATOR;
        }

        foreach ((array) scandir($path) as $file) {
            if (!in_array($file, ['.', '..'], true) && !is_dir($path . $file)) {
                $count++;
                $size += (int) filesize($path . $file);
            }
        }

        // the formatted size is what the screen prints, the raw one is what it
        // sorts by - "9.80M" and "10.20M" compare the wrong way round as text
        return ['count' => $count, 'size' => self::formatted($size), 'bytes' => $size];
    }

    /** A size as the screen prints it: two decimals and the letter of the unit, 9.80M. */
    public static function formatted(int $bytes, int $decimals = 2): string
    {
        $units = 'BKMGTP';
        $factor = (int) floor((strlen((string) $bytes) - 1) / 3);

        return sprintf("%.{$decimals}f", $bytes / pow(1024, $factor)) . ($units[$factor] ?? '');
    }
}
