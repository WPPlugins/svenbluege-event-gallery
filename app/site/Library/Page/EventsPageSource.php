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
use Svenbluege\Component\Eventgallery\Site\Library\Folder\FolderList;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\Route;
use Svenbluege\Component\Eventgallery\Site\Library\View\Paging;

defined('ABSPATH') || exit;

/**
 * The list and the paging of the page of the events as shared code reads them. A platform
 * which does one of them its own way extends it.
 */
class EventsPageSource implements EventsPageSourceInterface
{
    /**
     * The events of the tags and the category of the placement in its order, with the
     * categories below it where the options say so.
     */
    public function events(Main $config): array
    {
        $options = $config->getEventsList();

        return (new FolderList())->events(
            $options->getTags(),
            $options->getSortByEvents(),
            $options->getCatId(),
            $config->getCategories()->doShowItemsPerCategoryRecursive(),
            $config->getGeneral()->doShowUserGroupProtectedEventsInList()
        );
    }

    /**
     * The request names the first entry of its page as `limitstart` (none, a text and a number
     * below zero are the first page), and the address of a page is the internal address of
     * the placement, with the first entry of the page as `limitstart` behind the first page,
     * as the URL builder of the platform writes it - plain, the snippet escapes it.
     */
    public function paging(int $total, int $size, Placement $placement): Paging
    {
        $start = max(0, (int) Container::application()->inputInt('limitstart', 0));
        $id = $placement->id();

        return Paging::of($total, $start, $size, static function (int $page, int $first) use ($id): string {
            return Container::urlBuilder()->url(Route::createEventsRoute($id, $first), false);
        });
    }
}
