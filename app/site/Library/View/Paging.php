<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\View;

defined('ABSPATH') || exit;

/**
 * The paging of a list as a value of the application: which page of how many a list of $total
 * entries shows from the entry $start on at $size entries a page, the window of page numbers
 * around it, and the address of every page. The two paging snippets read it as $this->paging
 * (snippets/event/inc/paging_bottom.php: the page numbers; paging_top.php: which entries the
 * page shows and the page sizes), so they ask no pagination of a platform.
 *
 * It is the one rule of paging on every platform; the rules are those Joomla's pagination
 * has as well, so a page looks as it did when Joomla's pagination cut it:
 *
 * - a size of 0 is "all": one page with every entry;
 * - a start beyond the end lands on the last page, a start in the middle of a page belongs to
 *   that page, a size larger than the list starts at the first entry;
 * - the window holds up to WINDOW numbers, the current page as its sixth where the list
 *   reaches that far to both sides.
 *
 * The addresses are not built here: a platform hands in a callback which makes the address of
 * a page (the internal address with limitstart, which Joomla routes; WordPress: .../page/3/), and a
 * second one for the address of the first page at another page size where the list offers
 * sizes. An address is asked for when a template prints it, not before.
 */
final class Paging
{
    /** the page size of the option "Max images per page" when it holds no positive number */
    public const DEFAULT_PAGE_SIZE = 20;

    /** the page size "All" */
    public const ALL = 0;

    /** the most page numbers the window shows */
    public const WINDOW = 10;

    private int $total;
    private int $start;
    private int $size;
    private bool $all;
    private int $pages = 0;
    private int $current = 0;
    private int $windowStart;
    private int $windowStop;

    /** @var callable(int, int): string */
    private $address;

    /** @var null|callable(int): string */
    private $sizeAddress;

    /**
     * @param int $total the number of entries of the list
     * @param int $start the index of the first entry of the page, counted from 0
     * @param int $size the entries a page shows, 0 for all
     * @param callable(int, int): string $address the address of a page, from its number
     *        (counted from 1) and the index of its first entry
     * @param null|callable(int): string $sizeAddress the address of the first page at a page
     *        size (0: all), where a visitor may choose the size
     */
    public static function of(int $total, int $start, int $size, callable $address, ?callable $sizeAddress = null): self
    {
        return new self($total, $start, $size, $address, $sizeAddress);
    }

    private function __construct(int $total, int $start, int $size, callable $address, ?callable $sizeAddress)
    {
        $total = max($total, 0);
        $start = max($start, 0);
        $size = max($size, 0);
        $this->all = $size === 0;

        if ($size > $total) {
            $start = 0;
        }
        if ($size === 0) {
            $size = $total;
            $start = 0;
        }
        // a start beyond the last page: the last page
        if ($start > $total - $size) {
            $start = max(0, (intdiv($total + $size - 1, $size) - 1) * $size);
        }
        if ($size > 0) {
            $this->pages = intdiv($total + $size - 1, $size);
            $this->current = intdiv($start, $size) + 1;
        }

        $first = max(1, $this->current - intdiv(self::WINDOW, 2));
        if ($first + self::WINDOW > $this->pages) {
            $this->windowStop = $this->pages;
            $first = $this->pages < self::WINDOW ? 1 : $this->pages - self::WINDOW + 1;
        } else {
            $this->windowStop = $first + self::WINDOW - 1;
        }
        $this->windowStart = $first;

        $this->total = $total;
        $this->start = $start;
        $this->size = $size;
        $this->address = $address;
        $this->sizeAddress = $sizeAddress;
    }

    /** @return int the number of entries of the list */
    public function total(): int
    {
        return $this->total;
    }

    /** @return int the index of the first entry of the page, counted from 0 */
    public function start(): int
    {
        return $this->start;
    }

    /** @return int the size of the page as it was chosen: 0 for all entries */
    public function pageSize(): int
    {
        return $this->all ? self::ALL : $this->size;
    }

    /** @return int the number of pages; 0 for a list without entries */
    public function pages(): int
    {
        return $this->pages;
    }

    /** @return int the number of the page, counted from 1 */
    public function current(): int
    {
        return $this->current;
    }

    /** @return int[] the page numbers of the window, ascending; none for a list without entries */
    public function window(): array
    {
        return $this->windowStop >= $this->windowStart ? range($this->windowStart, $this->windowStop) : [];
    }

    /**
     * @param int $page the number of a page, counted from 1
     * @return string its address; '' for a page the list does not have
     */
    public function address(int $page): string
    {
        if ($page < 1 || $page > $this->pages) {
            return '';
        }

        return (string) ($this->address)($page, ($page - 1) * $this->size);
    }

    /** @return string the address of the page before this one; '' on the first page */
    public function previous(): string
    {
        return $this->current > 1 ? $this->address($this->current - 1) : '';
    }

    /** @return string the address of the page after this one; '' on the last page */
    public function next(): string
    {
        return $this->current < $this->pages ? $this->address($this->current + 1) : '';
    }

    /** @return int the number of the first entry of the page, counted from 1; 0 without entries */
    public function firstNumber(): int
    {
        return $this->total > 0 ? $this->start + 1 : 0;
    }

    /** @return int the number of the last entry of the page */
    public function lastNumber(): int
    {
        return min($this->total, $this->start + $this->size);
    }

    /** @return bool true where a visitor may choose the page size */
    public function offersPageSizes(): bool
    {
        return $this->sizeAddress !== null;
    }

    /**
     * The sizes the toolbar offers, ascending, with All (0) at the end.
     *
     * @param int $pageSize the page size of the options (of the menu item on Joomla)
     * @return int[] L, 2L, 4L, the current size when it is none of them, and 0
     */
    public function pageSizes(int $pageSize): array
    {
        if ($pageSize <= 0) {
            $pageSize = self::DEFAULT_PAGE_SIZE;
        }

        $sizes = [$pageSize, 2 * $pageSize, 4 * $pageSize];
        $current = $this->pageSize();
        if ($current > 0 && !in_array($current, $sizes, true)) {
            $sizes[] = $current;
            sort($sizes);
        }
        $sizes[] = self::ALL;

        return $sizes;
    }

    /**
     * @param int $size a page size, 0 for all entries
     * @return string the address of the first page at that size; '' where the list offers no sizes
     */
    public function sizeAddress(int $size): string
    {
        return $this->sizeAddress === null ? '' : (string) ($this->sizeAddress)(max(0, $size));
    }
}
