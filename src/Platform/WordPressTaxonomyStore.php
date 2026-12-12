<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Platform;

use Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface;
use Svenbluege\Eventgallery\Vendor\Joomla\Database\ParameterType;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Exception\TranslatedException;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\FolderRecord;
use Svenbluege\Component\Eventgallery\Site\Library\Port\TaxonomyStoreInterface;
use Svenbluege\Eventgallery\WordPress\Setup\Taxonomies;

defined('ABSPATH') || exit;

/**
 * The stored categories and tags of the events on WordPress: the terms of the two taxonomies
 * of the plugin (Setup\Taxonomies; architecture/wordpress-data.md, "Categories and tags").
 *
 * A category is found level by level by its name below its parent and made with
 * wp_insert_term() - the slug from the alias, the description through the filters WordPress
 * runs on a description. The tags are flat: a path of titles of Joomla is the tag of its last
 * title, found by its name or made.
 *
 * The pieces of the statement of the event list read the term tables: the category by the term
 * of the taxonomy whose id is the catid of the event, sorted by its name (a term has no place in
 * a tree as Joomla's lft); a tag by a subquery of its relationships. Every value is bound.
 */
final class WordPressTaxonomyStore implements TaxonomyStoreInterface
{
    /** The alias of the term of a category in the statement of the event list, and of its taxonomy row. */
    private const CATEGORY_ALIAS = 'cat';

    private const CATEGORY_TAXONOMY_ALIAS = 'cattax';

    /** The path from the top of the tree down to the category, by its ancestors. */
    public function categoryPath(int $id): array
    {
        $term = self::category($id);
        if ($term === null) {
            return [];
        }

        $path = [];
        foreach (array_reverse(array_map('intval', get_ancestors($id, Taxonomies::CATEGORY, 'taxonomy'))) as $ancestor) {
            $level = self::category($ancestor);
            if ($level !== null) {
                $path[] = self::level($level);
            }
        }
        $path[] = self::level($term);

        return $path;
    }

    /** The tags of the event, each a path of its one title, by their names. */
    public function tagPathsOfEvent(int $eventId): array
    {
        if ($eventId <= 0) {
            return [];
        }
        $names = wp_get_object_terms($eventId, Taxonomies::TAG, ['fields' => 'names', 'orderby' => 'name']);

        return \is_array($names) ? array_map(static fn ($name): array => [WordPressTaxonomy::plain((string) $name)], $names) : [];
    }

    public function categoryByPath(array $levels, bool $create): ?int
    {
        $parent = 0;
        foreach ($levels as $level) {
            $title = trim((string) ($level['title'] ?? ''));
            if ($title === '') {
                return null;
            }

            $id = self::child($parent, $title);
            if ($id === null) {
                if (!$create) {
                    return null;
                }
                $made = wp_insert_term($title, Taxonomies::CATEGORY, [
                    'parent' => $parent,
                    'slug' => sanitize_title((string) ($level['alias'] ?? '')),
                    'description' => (string) ($level['description'] ?? ''),
                ]);
                if (!\is_array($made)) {
                    return null;
                }
                $id = (int) $made['term_id'];
            }
            $parent = $id;
        }

        return $parent === 0 ? null : $parent;
    }

    /**
     * The event gets the tags of the last titles of the paths and no others. An event which does
     * not exist gets none: every path is answered.
     */
    public function setTagsOfEvent(int $eventId, array $tagPaths, bool $create): array
    {
        if (!self::eventExists($eventId)) {
            return $tagPaths;
        }

        $ids = [];
        $unresolved = [];
        foreach ($tagPaths as $path) {
            $titles = array_map('strval', (array) $path);
            $title = trim((string) end($titles));
            $id = $title === '' ? null : self::tag($title, $create);
            if ($id === null) {
                $unresolved[] = $path;
            } else {
                $ids[] = $id;
            }
        }

        $set = wp_set_object_terms($eventId, array_values(array_unique($ids)), Taxonomies::TAG, false);

        return \is_array($set) ? $unresolved : $tagPaths;
    }

    /** The tags of the events by their names, read with one statement of WordPress. */
    public function tagsOfEvents(array $eventIds): array
    {
        $eventIds = array_values(array_unique(array_filter(array_map('intval', $eventIds), static fn (int $id): bool => $id > 0)));
        $tags = array_fill_keys($eventIds, []);
        if ($eventIds === []) {
            return $tags;
        }

        $terms = wp_get_object_terms($eventIds, Taxonomies::TAG, ['fields' => 'all_with_object_id', 'orderby' => 'name', 'order' => 'ASC']);
        if (!\is_array($terms)) {
            return $tags;
        }
        foreach ($terms as $term) {
            if ($term instanceof \WP_Term && isset($tags[(int) $term->object_id])) {
                $tags[(int) $term->object_id][] = WordPressTaxonomy::name($term);
            }
        }

        return $tags;
    }

    /**
     * wp_add_object_terms() or wp_remove_object_terms() for each event which exists, with the id
     * of a tag of the plugin: a number which is no such tag is refused before an event changes.
     */
    public function tagEvents(int $tagId, array $eventIds, bool $remove): void
    {
        $term = $tagId > 0 ? get_term($tagId, Taxonomies::TAG) : null;
        if (!$term instanceof \WP_Term) {
            throw new TranslatedException('JLIB_APPLICATION_ERROR_INSUFFICIENT_BATCH_INFORMATION');
        }

        foreach ($eventIds as $eventId) {
            $eventId = (int) $eventId;
            if (!self::eventExists($eventId)) {
                continue;
            }
            $done = $remove
                ? wp_remove_object_terms($eventId, (int) $term->term_id, Taxonomies::TAG)
                : wp_add_object_terms($eventId, (int) $term->term_id, Taxonomies::TAG);
            if ($done instanceof \WP_Error) {
                throw new \RuntimeException(esc_html($done->get_error_message()));
            }
        }
    }

    /** Every category in the order of the tree: siblings by their names. */
    public function categories(): array
    {
        $categories = [];
        foreach (WordPressTaxonomy::tree() as [$term, $ancestors]) {
            $categories[] = [
                'id' => (int) $term->term_id,
                'title' => WordPressTaxonomy::name($term),
                'level' => \count($ancestors) + 1,
                'published' => 1,
                'parent_id' => \count($ancestors) > 0 ? (int) end($ancestors) : 0,
            ];
        }

        return $categories;
    }

    /** Every tag by its name, on one level. */
    public function tags(): array
    {
        $terms = get_terms(['taxonomy' => Taxonomies::TAG, 'hide_empty' => false, 'orderby' => 'name', 'order' => 'ASC']);
        if (!\is_array($terms)) {
            return [];
        }

        $tags = [];
        foreach ($terms as $term) {
            if ($term instanceof \WP_Term) {
                $tags[] = ['id' => (int) $term->term_id, 'title' => WordPressTaxonomy::name($term), 'level' => 1, 'published' => 1];
            }
        }

        return $tags;
    }

    public function selectCategoryTitle(object $query, string $catidColumn, string $alias): void
    {
        $term = self::CATEGORY_ALIAS;
        $taxonomy = self::CATEGORY_TAXONOMY_ALIAS;
        $name = Taxonomies::CATEGORY;
        $query->select($query->quoteName($term . '.name', $alias))
            ->join(
                'LEFT',
                $query->quoteName('#__term_taxonomy', $taxonomy),
                $query->quoteName($taxonomy . '.term_id') . ' = ' . $query->quoteName($catidColumn)
                . ' AND ' . $query->quoteName($taxonomy . '.taxonomy') . ' = :categoryTaxonomy'
            )
            ->join('LEFT', $query->quoteName('#__terms', $term), $query->quoteName($term . '.term_id') . ' = ' . $query->quoteName($taxonomy . '.term_id'))
            ->bind(':categoryTaxonomy', $name, ParameterType::STRING);
    }

    /** By the name of the category. */
    public function orderByCategoryTitle(object $query, string $direction): void
    {
        $query->order($query->quoteName(self::CATEGORY_ALIAS . '.name') . ' ' . ($direction === 'ASC' ? 'ASC' : 'DESC'));
    }

    public function whereEventHasTag(object $query, string $idColumn, int $tagId): void
    {
        $name = Taxonomies::TAG;
        $query->where($query->quoteName($idColumn) . ' IN (SELECT ' . $query->quoteName('tagrel.object_id')
            . ' FROM ' . $query->quoteName('#__term_relationships', 'tagrel')
            . ' INNER JOIN ' . $query->quoteName('#__term_taxonomy', 'tagtax') . ' ON ' . $query->quoteName('tagtax.term_taxonomy_id') . ' = ' . $query->quoteName('tagrel.term_taxonomy_id')
            . ' WHERE ' . $query->quoteName('tagtax.term_id') . ' = :tagId AND ' . $query->quoteName('tagtax.taxonomy') . ' = :tagTaxonomy)')
            ->bind(':tagId', $tagId, ParameterType::INTEGER)
            ->bind(':tagTaxonomy', $name, ParameterType::STRING);
    }

    /** The category term of an id; null for 0 and for an id which is none. */
    private static function category(int $id): ?\WP_Term
    {
        if ($id <= 0) {
            return null;
        }
        $term = get_term($id, Taxonomies::CATEGORY);

        return $term instanceof \WP_Term ? $term : null;
    }

    /** @return array{title: string, alias: string, description: string} a level of a path */
    private static function level(\WP_Term $term): array
    {
        return ['title' => WordPressTaxonomy::name($term), 'alias' => (string) $term->slug, 'description' => (string) $term->description];
    }

    /**
     * The category of that name directly below the parent (0: the top); null for none. WordPress
     * compares the name as it stores one, as Joomla compares a title: without regard to case.
     */
    private static function child(int $parent, string $title): ?int
    {
        $terms = get_terms(['taxonomy' => Taxonomies::CATEGORY, 'hide_empty' => false, 'parent' => $parent, 'name' => $title, 'orderby' => 'term_id', 'order' => 'ASC', 'fields' => 'ids']);

        return \is_array($terms) && $terms !== [] ? (int) reset($terms) : null;
    }

    /** The tag of that name, made when it is missing and $create says so; null for none. */
    private static function tag(string $title, bool $create): ?int
    {
        $term = get_term_by('name', $title, Taxonomies::TAG);
        if ($term instanceof \WP_Term) {
            return (int) $term->term_id;
        }
        if (!$create) {
            return null;
        }
        $made = wp_insert_term($title, Taxonomies::TAG);

        return \is_array($made) ? (int) $made['term_id'] : null;
    }


    private static function eventExists(int $eventId): bool
    {
        if ($eventId <= 0) {
            return false;
        }
        $database = Container::get(DatabaseInterface::class);

        return (int) $database->setQuery(
            $database->getQuery(true)
                ->select('COUNT(*)')
                ->from($database->quoteName(FolderRecord::TABLE))
                ->where($database->quoteName(FolderRecord::KEY) . ' = :id')
                ->bind(':id', $eventId, ParameterType::INTEGER)
        )->loadResult() > 0;
    }
}
