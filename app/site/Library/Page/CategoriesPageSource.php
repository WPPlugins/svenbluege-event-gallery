<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Page;

use Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\Folder;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\FolderList;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\Route;
use Svenbluege\Component\Eventgallery\Site\Library\View\Paging;

defined('ABSPATH') || exit;

/**
 * The lists, the paging and the name of the placement of the page of the categories as shared
 * code reads them. A platform which does one of them its own way extends it.
 */
class CategoriesPageSource implements CategoriesPageSourceInterface
{
    /**
     * The events of the tags of the placement in its order, in the category - with the
     * categories below it where the options say so (*Show the items of the subcategories*).
     */
    public function events(Main $config, int|string $catid): array
    {
        $options = $config->getEventsList();

        return (new FolderList())->events(
            $options->getTags(),
            $options->getSortByEvents(),
            $catid,
            $config->getCategories()->doShowItemsPerCategoryRecursive(),
            $config->getGeneral()->doShowUserGroupProtectedEventsInList()
        );
    }

    /**
     * The request names the first entry of its page as `limitstart` (none, a text and a number
     * below zero are the first page), and the address of a page is the internal address of the
     * category on the placement, with the first entry of the page behind the first page, as the
     * URL builder of the platform writes it - plain, the snippet escapes it.
     */
    public function paging(int $total, int $size, Placement $placement, int|string $catid): Paging
    {
        $start = max(0, (int) Container::application()->inputInt('limitstart', 0));
        $id = $placement->id();
        $category = $catid === 'root' ? null : $catid;

        return Paging::of($total, $start, $size, static function (int $page, int $first) use ($id, $category): string {
            return Container::urlBuilder()->url(Route::createPlacementRoute($id, $category, $first), false);
        });
    }

    /** The first event of the subcategory and of every category below it. */
    public function cover(Main $config, int|string $catid): ?Folder
    {
        $options = $config->getEventsList();
        $events = (new FolderList())->events($options->getTags(), $options->getSortByEvents(), $catid, true, $config->getGeneral()->doShowUserGroupProtectedEventsInList());

        return $events[0] ?? null;
    }

    /** The title of the page of the placement. */
    public function placementTitle(Placement $placement): string
    {
        return (string) $placement->configuration()->getMenuItem()->getPageTitle();
    }
}
