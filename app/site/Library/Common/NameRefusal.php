<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Common;

use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\File\FileName;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\FolderName;

defined('ABSPATH') || exit;

/**
 * Why a new folder or a new file is not taken under its name: the words File\FileName::refusal()
 * and Folder\FolderName::refusal() answer with, and the sentence said for each on both
 * platforms (documentation_internal/decisions/file-and-folder-names.md).
 *
 * The sentence of a word is the language key `COM_EVENTGALLERY_NAME_FOLDER_<WORD>` or
 * `COM_EVENTGALLERY_NAME_FILE_<WORD>`, so a new reason is a constant here and its key. Every
 * sentence says what to do - rename -, and the name which would do follows where one can be
 * made (NameProposal).
 */
final class NameRefusal
{
    /** The name is empty. */
    public const NONE = 'empty';

    /** The name is no text: its bytes are no UTF-8. No row can hold it. */
    public const ENCODING = 'encoding';

    /** The name holds a slash or a backslash: it would be a path. */
    public const SEPARATOR = 'separator';

    /** The name holds two dots in a row: the way up a folder, which every route takes out of a name. */
    public const DOTS = 'dots';

    /** The name holds a character which is no text: a control character, a line break, a null byte. */
    public const CONTROL = 'control';

    /** The name holds `<` or `>`: the request filter of Joomla takes a tag out of a name, so no route finds the file. */
    public const MARKUP = 'markup';

    /**
     * The name holds a character reference of HTML (`&amp;`, `&#39;`, `&#x27;`): the request
     * filter of Joomla decodes it, so the name a request carries is another one than the name
     * of the row. An ampersand which starts no reference (`Tom & Anna.jpg`) is a character
     * like any other.
     */
    public const ENTITY = 'entity';

    /** The name is longer than the column which holds it. */
    public const LENGTH = 'length';

    /**
     * The name holds a colon. The router of Joomla reads it back as a hyphen, and a disk of
     * Windows cannot hold such a name. The maintainer decided on 2026-10-13 that a colon has no
     * place in the name of a file or of a folder.
     */
    public const COLON = 'colon';

    /**
     * A folder name holds a square bracket. A shortcode of WordPress ends at one, so
     * `[eventgallery event="a[1]"]` could not name such an event (the maintainer, 2026-10-13).
     */
    public const BRACKET = 'bracket';

    /**
     * The name starts or ends with a blank - a tag in a text drops the blanks around a value,
     * and a disk of Windows drops one at the end -, and a folder name also with a dot: a disk of
     * Windows drops it at the end, and at the start it makes a hidden folder.
     */
    public const EDGE = 'edge';

    /** The language key of the sentence of a word, for a folder or for a file. */
    public static function key(string $why, bool $isAFolder): string
    {
        return 'COM_EVENTGALLERY_NAME_' . ($isAFolder ? 'FOLDER' : 'FILE') . '_' . strtoupper($why);
    }

    /**
     * What is said about a name which is refused: the sentence of its word, with the name which
     * would do where one can be made.
     */
    public static function sentence(string $why, string $name, bool $isAFolder): string
    {
        $translator = Container::translator();
        $proposal = NameProposal::for($name, $isAFolder);

        return $translator->t(self::key($why, $isAFolder), $isAFolder ? FolderName::LONGEST : FileName::LONGEST)
            . ($proposal !== null ? $translator->t('COM_EVENTGALLERY_NAME_WOULD_DO', $proposal) : '');
    }
}
