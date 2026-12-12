<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Page;

use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\Route;

defined('ABSPATH') || exit;

/**
 * The page of the categories: a category with its subcategories and its events, cut to the page
 * of the request, and what the page tells the document. It is the data preparation of
 * Site\View\Categories\HtmlView of the Joomla component as a class which names no platform
 * (PageResult says what a page assembler is).
 *
 * The request names the category (`catid`); a request which names none shows the category the
 * placement starts at (its `catid`), and 0 and `root` are the root. A category which does not
 * exist or is not published is NotFound; anything else is a Render which leaves the layout of the
 * request alone. Its properties are what `tmpl/categories/default.php` and its snippets read:
 *
 * - `config`: the configuration of the placement;
 * - `currentItemid`: the id of the placement, which the addresses of the page carry;
 * - `catid`: the category of the request, `root` for the root;
 * - `category`: that category as the taxonomy port knows it (Port\TaxonomyInterface::category()),
 *   null where it knows none - the events of the page carry its id in their addresses;
 * - `title`, `description`: the title of the category and its text as written, both '' for the
 *   root - the heading and the text above the subcategories;
 * - `subCategories`: the categories directly below it, each a plain object with `id`, `title`,
 *   `count` (the number of its galleries, null where the options do not show it) and `event`
 *   (the event which stands for it: the first one the visitor may see in it or below it, null for
 *   none - the templates leave such a subcategory out);
 * - `entries`: the events of the page (Folder[]);
 * - `paging`: the paging of the list (View\Paging);
 * - `emptyBackLink`, `emptyBackTitle`: the way up the empty state of a category offers - the
 *   plain address and the name of its parent, of the placement for a category on the top -, null
 *   for the root.
 *
 * What a platform may do its own way it does in the source it hands in
 * (CategoriesPageSourceInterface); without one shared code does it (CategoriesPageSource): the
 * list of the events, the paging, the event of a subcategory and the name of the placement.
 * Joomla hands in its model with the cache and its pagination. The categories are the taxonomy
 * port's.
 */
final class CategoriesPage
{
    private CategoriesPageSourceInterface $source;

    /**
     * @param CategoriesPageSourceInterface|null $source the lists and the paging of the platform;
     *        shared code's without one
     */
    public function __construct(?CategoriesPageSourceInterface $source = null)
    {
        $this->source = $source ?? new CategoriesPageSource();
    }

    public function assemble(Placement $placement): PageResult
    {
        $config = $placement->configuration();
        $taxonomy = Container::taxonomy();

        // the category of the request, else the one the placement starts at (the request of a
        // menu item of Joomla carries it; WordPress names it only for a category below the page,
        // and a preview has no request); 0 and `root` are the root
        $catid = Container::application()->inputInt('catid', null) ?? $placement->query('catid');
        $catid = $catid === null || $catid === 'root' || (int) $catid === 0 ? 'root' : (int) $catid;
        $id = $catid === 'root' ? 0 : $catid;
        $category = $taxonomy->category($id);
        if ($catid !== 'root' && ($category === null || $category->published != 1)) {
            return new NotFound(Container::translator()->t('JGLOBAL_CATEGORY_NOT_FOUND'));
        }
        $texts = $taxonomy->texts($id);

        // the whole list for the paging, then the events of the page the paging settled on (a
        // start beyond the end lands on the last page); the events of the subcategories are read
        // after the list, as the model of Joomla keeps the state of the list it read last
        $all = $this->source->events($config, $catid);
        $size = max(0, (int) $config->getEventsList()->getMaxEventsPerPage());
        $paging = $this->source->paging(\count($all), $size, $placement, $catid);
        $entries = \array_slice($all, $paging->start(), $paging->pageSize() > 0 ? $paging->pageSize() : null);

        [$backLink, $backTitle] = $this->wayUp($placement, $catid, $category);

        return new Render(null, [
            'config' => $config,
            'currentItemid' => $placement->id(),
            'catid' => $catid,
            'category' => $category,
            'title' => $catid === 'root' ? '' : $texts['title'],
            'description' => $catid === 'root' ? '' : $texts['description'],
            'subCategories' => $this->subCategories($placement, $id),
            'paging' => $paging,
            'entries' => $entries,
            'emptyBackLink' => $backLink,
            'emptyBackTitle' => $backTitle,
        ], $this->head($placement, $catid, $texts));
    }

    /**
     * The categories directly below the category, each with its name, the number of its
     * galleries where the options show it, and the event which stands for it.
     *
     * @return object[]
     */
    private function subCategories(Placement $placement, int $id): array
    {
        $config = $placement->configuration();
        $options = $config->getCategories();
        $taxonomy = Container::taxonomy();

        $subCategories = [];
        foreach ($taxonomy->children($id) as $child) {
            $subCategories[] = (object) [
                'id' => $child->id,
                'title' => $taxonomy->texts((int) $child->id)['title'],
                'count' => $options->doShowItemsPerCategoryCount() ? $taxonomy->galleryCount((int) $child->id, $options->doShowItemsPerCategoryCountRecursive()) : null,
                'event' => $this->source->cover($config, $child->id),
            ];
        }

        return $subCategories;
    }

    /**
     * The way up of a category: its parent - the plain address of the parent on the placement,
     * and its title -, or the placement itself for a category on the top. The root has none.
     *
     * @return array{0: ?string, 1: ?string} the address and the name, nulls for none
     */
    private function wayUp(Placement $placement, int|string $catid, ?object $category): array
    {
        if ($catid === 'root' || $category === null) {
            return [null, null];
        }

        // a category on the top has the root as its parent: Joomla names it `root`, WordPress 0; a
        // parent which is gone leaves the category on the top
        $parent = $category->parent_id ?? null;
        $onTheTop = $parent === null || $parent === 'root' || (int) $parent === 0 || Container::taxonomy()->category((int) $parent) === null;

        return [
            Container::urlBuilder()->url(Route::createCategoriesRoute($placement->id(), $onTheTop ? null : (int) $parent), false),
            $onTheTop ? $this->source->placementTitle($placement) : Container::taxonomy()->texts((int) $parent)['title'],
        ];
    }

    /**
     * What the page says about itself: the title of the placement - the category's, where the
     * placement has none or the request is below the category of the placement -, the
     * description, the keywords and the robots of the category, else those of the placement, and
     * the categories from the one of the placement down to the one of the request as breadcrumbs.
     * The platform adds the name of the site to the title.
     *
     * @param array{title: string, description: string, metadesc: string, metakey: string, robots: string} $texts
     */
    private function head(Placement $placement, int|string $catid, array $texts): Head
    {
        $config = $placement->configuration();
        $options = $config->getMenuItem();

        if ($placement->hasPage()) {
            $config->set('page_heading', $options->getPageTitle());
        }

        $head = new Head();
        $root = $placement->query('catid');
        $title = $options->getPageTitle();
        if (empty($title) || ($root !== null && $catid != $root)) {
            $title = $texts['title'];
        }
        $head->setTitle(empty($title) ? '' : (string) $title);

        if ($texts['metadesc'] !== '') {
            $head->setDescription($texts['metadesc']);
        } elseif ($options->getMetaDescription()) {
            $head->setDescription((string) $options->getMetaDescription());
        }
        if ($texts['metakey'] !== '') {
            $head->setMeta('keywords', $texts['metakey']);
        } elseif ($options->getMetaKeywords()) {
            $head->setMeta('keywords', (string) $options->getMetaKeywords());
        }
        if ($texts['robots'] !== '') {
            $head->setMeta('robots', $texts['robots']);
        } elseif ($options->getRobots()) {
            $head->setMeta('robots', (string) $options->getRobots());
        }

        $from = $root === null || $root === 'root' ? 0 : (int) $root;
        $to = $catid === 'root' ? 0 : (int) $catid;
        if ($from !== $to) {
            foreach (Container::taxonomy()->trail($from, $to, $placement->id(), false) as [$name, $address]) {
                $head->addBreadcrumb((string) $name, (string) $address);
            }
        }

        return $head;
    }
}
