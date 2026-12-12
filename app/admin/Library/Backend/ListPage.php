<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Administrator\Library\Backend;

defined('ABSPATH') || exit;

/**
 * The page of a list the backend shows: how many rows there are, which row the page starts with
 * and how many it shows - the numbers of the pager. A start behind the last row is the last page,
 * as Joomla's list model moves it there; a page size of 0 is one page with every row. The pages
 * and the rows are counted from 1, the start of a page from 0. See
 * documentation_internal/architecture/component-backend.md, "Lists and toolbars".
 */
final class ListPage
{
    private readonly int $total;

    private readonly int $limit;

    private readonly int $start;

    /**
     * @param int $total the rows of the whole list
     * @param int $start the first row of the page, counted from 0
     * @param int $limit the page size; 0 is one page
     */
    public function __construct(int $total, int $start, int $limit)
    {
        $this->total = max(0, $total);
        $this->limit = max(0, $limit);
        $start = max(0, $start);
        if ($this->limit === 0) {
            $start = 0;
        } elseif ($start >= $this->total) {
            $start = ($this->pages() - 1) * $this->limit;
        }
        $this->start = $this->limit > 0 ? intdiv($start, $this->limit) * $this->limit : 0;
    }

    /**
     * The first row of the page which shows a row, counted from 1 (a position of the list): what a
     * list shows after a row moved to that position.
     */
    public static function startOfRow(int $row, int $limit): int
    {
        return $limit > 0 ? intdiv(max(0, $row - 1), $limit) * $limit : 0;
    }

    public function total(): int
    {
        return $this->total;
    }

    public function limit(): int
    {
        return $this->limit;
    }

    /** The first row of the page, counted from 0. */
    public function start(): int
    {
        return $this->start;
    }

    /** The number of pages; 1 for a list on one page and for an empty list. */
    public function pages(): int
    {
        return $this->limit > 0 ? max(1, intdiv($this->total + $this->limit - 1, $this->limit)) : 1;
    }

    /** The page shown, counted from 1. */
    public function current(): int
    {
        return $this->limit > 0 ? intdiv($this->start, $this->limit) + 1 : 1;
    }

    /** The first row of a page, counted from 0; a page outside the list is its first or last page. */
    public function startOf(int $page): int
    {
        return (min(max(1, $page), $this->pages()) - 1) * $this->limit;
    }

    /** The first row the page shows, counted from 1; 0 for an empty list. */
    public function first(): int
    {
        return $this->total > 0 ? $this->start + 1 : 0;
    }

    /** The last row the page shows, counted from 1; 0 for an empty list. */
    public function last(): int
    {
        return $this->limit > 0 ? min($this->total, $this->start + $this->limit) : $this->total;
    }
}
