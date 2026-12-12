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
use Svenbluege\Component\Eventgallery\Site\Library\Folder\Folder;
use Svenbluege\Component\Eventgallery\Site\Library\View\Paging;

defined('ABSPATH') || exit;

/**
 * What the page of the categories (CategoriesPage) reads where a platform may have its own way:
 * CategoriesPageSource is the way of shared code. The categories themselves are no part of it:
 * they are the taxonomy port's (Port\TaxonomyInterface).
 */
interface CategoriesPageSourceInterface
{
    /**
     * The whole list of the events of a category as the visitor may see it, in the order of the
     * placement - with the events of the categories below it where the options say so.
     *
     * @param int|string $catid the category, `root` for the root
     *
     * @return array the events (Folder[])
     */
    public function events(Main $config, int|string $catid): array;

    /**
     * The paging of a list of that many events at that many events a page (0: all) of the
     * category on the placement, standing on the page the request asks for.
     *
     * @param int|string $catid the category, `root` for the root
     */
    public function paging(int $total, int $size, Placement $placement, int|string $catid): Paging;

    /**
     * The event which stands for a subcategory: the first event the visitor may see in it or in
     * a category below it, in the order of the placement; null for none.
     *
     * @param int|string $catid the subcategory
     */
    public function cover(Main $config, int|string $catid): ?Folder;

    /**
     * The name of the placement, which the way up of an empty category on the top names.
     */
    public function placementTitle(Placement $placement): string;
}
