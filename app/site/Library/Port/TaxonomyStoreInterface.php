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
 * The category and the tags of an event as the platform stores them, and how they are set:
 * what the transfer of the data between sites asks (concepts/transfer.md). The reads are whole -
 * published or not, whoever asks - unlike TaxonomyInterface, which answers for a visitor. A
 * category is named by its path of titles below the root of Event Gallery, a tag by its path
 * of titles, so a site which has neither can make them again.
 *
 * It also lists the categories and the tags for the filters of the backend lists, and it writes
 * the pieces of a statement which read the tables of the platform: the title of the category of
 * an event, the order by it, the events with a tag (Event\EventListQuery). A piece is written
 * into the query it is handed, with every value bound, so the rest of the statement stays the
 * caller's (architecture/platform-ports.md, "Taxonomy store").
 */
interface TaxonomyStoreInterface
{
    /**
     * The path of a category, root-down: one entry per level with `title`, `alias` and
     * `description`; [] for the root, an unknown id or a platform without categories.
     *
     * @return array<int, array{title: string, alias: string, description: string}>
     */
    public function categoryPath(int $id): array;

    /**
     * The tags of an event as paths of titles, root-down, one array per tag; [] for an event
     * without tags or a platform without tags.
     *
     * @return string[][]
     */
    public function tagPathsOfEvent(int $eventId): array;

    /**
     * The id of the category at that path below the root of Event Gallery, level by level by
     * title. A level which is missing is made - published, for everybody, in every language,
     * with the alias and the description of the level - when $create says so, else the answer is
     * null. Null as well on a platform without categories, and when the platform refused to
     * make a level.
     *
     * @param array<int, array{title: string, alias?: string, description?: string}> $levels
     */
    public function categoryByPath(array $levels, bool $create): ?int;

    /**
     * Gives the event these tags and no others, each named by its path of titles; a tag which
     * is missing is made - published, for everybody, in every language - when $create says so.
     * Answers the paths it could not give the event: those it did not find and did not make, and
     * every path on a platform without tags.
     *
     * @param string[][] $tagPaths
     * @return string[][]
     */
    public function setTagsOfEvent(int $eventId, array $tagPaths, bool $create): array;

    /**
     * The titles of the published tags of each event, in the order of the tree of the platform
     * (siblings by their names where the tags are flat): what a row of the event list names. One
     * statement for all the events of a page, never one per event.
     *
     * @param int[] $eventIds
     * @return array<int, string[]> event id => titles; [] for an event without tags, for every
     *         event given
     */
    public function tagsOfEvents(array $eventIds): array;

    /**
     * Adds one tag to the events, or takes it from them, and leaves their other tags as they
     * are: the tag of the batch dialog of the event list. An event which does not exist is
     * skipped.
     *
     * @param int   $tagId    a tag of the platform
     * @param int[] $eventIds
     * @param bool  $remove   take the tag from the events instead of adding it
     *
     * @throws \RuntimeException with a sentence for the site owner when the platform refused the
     *         change, or has no such tag; the events before the refused one keep the change
     */
    public function tagEvents(int $tagId, array $eventIds, bool $remove): void;

    /**
     * Every category of Event Gallery, published or not, in the order of the tree: a category
     * before the ones below it. `level` is 1 on the top level.
     *
     * @return array<int, array{id: int, title: string, level: int, published: int, parent_id: int}>
     */
    public function categories(): array;

    /**
     * Every tag, published or not, in the order of the tree of the platform; `level` is 1 on the
     * top level, and for every tag of a platform whose tags are flat.
     *
     * @return array<int, array{id: int, title: string, level: int, published: int}>
     */
    public function tags(): array;

    /**
     * Adds the title of the category of the event to the columns of the query, under the alias,
     * and the join it needs: a LEFT join, so an event without a category stays (with null).
     *
     * @param object $query       a query of the database of the container (QueryInterface)
     * @param string $catidColumn the column which holds the category of the event (`f.catid`)
     * @param string $alias       the name of the column in the answer
     */
    public function selectCategoryTitle(object $query, string $catidColumn, string $alias): void;

    /**
     * Orders the query by the category of the event, in the direction (`ASC` or `DESC`). Only
     * after selectCategoryTitle(), whose join it reads.
     */
    public function orderByCategoryTitle(object $query, string $direction): void;

    /**
     * Keeps the events which have the tag: a condition over a subquery, so an event is listed
     * once.
     *
     * @param string $idColumn the column which holds the id of the event (`f.id`)
     */
    public function whereEventHasTag(object $query, string $idColumn, int $tagId): void;
}
