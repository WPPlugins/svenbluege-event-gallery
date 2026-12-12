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
 * The state of a list of the backend: the search, the filters, the sort and the page. A platform
 * reads the request (Joomla's ListModel its user state, the WordPress plugin the address) and
 * hands the values over as plain arrays; this class keeps only what the definition of the list
 * names, so no request value reaches a statement which the list does not know:
 *
 * - `filter[search]`: a text; `filter[<name>]`: only a filter of the definition, only a scalar,
 *   kept as text. An unknown name and an array are dropped.
 * - `list[fullordering]` ("f.ordering DESC"): the column must be one of the definition, else it
 *   is the default column; the direction is ASC or DESC in any case, else the default direction.
 *   A list without columns has no sort.
 * - `limitstart`: a whole number of 0 or more, put on the first row of its page; the page size
 *   is the caller's (0 or more, 0 is one page), the default of the definition without one.
 *
 * The state names the words of its address again (words()), with a change for a link: another
 * column (withSort()) or another page (withStart()). See
 * documentation_internal/architecture/component-backend.md, "Lists and toolbars".
 */
final class ListState
{
    /**
     * @param array<string, string> $filters the filters which are set, by the order of the definition
     */
    private function __construct(
        private readonly ListDefinition $definition,
        private readonly string $search,
        private readonly array $filters,
        private readonly string $ordering,
        private readonly string $direction,
        private readonly int $start,
        private readonly int $limit
    ) {
    }

    /**
     * The state of the words of a request, as the address of a list carries them.
     *
     * @param array<string, mixed> $words `filter` (search and filters), `list` (`fullordering`)
     *                                    and `limitstart`, as the request has them
     * @param int|null             $limit the page size; null for the default of the definition
     */
    public static function fromRequest(ListDefinition $definition, array $words, ?int $limit = null): self
    {
        $filter = \is_array($words['filter'] ?? null) ? $words['filter'] : [];
        $list = \is_array($words['list'] ?? null) ? $words['list'] : [];

        $ordering = null;
        $direction = null;
        $full = self::text($list['fullordering'] ?? null);
        if ($full !== '') {
            $space = strrpos($full, ' ');
            $ordering = $space === false ? $full : substr($full, 0, $space);
            $direction = $space === false ? '' : substr($full, $space + 1);
        }

        return self::of($definition, $filter, $ordering, $direction, $words['limitstart'] ?? 0, $limit);
    }

    /**
     * The state of values a platform kept for the list (Joomla's user state of the model).
     *
     * @param array<string, mixed> $filters   the search and the filters, by name
     * @param string|null          $ordering  the column; null or an unknown one is the default
     * @param string|null          $direction ASC or DESC in any case; anything else is the default
     * @param mixed                $start     the first row, counted from 0
     * @param int|null             $limit     the page size; null for the default of the definition
     */
    public static function of(ListDefinition $definition, array $filters = [], ?string $ordering = null, ?string $direction = null, mixed $start = 0, ?int $limit = null): self
    {
        $kept = [];
        foreach ($definition->filters as $name) {
            $value = self::text($filters[$name] ?? null);
            if ($value !== '') {
                $kept[$name] = $value;
            }
        }

        $column = '';
        $dirn = '';
        if ($definition->isSortable()) {
            $column = \in_array($ordering, $definition->columns, true) ? (string) $ordering : $definition->ordering;
            $dirn = strtoupper((string) $direction);
            if ($dirn !== 'ASC' && $dirn !== 'DESC') {
                $dirn = $definition->direction;
            }
        }

        $limit = max(0, $limit ?? $definition->limit);
        $start = is_numeric($start) ? max(0, (int) $start) : 0;
        // the first row of its page, as Joomla's list model puts it
        $start = $limit > 0 ? intdiv($start, $limit) * $limit : 0;

        return new self($definition, self::text($filters['search'] ?? null), $kept, $column, $dirn, $start, $limit);
    }

    /** A scalar of a request as text; anything else is no value. */
    private static function text(mixed $value): string
    {
        if (\is_bool($value)) {
            return $value ? '1' : '';
        }

        return \is_scalar($value) ? (string) $value : '';
    }

    public function definition(): ListDefinition
    {
        return $this->definition;
    }

    /** The search as it was entered; '' for none. */
    public function search(): string
    {
        return $this->search;
    }

    /** The value of a filter of the definition; '' when it is not set or no filter of the list. */
    public function filter(string $name): string
    {
        return $this->filters[$name] ?? '';
    }

    /** @return array<string, string> the filters which are set, by name */
    public function filters(): array
    {
        return $this->filters;
    }

    /** @return string[] the names of the filters which are set, without the search */
    public function activeFilters(): array
    {
        return array_keys($this->filters);
    }

    /** Whether the list shows less than all of its rows: a search or a filter is set. */
    public function isFiltered(): bool
    {
        return trim($this->search) !== '' || $this->filters !== [];
    }

    /** The column the list is sorted by; '' for a list without columns. */
    public function ordering(): string
    {
        return $this->ordering;
    }

    /** ASC or DESC; '' for a list without columns. */
    public function direction(): string
    {
        return $this->direction;
    }

    /** The column and the direction as the sort select names them: "f.ordering DESC"; '' without columns. */
    public function fullOrdering(): string
    {
        return $this->ordering === '' ? '' : $this->ordering . ' ' . $this->direction;
    }

    /** The first row of the page, counted from 0. */
    public function start(): int
    {
        return $this->start;
    }

    /** The page size; 0 is one page. */
    public function limit(): int
    {
        return $this->limit;
    }

    /**
     * The state sorted by a column, as the heading of the column sorts: the current column in the
     * other direction, another column in its first direction - ascending, or descending for a
     * column whose highest value comes first (the revenue of the sales statistics). The list
     * starts at its first page.
     *
     * @param string $first ASC or DESC in any case; anything else is ASC
     */
    public function withSort(string $column, string $first = 'ASC'): self
    {
        if (!\in_array($column, $this->definition->columns, true)) {
            return $this->withStart(0);
        }
        if ($column === $this->ordering) {
            $direction = $this->direction === 'ASC' ? 'DESC' : 'ASC';
        } else {
            $direction = strtoupper($first) === 'DESC' ? 'DESC' : 'ASC';
        }

        return new self($this->definition, $this->search, $this->filters, $column, $direction, 0, $this->limit);
    }

    /** The state on the page which starts with a row, counted from 0. */
    public function withStart(int $start): self
    {
        return self::of($this->definition, ['search' => $this->search] + $this->filters, $this->ordering, $this->direction, $start, $this->limit);
    }

    /**
     * The words of the address of the state: the search and the filters which are set, the sort
     * of a sortable list and the first row of a page after the first; nothing which is not set.
     * The page size is no word: each platform keeps it its own way.
     *
     * @return array<string, mixed> `filter`, `list` (`fullordering`), `limitstart`
     */
    public function words(): array
    {
        $words = [];
        $filter = ($this->search !== '' ? ['search' => $this->search] : []) + $this->filters;
        if ($filter !== []) {
            $words['filter'] = $filter;
        }
        if ($this->ordering !== '') {
            $words['list'] = ['fullordering' => $this->fullOrdering()];
        }
        if ($this->start > 0) {
            $words['limitstart'] = $this->start;
        }

        return $words;
    }
}
