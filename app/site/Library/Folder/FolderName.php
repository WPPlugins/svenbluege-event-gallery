<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Folder;

use Svenbluege\Component\Eventgallery\Site\Library\Common\NameRefusal;
use Svenbluege\Component\Eventgallery\Site\Library\File\FileName;

defined('ABSPATH') || exit;

/**
 * The folder name of an event: the name of its folder below the image folder for a local
 * event, its prefix in the bucket for an event on S3, the internal name of an event on Flickr
 * or Google Photos - and the key every image row names its event by.
 *
 * The rule was a method of the event form of the Joomla backend (EventModel::isPlainFolderName(),
 * which asks here now). The sync asks it for every new directory, and the sync runs on a
 * platform without that form (documentation_internal/decisions/folder-sync.md).
 *
 * Two rules live here. isPlain() is the one of Joomla, unchanged: what the event form and the
 * sync of Joomla refuse outright. refusal() is the one of a platform which asks before it
 * makes an event of a directory (the sync of the WordPress plugin) and before it takes a part
 * of an address for the name of an event: the names Joomla holds and can show
 * (documentation_internal/decisions/file-and-folder-names.md). How a name
 * is written into the query of an address says Common\RouteHelper::folderInAQuery().
 */
final class FolderName
{
    /** How long a name may be, in characters: the column `folder` of the table of the events. */
    public const LONGEST = 125;

    /**
     * Why a name is no folder name of an event, or null for one which is: one of the words of
     * Common\NameRefusal - what File\FileName refuses, a square bracket, and a name which is not
     * plain (isPlain()) at its edges. So whatever isPlain() refuses is refused here as well, and
     * a caller asks this one rule.
     *
     * A folder name is the name of one directory in the folder of the images, the key of the
     * rows of its images and a part of every address of the event. So it is held to what the
     * name of a file is held to - one name, one line of text, nothing a request filter of
     * Joomla changes, nothing every route takes out of a name (`..`, a slash, a backslash) -
     * and to its edges. A blank inside, a round or curly bracket,
     * `+`, `&`, `#`, `%`, an umlaut and another script are parts of a name, and who writes a
     * name into an address, an attribute or a path encodes it for that place.
     *
     * Two names a table or a disk takes for one - other capitals, an accent written as one
     * character or as two - are not told apart here: who makes an event asks the table first.
     */
    public static function refusal(string $name): ?string
    {
        $wrong = FileName::refusal($name);
        if ($wrong !== null) {
            return $wrong;
        }
        if (strpbrk($name, '[]') !== false) {
            return NameRefusal::BRACKET;
        }

        // what is left of isPlain(): an empty name, a separator and a null byte are refused above
        return self::isPlain($name) ? null : NameRefusal::EDGE;
    }

    /** Whether a name is a folder name an event can have and a page can show. */
    public static function isOne(string $name): bool
    {
        return self::refusal($name) === null;
    }

    /**
     * Whether a folder name of an event is one plain folder name: not empty, no separator, no
     * null byte, no dot or space at its start or its end - so never "." or "..". Every source
     * keeps to it: the form refuses another name, and the sync makes no event of a directory
     * which has one.
     */
    public static function isPlain(string $name): bool
    {
        return $name !== '' && strpbrk($name, "/\\\0") === false && trim($name, '. ') === $name;
    }

    /**
     * The real path of the folder $name directly below $base, or null when there is none: the
     * guard of every change the application makes to the folder of an event as a whole - the
     * rename of a local folder, the delete of an event with its images. Null when the name is
     * not plain (isPlain()), when nothing of that name exists or it is no folder, when it is a
     * link - wherever it leads, also to a folder next to it -, and when its real path does not
     * lie directly below the real path of $base.
     *
     * @param string $base the folder of the images or of the thumbnails, with or without a
     *                     separator at its end
     */
    public static function directlyBelow(string $base, string $name): ?string
    {
        $real = realpath($base);
        if ($real === false || !self::isPlain($name)) {
            return null;
        }
        $named = $real . DIRECTORY_SEPARATOR . $name;
        if (is_link($named)) {
            return null;
        }
        $path = realpath($named);

        return $path !== false && is_dir($path) && dirname($path) === $real ? $path : null;
    }
}
