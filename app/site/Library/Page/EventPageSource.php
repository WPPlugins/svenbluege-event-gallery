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
 * The paging, the images and the list of the page of an event as shared code reads them. A
 * platform which does one of them its own way extends it.
 */
class EventPageSource implements EventPageSourceInterface
{
    /**
     * The request names the first image of its page as `limitstart`; the size of a page is the
     * one the visitor asks for (Port\ApplicationInterface::pageSize(): `limit`, 0 for all
     * images, else what the platform kept, else the option "Max images per page"). The address
     * of a page and of a size is the internal address of the event on the placement - with the
     * category it was opened in, the size where the request names one, and the first image of
     * the page behind the first page - as the URL builder of the platform writes it, plain: the
     * snippet escapes it.
     */
    public function paging(Folder $folder, int|string $catid, Placement $placement): Paging
    {
        $request = Container::application();
        $size = $request->inputInt('limit', null);
        $url = static fn (?int $limit, int $first = 0): string => Container::urlBuilder()->url(
            Route::createEventPagingRoute($folder->getFolderName(), $catid, $placement->id(), $limit, $first),
            false
        );

        return Paging::of(
            (int) $folder->getFileCount(true),
            max(0, (int) $request->inputInt('limitstart', 0)),
            max(0, $request->pageSize((int) $placement->configuration()->getEventsList()->getMaxImagesPerPage())),
            static fn (int $page, int $first): string => $url($size === null ? null : max(0, $size), $first),
            static fn (int $size): string => $url($size)
        );
    }

    /**
     * The images of the page the paging stands on, or all of them, in the order of the
     * options - which the event overrides where it has an order of its own.
     */
    public function images(Folder $folder, bool $all, Paging $paging, Main $config): array
    {
        $options = $config->getEventsList();
        $everything = $all || $paging->pageSize() === Paging::ALL;

        return $folder->getFiles(
            $everything ? 0 : $paging->start(),
            $everything ? 0 : $paging->pageSize(),
            0,
            $options->getSortFilesByColumn(),
            $options->getSortFilesByDirection()
        );
    }

    /**
     * The events of the tags of the placement in its order, in that category, with the
     * categories below it where the options say so.
     */
    public function events(Main $config, int|string|null $catid): array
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
}
