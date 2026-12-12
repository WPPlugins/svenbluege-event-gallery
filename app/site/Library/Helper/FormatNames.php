<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Helper;

use Svenbluege\Component\Eventgallery\Site\Library\ImageTypeGroup;

defined('ABSPATH') || exit;

/**
 * The names of the format family as the screens of the backend show them, on every platform:
 * the lists, the select of the group of a format (Form\ImagetypegroupsField) and the editor of a
 * format set (concepts/format-screens.md).
 */
final class FormatNames
{
    /** The name a list shows for a group: its display name, or the internal name when it has none. */
    public static function groupName(ImageTypeGroup $group): string
    {
        $displayName = trim((string) $group->getDisplayName());

        return $displayName !== '' ? $displayName : (string) $group->getName();
    }
}
