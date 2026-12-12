<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Frontend;

use Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\Folder;
use Svenbluege\Component\Eventgallery\Site\Library\Page\CategoriesPageSource;
use Svenbluege\Component\Eventgallery\Site\Library\Page\Placement;
use Svenbluege\Component\Eventgallery\Site\Library\View\Paging;
use Svenbluege\Eventgallery\WordPress\Addresses\Address;
use Svenbluege\Eventgallery\WordPress\Platform\WordPressTaxonomy;

defined('ABSPATH') || exit;

/**
 * The lists, the paging and the name of the placement of the page of the categories on WordPress
 * (Library\Page\CategoriesPage): the list of the plugin (EventsList::events(), without the events
 * the plugin cannot show), a paging which counts pages as the addresses of WordPress do
 * (`.../page/3/`), and the title of the page as the name the way up of an empty category names.
 */
final class CategoriesListSource extends CategoriesPageSource
{
    /**
     * @param int $number the page of the list the address names, counted from 1
     * @param int $pageId the page of the site the list stands on, whose addresses the paging
     *                    writes; 0 where it stands on none (the preview of a widget), whose
     *                    paging leads nowhere (`#`)
     */
    public function __construct(private readonly int $number, private readonly int $pageId)
    {
    }

    /** The events of the category, with those of the categories below where the options say so. */
    public function events(Main $config, int|string $catid): array
    {
        return EventsList::events($config, $catid, $config->getCategories()->doShowItemsPerCategoryRecursive());
    }

    public function paging(int $total, int $size, Placement $placement, int|string $catid): Paging
    {
        $pageId = $this->pageId;
        // the category the page starts at is the page itself
        $category = $catid == $placement->query('catid') ? 'root' : $catid;

        return Paging::of(
            $total,
            ($this->number - 1) * $size,
            $size,
            static fn (int $page): string => $pageId > 0 ? self::address($pageId, $category, $page) : '#'
        );
    }

    /**
     * The first event of the list of the subcategory and of the categories below it. What the
     * list of a subcategory leaves out is no note of the page: its own page says it.
     */
    public function cover(Main $config, int|string $catid): ?Folder
    {
        return EventsList::events($config, $catid, true, false)[0] ?? null;
    }

    /** The title of the page as it is written. */
    public function placementTitle(Placement $placement): string
    {
        return $this->pageId > 0 ? (string) get_post_field('post_title', $this->pageId, 'raw') : '';
    }

    /**
     * The address of a page of the list of a category below the page of the site:
     * `<page>/category/<path>/page/3/`, the page itself for the category it starts at.
     *
     * @param int|string $catid the category, `root` for the category the placement starts at
     * @param int        $number the page of the list, from 1
     */
    public static function address(int $pageId, int|string $catid, int $number): string
    {
        return Address::url($pageId, '', '', $number, null, [], $catid === 'root' ? '' : (new WordPressTaxonomy())->path((int) $catid));
    }
}
