<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Database;

defined('ABSPATH') || exit;

/**
 * The state fields of a form - Published, the default, In the shop and the publishing window of
 * an event, the flags of an image - for a user without core.edit.state, to whom the lists offer
 * no state actions: a save leaves the state as it is, and a new record of such a user starts
 * unpublished. The models of the Joomla backend ask it (Model\StateFieldsTrait, which keeps the
 * form attributes of Joomla), and so do the form tasks of the WordPress plugin.
 * architecture/component-backend.md, "Tokens and permissions of the tasks".
 */
final class StateFields
{
    /**
     * The posted data without the state fields for a user who may not change the state - what
     * filter="unset" does on Joomla -; the data as they are for a user who may.
     *
     * @param array<string, mixed> $data
     * @param string[]             $fields the state fields of the form
     *
     * @return array<string, mixed>
     */
    public static function withoutState(array $data, array $fields, bool $mayEditState): array
    {
        return $mayEditState ? $data : array_diff_key($data, array_flip($fields));
    }

    /**
     * A new record (no id) of a user who may not change the state starts with the given flags at
     * 0: the save leaves them out, and a column may default to 1 (an event, an account) or to
     * NULL (a format, a format set). A stored record keeps its state.
     *
     * @param object   $row   the record before it is written: a table of Joomla, or a plain object
     * @param string[] $flags
     */
    public static function startsUnpublished(object $row, array $flags, bool $mayEditState): void
    {
        if (!empty($row->id) || $mayEditState) {
            return;
        }

        foreach ($flags as $flag) {
            $row->$flag = 0;
        }
    }
}
