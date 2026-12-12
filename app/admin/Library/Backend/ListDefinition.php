<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Administrator\Library\Backend;

use Svenbluege\Component\Eventgallery\Site\Library\Common\Quoted;

defined('ABSPATH') || exit;

/**
 * What a list of the backend says about itself: its name, the names of its filters, the columns
 * it can be sorted by with the default column and direction, and its default page size. The
 * state of a list (ListState) takes from a request only what the definition names. A list in a
 * fixed order (the images of an event) has no columns. See
 * documentation_internal/architecture/component-backend.md, "Lists and toolbars".
 */
final class ListDefinition
{
    /** The page size of a list nobody chose one for. */
    public const DEFAULT_LIMIT = 20;

    /**
     * @param string   $name      the list, the plural view name: events, files
     * @param string[] $filters   the names of its filters, without the search
     * @param string[] $columns   the columns it can be sorted by; none for a list in a fixed order
     * @param string   $ordering  the column it is sorted by without a choice, one of $columns
     * @param string   $direction the direction of that sort, ASC or DESC
     * @param int      $limit     the page size without a choice; 0 is one page
     */
    public function __construct(
        public readonly string $name,
        public readonly array $filters,
        public readonly array $columns = [],
        public readonly string $ordering = '',
        public readonly string $direction = 'ASC',
        public readonly int $limit = self::DEFAULT_LIMIT
    ) {
        if (!preg_match('/^[a-z]+$/', $name)) {
            throw new \InvalidArgumentException('A list is named by its view in small letters, not ' . json_encode($name, Quoted::FLAGS) . '.');
        }
        if (\in_array('search', $filters, true)) {
            throw new \InvalidArgumentException('The search of a list is no filter of its definition.');
        }
        if ($columns !== [] && !\in_array($ordering, $columns, true)) {
            throw new \InvalidArgumentException('The default column of the list ' . json_encode($name, Quoted::FLAGS) . ' is none of its columns.');
        }
        if ($direction !== 'ASC' && $direction !== 'DESC') {
            throw new \InvalidArgumentException('A list is sorted ASC or DESC, not ' . json_encode($direction, Quoted::FLAGS) . '.');
        }
        if ($limit < 0) {
            throw new \InvalidArgumentException('The page size of a list is 0 or more.');
        }
    }

    /** Whether the list can be sorted: it has columns. */
    public function isSortable(): bool
    {
        return $this->columns !== [];
    }
}
