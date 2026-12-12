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
use Svenbluege\Component\Eventgallery\Site\Library\Folder\FolderRecord;
use Svenbluege\Component\Eventgallery\Site\Library\Port\TaxonomyInterface;
use Svenbluege\Eventgallery\WordPress\Setup\Taxonomies;

defined('ABSPATH') || exit;

/**
 * The tags and the categories of the events on WordPress: the two taxonomies of the plugin
 * (Setup\Taxonomies; architecture/wordpress-data.md, "Categories and tags").
 *
 * Every term is visible: a term of WordPress has no state, no access and no language, so the
 * answers for a visitor are the terms as they are stored. A tag is flat; a category is a tree,
 * whose order is the one of the names, level by level - WordPress keeps no order of its own for
 * a term.
 */
final class WordPressTaxonomy implements TaxonomyInterface
{
    /**
     * The tags of the events by their relationships, read in one question. A tag is an object
     * with `tag_id` and `id` (the term), `title` (its name) and `alias` (its slug).
     */
    public function tagsOfEvents(array $eventIds): array
    {
        $tags = [];
        foreach ($eventIds as $id) {
            $tags[(int) $id] = [];
        }
        $ids = array_values(array_filter(array_keys($tags), static fn (int $id): bool => $id > 0));
        if ($ids === []) {
            return $tags;
        }

        $terms = wp_get_object_terms($ids, Taxonomies::TAG, ['fields' => 'all_with_object_id', 'orderby' => 'name']);
        if (!\is_array($terms)) {
            return $tags;
        }
        foreach ($terms as $term) {
            if ($term instanceof \WP_Term && isset($term->object_id)) {
                $tags[(int) $term->object_id][] = (object) [
                    'tag_id' => (int) $term->term_id,
                    'id' => (int) $term->term_id,
                    'title' => self::name($term),
                    'alias' => (string) $term->slug,
                ];
            }
        }

        return $tags;
    }

    public function hasCategory(int $id): bool
    {
        return self::term($id) !== null;
    }

    /** All categories below, at every depth, in the order of the tree; 0 is every category. */
    public function categoriesBelow(int $id): array
    {
        if ($id !== 0 && self::term($id) === null) {
            return [];
        }

        $below = [];
        foreach (self::tree() as [$term, $ancestors]) {
            if ($id === 0 || \in_array($id, $ancestors, true)) {
                $below[] = (int) $term->term_id;
            }
        }

        return $below;
    }

    /**
     * The category as an object with `id`, `title`, `slug`, `description`, `published` (always
     * 1) and `parent_id`; null for 0, which names no term here, and for an unknown id.
     */
    public function category(int $id): ?object
    {
        $term = self::term($id);
        if ($term === null) {
            return null;
        }

        return (object) [
            'id' => (int) $term->term_id,
            'title' => self::name($term),
            'slug' => (string) $term->slug,
            'description' => (string) $term->description,
            'published' => 1,
            'parent_id' => (int) $term->parent,
        ];
    }

    /**
     * The path of the lower category from the top of the tree, as Joomla walks it: every
     * category on it, the one the way starts at left out unless asked. A step has the address of
     * the category on the placement - below the page of the categories, the URL builder of the
     * plugin finds the page which shows it where the placement does not -, plain; '' where no
     * page of the categories shows it.
     */
    public function trail(int $from, int $to, int|string|null $placementId, bool $withFrom): array
    {
        if ($from === $to || self::term($to) === null) {
            return [];
        }

        $path = array_reverse(array_map('intval', get_ancestors($to, Taxonomies::CATEGORY, 'taxonomy')));
        $path[] = $to;

        $steps = [];
        foreach ($path as $id) {
            $step = self::term($id);
            if ($step !== null && ($withFrom || $id !== $from)) {
                $internal = 'index.php?option=com_eventgallery&view=categories&catid=' . $id . ($placementId !== null && $placementId !== '' ? '&Itemid=' . $placementId : '');
                $steps[] = [self::name($step), Container::urlBuilder()->url($internal, false)];
            }
        }

        return $steps;
    }

    /**
     * The categories whose parent is the category - for 0 those on the top, and a category whose
     * parent is gone -, by their name, in the shape of category().
     */
    public function children(int $id): array
    {
        if ($id !== 0 && self::term($id) === null) {
            return [];
        }

        $children = [];
        foreach (self::tree() as [$term, $ancestors]) {
            if (($ancestors === [] ? 0 : (int) end($ancestors)) === $id) {
                $children[] = $this->category((int) $term->term_id);
            }
        }

        return array_values(array_filter($children));
    }

    /**
     * The published events whose column `catid` names the category, or one below it where asked:
     * a term counts no events of the plugin itself (Setup\Taxonomies counts them for the column
     * of the term screen the same way). One statement of the query builder of the application,
     * every id bound.
     */
    public function galleryCount(int $id, bool $recursive): int
    {
        if (self::term($id) === null) {
            return 0;
        }
        $ids = $recursive ? array_merge([$id], $this->categoriesBelow($id)) : [$id];

        $database = Container::get(DatabaseInterface::class);
        $query = $database->getQuery(true)
            ->select('COUNT(*)')
            ->from($database->quoteName(FolderRecord::TABLE))
            ->where($database->quoteName('published') . ' = 1');
        $placeholders = [];
        foreach (array_keys($ids) as $index) {
            $placeholders[] = ':catid' . $index;
            // a parameter is bound to the variable, not to its value: each to its own element
            $query->bind(':catid' . $index, $ids[$index], ParameterType::INTEGER);
        }
        $query->where($database->quoteName('catid') . ' IN (' . implode(',', $placeholders) . ')');

        return (int) $database->setQuery($query)->loadResult();
    }

    /**
     * The name and the description of the term; a term has neither a text for the head nor a
     * robots of its own. Everything '' for 0 and an unknown id.
     */
    public function texts(int $id): array
    {
        $term = self::term($id);

        return [
            'title' => $term !== null ? self::name($term) : '',
            'description' => $term !== null ? (string) $term->description : '',
            'metadesc' => '',
            'metakey' => '',
            'robots' => '',
        ];
    }

    /**
     * The path of a category in an address: the slugs from the top of the tree down to it,
     * joined by `/` (`landscapes/islands`); '' for 0 and an unknown id. A category whose parent
     * is gone stands on the top, as in tree().
     */
    public function path(int $id): string
    {
        foreach (self::tree() as [$term, $ancestors]) {
            if ((int) $term->term_id === $id) {
                $slugs = [];
                foreach ($ancestors as $above) {
                    $slugs[] = (string) self::term($above)?->slug;
                }
                $slugs[] = (string) $term->slug;

                return implode('/', $slugs);
            }
        }

        return '';
    }

    /**
     * The category of a path as path() writes it, level by level by the slug below the level
     * above: null for a path no category has - an empty one, one with an empty level, a slug no
     * category below the level above has. WordPress stores a slug with a character beyond ASCII
     * as its escape in small letters (`%c3%bc`); a slug and a level are compared decoded, so the
     * escape in capitals a browser may send names the same category.
     */
    public function byPath(string $path): ?int
    {
        if ($path === '') {
            return null;
        }
        $children = [];
        foreach (self::tree() as [$term, $ancestors]) {
            $children[$ancestors === [] ? 0 : (int) end($ancestors)][rawurldecode((string) $term->slug)] = (int) $term->term_id;
        }

        $at = 0;
        foreach (explode('/', $path) as $level) {
            $slug = rawurldecode($level);
            if ($slug === '' || !isset($children[$at][$slug])) {
                return null;
            }
            $at = $children[$at][$slug];
        }

        return $at;
    }

    /**
     * The name of a term as plain text. WordPress stores a name escaped for HTML (its filters
     * write & as &amp;); a port hands out plain text, and the platform escapes where it prints.
     */
    public static function name(\WP_Term $term): string
    {
        return self::plain((string) $term->name);
    }

    /** A name as WordPress stores it, as plain text. */
    public static function plain(string $name): string
    {
        return wp_specialchars_decode($name, ENT_QUOTES);
    }

    /** The category term of an id; null for 0 and for an id which is none. */
    private static function term(int $id): ?\WP_Term
    {
        if ($id <= 0) {
            return null;
        }
        $term = get_term($id, Taxonomies::CATEGORY);

        return $term instanceof \WP_Term ? $term : null;
    }

    /**
     * Every category in the order of the tree - a category before the ones below it, siblings by
     * their name - each with the ids of the categories above it. A category whose parent is gone
     * stands on the top.
     *
     * @return array<int, array{0: \WP_Term, 1: int[]}>
     */
    public static function tree(): array
    {
        $terms = get_terms(['taxonomy' => Taxonomies::CATEGORY, 'hide_empty' => false, 'orderby' => 'name', 'order' => 'ASC']);
        if (!\is_array($terms)) {
            return [];
        }
        $terms = array_values(array_filter($terms, static fn ($term): bool => $term instanceof \WP_Term));

        $known = [];
        foreach ($terms as $term) {
            $known[(int) $term->term_id] = true;
        }
        $children = [];
        foreach ($terms as $term) {
            $parent = isset($known[(int) $term->parent]) ? (int) $term->parent : 0;
            $children[$parent][] = $term;
        }

        $tree = [];
        $walk = static function (int $parent, array $ancestors) use (&$walk, &$tree, $children): void {
            foreach ($children[$parent] ?? [] as $term) {
                $tree[] = [$term, $ancestors];
                $walk((int) $term->term_id, array_merge($ancestors, [(int) $term->term_id]));
            }
        };
        $walk(0, []);

        return $tree;
    }
}
