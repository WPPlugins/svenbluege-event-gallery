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
 * The name of a file as a part of the path of an address: `IMG_1.jpg` is written `IMG_1-jpg`.
 *
 * An address which ends in `.jpg` is taken for a static file by many web servers - an nginx
 * with a location for images answers it itself, with a 404, and the request never reaches
 * PHP. So the page of an image never carries the extension of its file behind a dot: the dot
 * becomes a hyphen on the way into the address and a dot again on the way back. The
 * extensions are those of the files Event Gallery shows (COM_EVENTGALLERY_ALLOWED_FILE_EXTENSIONS).
 *
 * Two pairs, because the first one cannot be changed:
 *
 * - encodeAsTheRouter() and decodeAsTheRouter() are what the router of the Joomla component
 *   (Service\Router) has always done, character for character, and the router calls them.
 *   Its pattern ends `|mp4$)`: the end of the name binds to the last extension only, so the
 *   others are replaced wherever they stand. `a.jpg.png` becomes `a-jpg-png`, and - the
 *   flaw of it - `my-jpg-shot.jpg` becomes `my-jpg-shot-jpg` and is read back as
 *   `my.jpg-shot.jpg`, a file which does not exist. Addresses of Joomla sites are public, so
 *   the pair stays as it is.
 * - encode() and decode() touch the extension at the end of the name and nothing else, and
 *   every name of a file Event Gallery shows comes back as it went in. A platform whose
 *   addresses are new takes these (the WordPress plugin).
 *
 * For a usual name - one dot, in front of the extension - both pairs write the same.
 *
 * The class escapes nothing: what it returns is a name, and whoever writes it into an
 * address encodes it for one.
 */
final class FileNameInAddress
{
    /**
     * The name of a file for an address: the dot of its extension as a hyphen. A name
     * without one of the extensions comes back as it is.
     */
    public static function encode(string $fileName): string
    {
        return (string) preg_replace('/\.(' . self::extensions() . ')$/i', '-\\1', $fileName);
    }

    /**
     * The name of the file an address names: the hyphen in front of the extension at its end
     * as a dot. What does not end in one of the extensions comes back as it is.
     */
    public static function decode(string $segment): string
    {
        return (string) preg_replace('/-(' . self::extensions() . ')$/i', '.\\1', $segment);
    }

    /**
     * encode() as the router of Joomla writes it: `.jpg`, `.gif`, `.png`, `.jpeg` and `.webp`
     * wherever they stand in the name, `.mp4` at its end.
     */
    public static function encodeAsTheRouter(string $fileName): string
    {
        return (string) preg_replace('/\.(' . self::extensions() . '$)/i', '-\\1', $fileName);
    }

    /**
     * decode() as the router of Joomla reads it: `-jpg`, `-gif`, `-png`, `-jpeg` and `-webp`
     * wherever they stand in the segment, `-mp4` at its end.
     */
    public static function decodeAsTheRouter(string $segment): string
    {
        return (string) preg_replace('/-(' . self::extensions() . '$)/i', '.\\1', $segment);
    }

    /** The extensions as the alternatives of a pattern: jpg|gif|png|jpeg|webp|mp4. */
    private static function extensions(): string
    {
        return implode('|', array_map(static fn ($extension): string => preg_quote((string) $extension, '/'), COM_EVENTGALLERY_ALLOWED_FILE_EXTENSIONS));
    }
}
