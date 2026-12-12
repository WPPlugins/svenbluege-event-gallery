<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Port;

defined('ABSPATH') || exit;

/**
 * How the platform sorts the events: their tags, their categories, which categories lie below
 * one, the way through them a page shows in its breadcrumbs, and what the page of the
 * categories shows of one - the categories directly below it, the number of its galleries and
 * its texts (Page\CategoriesPage).
 *
 * Event Gallery keeps no tags of its own. On Joomla an event has the tags of Joomla
 * (Platform\Joomla\JoomlaTaxonomy); the application asks which tags an event has and compares
 * their ids with the tags a menu item or a module is limited to (Helper\Tags::checkTags()).
 */
interface TaxonomyInterface
{
    /**
     * The tags of events, as the visitor of the request may see them: the platform leaves out
     * a tag which is not published, which the visitor may not see or which belongs to another
     * language, by its own rules.
     *
     * @param array<int|string> $eventIds ids of events (the column id of an event)
     *
     * @return array<int, object[]> for every id which was asked for the list of its tags, an
     *         empty list for an event without one. A tag is an object with the property
     *         `tag_id`, its id on the platform; what else it carries is the platform's (on
     *         Joomla the columns of the tag: `title`, `alias`, `language` ...).
     */
    public function tagsOfEvents(array $eventIds): array;

    /**
     * Whether there is a category of this id which the visitor of the request may see: the
     * platform leaves out a category which is not published or which the visitor may not see,
     * by its own rules. The address of a category which is handed over by its id is only built
     * for one which exists (Common\RouteHelper::getCategoryRoute()).
     *
     * @param int $id the id of the category
     */
    public function hasCategory(int $id): bool;

    /**
     * The categories below a category, at every depth, as the visitor of the request may see
     * them: a list of events which is limited to a category "with its subcategories" lists the
     * events of these, too (Folder\FolderList). The category itself is not among them.
     *
     * @param int $id the id of the category; 0 is the root of the tree where the platform has
     *                one, so every category lies below it
     *
     * @return int[] the ids, in the order of the tree of the platform; none for a category
     *               without one below it, and for one which does not exist or which the
     *               visitor may not see
     */
    public function categoriesBelow(int $id): array;

    /**
     * The category of this id as the visitor of the request may see it, for a page which was
     * opened in it: the page keeps it for its templates, answers "not found" for one which is
     * not published, and leads its back button to it.
     *
     * @param int $id the id of the category; 0 is the root of the tree where the platform has one
     *
     * @return object|null an object with `id`, `title`, `slug` and `published` (the category of
     *                     an event, Folder::getCategory(), names them in the link of the cart
     *                     connector); what else it carries is the platform's (on Joomla the node
     *                     of its category tree, which the templates of the component read). Null
     *                     for none.
     */
    public function category(int $id): ?object;

    /**
     * The steps of the breadcrumbs from a category down to another one below it: every
     * category on the way, the last one included, each with the address of its page on the
     * placement.
     *
     * @param int             $from        the category the way starts at; 0 is the root
     * @param int             $to          the category the way ends at
     * @param int|string|null $placementId the placement whose addresses the steps carry
     * @param bool            $withFrom    whether the category the way starts at is a step
     *
     * @return array<int, array{0: string, 1: string}> the steps as [name, address], the
     *         address as the platform writes it for a breadcrumb; none where both are the same
     *         category or the platform knows no way
     */
    public function trail(int $from, int $to, int|string|null $placementId, bool $withFrom): array;

    /**
     * The categories directly below a category, as the visitor of the request may see them: the
     * subcategories the page of the categories offers.
     *
     * @param int $id the id of the category; 0 is the root of the tree, whose children are the
     *                categories on the top
     *
     * @return object[] in the order of the tree of the platform, each in the shape of
     *                  category(); none for a category without one and for one which does not
     *                  exist or which the visitor may not see
     */
    public function children(int $id): array;

    /**
     * The number of the galleries of a category a page shows beside its name: its published
     * events, with $recursive those of the categories below it as well. Nothing else of an event
     * counts - not its images, not its window, not who may see it -, as the number Joomla keeps in
     * its tree of categories never asked.
     *
     * @param int $id the id of the category
     */
    public function galleryCount(int $id, bool $recursive): int;

    /**
     * The texts of a category as a page shows them: `title` and `description` (the title and
     * the text of Event Gallery where the platform keeps them in the language of the request),
     * and what the head of its page says - `metadesc`, `metakey`, `robots`. '' where the
     * platform has none of them, and every text '' for a category which does not exist.
     *
     * @param int $id the id of the category; 0 is the root of the tree where the platform has one
     *
     * @return array{title: string, description: string, metadesc: string, metakey: string, robots: string}
     */
    public function texts(int $id): array;
}
