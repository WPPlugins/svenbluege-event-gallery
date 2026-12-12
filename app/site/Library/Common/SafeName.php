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
 * The name of a file or of a folder with everything removed which does not belong into one:
 * what stands between a name from outside - an upload, a row, a directory somebody made with
 * FTP - and a path on the disk.
 *
 * The rules are those of the Joomla Framework, Joomla\Filesystem\File::makeSafe() and
 * Joomla\Filesystem\Folder::makeSafe() (the same in Joomla 5, 6 and 7), written out here so
 * that the Library needs no platform for them. They are rules of security: nothing is
 * changed here without changing the test which holds them to Joomla's
 * (FilesWithoutPlatformTest in the Joomla suite, SafeNameTest in the core suite).
 */
final class SafeName
{
    /**
     * The name of a file - not a path: a slash is removed like every other character which is
     * no letter, digit, dot, underscore, hyphen or space.
     *
     * Where PHP has the extension intl, letters with accents and other alphabets are written
     * in Latin letters first (`Ärger.jpg` becomes `Arger.jpg`); without it they are removed
     * (`rger.jpg`). Then: two and more dots in a row go, every character which is not allowed
     * goes, a dot at the start goes, dots at the end go, and the spaces around the rest.
     *
     * @param string $name
     */
    public static function file($name): string
    {
        $name = (string) $name;

        if (\function_exists('transliterator_transliterate') && \function_exists('iconv')) {
            // iconv ignores what cannot be written in ASCII
            $name = (string) iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', (string) transliterator_transliterate('Any-Latin; Latin-ASCII', $name));
        }

        $name = (string) preg_replace(['#(\.){2,}#', '#[^A-Za-z0-9\.\_\- ]#', '#^\.#'], '', $name);

        return trim(rtrim($name, '.'));
    }

    /**
     * A name of a file with every inner extension made harmless, as WordPress does with
     * sanitize_file_name(): a part between the first and the last dot of 2 to 5 letters (and a
     * digit) which is no extension of COM_EVENTGALLERY_ALLOWED_FILE_EXTENSIONS gets an `_`.
     * `x.php.jpg` becomes `x.php_.jpg`, which Apache with `AddHandler` no longer runs as PHP;
     * `Anna.Ben.jpg` becomes `Anna.Ben_.jpg`; `a.jpg.jpg` and `IMG.2024.05.jpg` stay. A second
     * call changes nothing. The upload and the import ask this after file() for a new name.
     */
    public static function markInnerExtensions(string $name): string
    {
        $parts = explode('.', $name);
        $last = \count($parts) - 1;

        for ($i = 1; $i < $last; $i++) {
            if (preg_match('/^[a-z]{2,5}\d?$/i', $parts[$i]) === 1
                && !\in_array(strtolower($parts[$i]), COM_EVENTGALLERY_ALLOWED_FILE_EXTENSIONS, true)) {
                $parts[$i] .= '_';
            }
        }

        return implode('.', $parts);
    }

    /**
     * The path of a folder: letters, digits, the slash and the backslash, and the punctuation
     * a folder name may have; everything else is removed - a space and a letter with an
     * accent too. A caller compares the result with what it was given to tell whether a name
     * is safe.
     *
     * @param string $path
     */
    public static function folder($path): string
    {
        return (string) preg_replace('#[^A-Za-z0-9_\\\/\(\)\[\]\{\}\#\$\^\+\.\'~`!@&=;,-]#', '', (string) $path);
    }
}
