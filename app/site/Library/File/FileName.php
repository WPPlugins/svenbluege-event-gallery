<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\File;

use Svenbluege\Component\Eventgallery\Site\Library\Common\NameRefusal;

defined('ABSPATH') || exit;

/**
 * The name of a file of an event: the name the file has in the folder of its event, and the
 * key its row names it by - never a path.
 *
 * The sync of Joomla gives every file of a folder a row under the name it has, so the rows of
 * a site hold names with blanks, commas, brackets, umlauts and every other character a disk
 * takes. This class says which of those names are names of a file an event can show, for a
 * platform which asks before it writes a row (the sync of the WordPress plugin,
 * documentation_internal/decisions/file-and-folder-names.md): the names Joomla
 * gives a row and can show - a thumbnail and the page of the image answer there.
 *
 * A name is refused for what would make it something else than one name of one file in one
 * folder, and for nothing else: no character is refused for being unusual. Whoever writes a
 * name into an address, an attribute or a file name encodes it for that place - the name
 * itself is kept as it is.
 */
final class FileName
{
    /** How long a name may be, in characters: the column `file` of the table of the files. */
    public const LONGEST = 125;

    /**
     * Why a name is no name of a file of an event: one of the words of Common\NameRefusal, or
     * null for a name which is one.
     *
     * In the order in which the answer is safe to give: a name which is no text is asked
     * nothing else.
     */
    public static function refusal(string $name): ?string
    {
        if ($name === '') {
            return NameRefusal::NONE;
        }
        if (preg_match('//u', $name) !== 1) {
            return NameRefusal::ENCODING;
        }
        if (strpbrk($name, '/\\') !== false) {
            return NameRefusal::SEPARATOR;
        }
        if (str_contains($name, '..') || $name === '.') {
            return NameRefusal::DOTS;
        }
        // the control characters of ASCII and of Latin-1, and the two characters of Unicode
        // which end a line: a name is one line
        if (preg_match('/[\p{Cc}\x{2028}\x{2029}]/u', $name) === 1) {
            return NameRefusal::CONTROL;
        }
        if (strpbrk($name, '<>') !== false) {
            return NameRefusal::MARKUP;
        }
        if (self::holdsAnEntity($name)) {
            return NameRefusal::ENTITY;
        }
        if (self::length($name) > self::LONGEST) {
            return NameRefusal::LENGTH;
        }
        if (str_contains($name, ':')) {
            return NameRefusal::COLON;
        }
        if (trim($name, ' ') !== $name) {
            return NameRefusal::EDGE;
        }

        return null;
    }

    /**
     * Whether a text holds a character reference the request filter of Joomla decodes: what
     * its filter for a line of text does first (`html_entity_decode()` with both kinds of
     * quote, UTF-8) changes the text. A named reference, a decimal and a hexadecimal one,
     * each with its semicolon; `&amp` without one, `&;` and `&unknown;` are no references.
     */
    public static function holdsAnEntity(string $text): bool
    {
        return str_contains($text, '&') && html_entity_decode($text, ENT_QUOTES, 'UTF-8') !== $text;
    }

    /**
     * Whether a part of a name before its last extension is an extension a web server can run:
     * Apache with `AddHandler` runs `x.php.jpg` as PHP. The last extension is not asked here -
     * the list of endings of the caller says what it may be.
     */
    public static function hasScriptPart(string $name): bool
    {
        return preg_match('/\.(php\d?|pht|phtml|phar|shtml|cgi)\./i', $name) === 1;
    }

    /** Whether a name is the name of a file an event can show. */
    public static function isOne(string $name): bool
    {
        return self::refusal($name) === null;
    }

    /**
     * The length of a name as the column counts it: in characters, not in bytes - `Müller.jpg`
     * is ten long.
     */
    public static function length(string $name): int
    {
        return (int) preg_match_all('/./us', $name);
    }
}
