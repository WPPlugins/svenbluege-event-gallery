<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Database;

use Svenbluege\Component\Eventgallery\Site\Library\Container;

defined('ABSPATH') || exit;

/**
 * The delete of records which other records use (an account which events use): a row which
 * others use is never deleted. It is kept, with one sentence per kept row which names it and how
 * many records use it, and the other rows are deleted. Without the row, the records which use it
 * would lose what it gives them without a hint why, and it could not come back with the same id.
 * The models of the Joomla backend ask it (Model\AccountDeleteTrait); the WordPress plugin shows
 * the sentences as the notices of its list. concepts/backend-design.md, "Small lists".
 */
final class KeptDelete
{
    /**
     * The ids to delete and the sentences of the rows which are kept, both in the order of the ids.
     * The sentences come from the translator port.
     *
     * @param int[]           $ids     the checked rows
     * @param array<int, int> $inUse   how many records use a row, by its id; a row which is not
     *                                 named is used by none
     * @param callable        $nameOf  fn (int $id): string - the name of a kept row
     * @param string          $keptKey the language key of the sentence of a kept row: a plural with
     *                                 the number of users and the name
     *
     * @return array{0: int[], 1: string[]}
     */
    public static function split(array $ids, array $inUse, callable $nameOf, string $keptKey): array
    {
        $translator = Container::translator();
        $delete = [];
        $sentences = [];
        foreach ($ids as $id) {
            $users = (int) ($inUse[$id] ?? 0);
            if ($users > 0) {
                $sentences[] = $translator->plural($keptKey, $users, (string) $nameOf($id));
                continue;
            }
            $delete[] = $id;
        }

        return [$delete, $sentences];
    }
}
