<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Common;

use Svenbluege\Component\Eventgallery\Site\Library\File\FileName;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\FolderName;

defined('ABSPATH') || exit;

/**
 * The name which would do for a name the rule refuses: what is said after the reason, on both
 * platforms. The sync renames nothing; it only proposes.
 */
final class NameProposal
{
    /**
     * The safe name of an upload (SafeName) of a refused name, where it is a name the rule
     * takes and another one than the name itself; null where none can be proposed - for a name
     * which is too long, for one which is no text, and where the letters of the name would be
     * lost (a name of another alphabet on a server without the extension intl, which would
     * propose "Mller.jpg" for "Müller.jpg").
     */
    public static function for(string $name, bool $isAFolder): ?string
    {
        $why = $isAFolder ? FolderName::refusal($name) : FileName::refusal($name);
        if ($why === NameRefusal::LENGTH || preg_match('//u', $name) !== 1) {
            return null;
        }
        if (preg_match('/^[\x20-\x7E]+$/', $name) !== 1 && !(\function_exists('transliterator_transliterate') && \function_exists('iconv'))) {
            return null;
        }

        $safe = $isAFolder ? SafeName::folder(SafeName::file($name)) : SafeName::file($name);
        $taken = $isAFolder ? FolderName::isOne($safe) : FileName::isOne($safe);

        return $safe !== '' && $safe !== $name && $taken ? $safe : null;
    }
}
