<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Setup;

use Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface;
use Svenbluege\Eventgallery\Vendor\Joomla\Database\ParameterType;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\FolderRecord;

defined('ABSPATH') || exit;

/**
 * The categories and the tags of the events on WordPress: two taxonomies of the object type
 * `eventgallery_event` (D22 of the WordPress edition; architecture/wordpress-data.md,
 * "Categories and tags").
 *
 * - `eventgallery_category` is a tree, as the categories of Joomla are; an event names its
 *   category in its column `catid`, the id of the term.
 * - `eventgallery_tag` is flat, as the tags of posts are; an event has its tags as relationships
 *   of WordPress, the id of the event as the object.
 *
 * Neither is public: no archive, no address, no query variable, no REST API, no column or box
 * on a screen of posts. The site shows a category through the pages of Event Gallery only. The
 * term screens of WordPress (edit-tags.php) are their screens, below the menu of Event Gallery
 * (Admin\Screens::menu()), for who may manage Event Gallery; editing a term needs the action
 * core.edit, deleting one core.delete, as for an event (Setup\Capabilities).
 *
 * WordPress counts the posts of a term in the column Count of a term screen, by the post type of
 * the screen - there is none here, so the column is replaced by the column Events: the events of
 * a category by their column catid, of a tag by its relationships, counted when the screen is
 * drawn.
 */
final class Taxonomies
{
    public const CATEGORY = 'eventgallery_category';

    public const TAG = 'eventgallery_tag';

    /** The object type of both: an event, by the id of its row. */
    public const OBJECT_TYPE = 'eventgallery_event';

    /** The column of a term screen which counts the events. */
    public const EVENTS_COLUMN = 'eventgallery_events';

    /** @var array<string, array<int, int>>|null the events per term, by taxonomy, counted once per request */
    private static ?array $counts = null;

    public static function register(): void
    {
        // the plugin boots on plugins_loaded, before init, where WordPress wants a taxonomy registered
        add_action('init', [self::class, 'registerTaxonomies']);

        foreach ([self::CATEGORY, self::TAG] as $taxonomy) {
            add_filter('manage_edit-' . $taxonomy . '_columns', [self::class, 'columns']);
            add_filter('manage_' . $taxonomy . '_custom_column', [self::class, 'column'], 10, 3);
        }
    }

    public static function registerTaxonomies(): void
    {
        if (taxonomy_exists(self::CATEGORY)) {
            return;
        }

        register_taxonomy(self::CATEGORY, self::OBJECT_TYPE, self::arguments(true, [
            'name' => __('Categories', 'svenbluege-event-gallery'),
            'singular_name' => __('Category', 'svenbluege-event-gallery'),
            'menu_name' => __('Categories', 'svenbluege-event-gallery'),
            'all_items' => __('All Categories', 'svenbluege-event-gallery'),
            'edit_item' => __('Edit Category', 'svenbluege-event-gallery'),
            'view_item' => __('View Category', 'svenbluege-event-gallery'),
            'update_item' => __('Update Category', 'svenbluege-event-gallery'),
            'add_new_item' => __('Add New Category', 'svenbluege-event-gallery'),
            'new_item_name' => __('New Category Name', 'svenbluege-event-gallery'),
            'parent_item' => __('Parent Category', 'svenbluege-event-gallery'),
            'parent_item_colon' => __('Parent Category:', 'svenbluege-event-gallery'),
            'search_items' => __('Search Categories', 'svenbluege-event-gallery'),
            'not_found' => __('No categories found.', 'svenbluege-event-gallery'),
            'no_terms' => __('No categories', 'svenbluege-event-gallery'),
            'back_to_items' => __('&larr; Go to Categories', 'svenbluege-event-gallery'),
        ]));
        register_taxonomy(self::TAG, self::OBJECT_TYPE, self::arguments(false, [
            'name' => __('Tags', 'svenbluege-event-gallery'),
            'singular_name' => __('Tag', 'svenbluege-event-gallery'),
            'menu_name' => __('Tags', 'svenbluege-event-gallery'),
            'all_items' => __('All Tags', 'svenbluege-event-gallery'),
            'edit_item' => __('Edit Tag', 'svenbluege-event-gallery'),
            'view_item' => __('View Tag', 'svenbluege-event-gallery'),
            'update_item' => __('Update Tag', 'svenbluege-event-gallery'),
            'add_new_item' => __('Add New Tag', 'svenbluege-event-gallery'),
            'new_item_name' => __('New Tag Name', 'svenbluege-event-gallery'),
            'search_items' => __('Search Tags', 'svenbluege-event-gallery'),
            'not_found' => __('No tags found.', 'svenbluege-event-gallery'),
            'no_terms' => __('No tags', 'svenbluege-event-gallery'),
            'back_to_items' => __('&larr; Go to Tags', 'svenbluege-event-gallery'),
            // no cloud of the popular tags on the term screen: it links to the posts of a tag
            'popular_items' => null,
        ]));
    }

    /**
     * What both taxonomies are: a screen of their own and nothing else.
     *
     * @param array<string, string|null> $labels
     *
     * @return array<string, mixed>
     */
    private static function arguments(bool $hierarchical, array $labels): array
    {
        return [
            'labels' => $labels,
            'hierarchical' => $hierarchical,
            'public' => false,
            'publicly_queryable' => false,
            'show_ui' => true,
            'show_in_menu' => false,
            'show_in_nav_menus' => false,
            'show_tagcloud' => false,
            'show_in_quick_edit' => false,
            'show_admin_column' => false,
            'meta_box_cb' => false,
            'show_in_rest' => false,
            'rewrite' => false,
            'query_var' => false,
            'capabilities' => [
                'manage_terms' => Capabilities::MANAGE,
                'edit_terms' => Capabilities::EDIT,
                'delete_terms' => Capabilities::DELETE,
                'assign_terms' => Capabilities::EDIT,
            ],
        ];
    }

    /**
     * The columns of a term screen: Events in the place of Count, which reads the post type of
     * the screen.
     *
     * @param array<string, string> $columns
     *
     * @return array<string, string>
     */
    public static function columns(array $columns): array
    {
        unset($columns['posts']);
        $columns[self::EVENTS_COLUMN] = __('Events', 'svenbluege-event-gallery');

        return $columns;
    }

    /**
     * The cell of the column Events: the number of events of the term. A column of another plugin
     * keeps what it was given.
     *
     * @param string $content what the filter was given
     * @param string $column  the name of the column
     * @param int    $termId  the term of the row
     */
    public static function column($content, $column, $termId): string
    {
        if ($column !== self::EVENTS_COLUMN) {
            return (string) $content;
        }

        $taxonomy = current_filter() === 'manage_' . self::TAG . '_custom_column' ? self::TAG : self::CATEGORY;

        return number_format_i18n(self::eventsOf($taxonomy, (int) $termId));
    }

    /** The number of events of a term: of a category by the column catid, of a tag by its relationships. */
    public static function eventsOf(string $taxonomy, int $termId): int
    {
        if (self::$counts === null || !isset(self::$counts[$taxonomy])) {
            self::$counts[$taxonomy] = $taxonomy === self::TAG ? self::countTags() : self::countCategories();
        }

        return self::$counts[$taxonomy][$termId] ?? 0;
    }

    /** Forgets the counts of the request: a test, or a request which changed the events. */
    public static function forgetCounts(): void
    {
        self::$counts = null;
    }

    /** @return array<int, int> the events per category, by the term id */
    private static function countCategories(): array
    {
        $database = Container::get(DatabaseInterface::class);
        $rows = $database->setQuery(
            $database->getQuery(true)
                ->select([$database->quoteName('catid'), 'COUNT(*) AS ' . $database->quoteName('events')])
                ->from($database->quoteName(FolderRecord::TABLE))
                ->where($database->quoteName('catid') . ' > 0')
                ->group($database->quoteName('catid'))
        )->loadObjectList();

        $counts = [];
        foreach ($rows as $row) {
            $counts[(int) $row->catid] = (int) $row->events;
        }

        return $counts;
    }

    /** @return array<int, int> the events per tag, by the term id: relationships of an event which exists */
    private static function countTags(): array
    {
        $database = Container::get(DatabaseInterface::class);
        $taxonomy = self::TAG;
        $rows = $database->setQuery(
            $database->getQuery(true)
                ->select([$database->quoteName('tt.term_id'), 'COUNT(*) AS ' . $database->quoteName('events')])
                ->from($database->quoteName('#__term_relationships', 'r'))
                ->join('INNER', $database->quoteName('#__term_taxonomy', 'tt'), $database->quoteName('tt.term_taxonomy_id') . ' = ' . $database->quoteName('r.term_taxonomy_id'))
                ->join('INNER', $database->quoteName(FolderRecord::TABLE, 'f'), $database->quoteName('f.id') . ' = ' . $database->quoteName('r.object_id'))
                ->where($database->quoteName('tt.taxonomy') . ' = :taxonomy')
                ->group($database->quoteName('tt.term_id'))
                ->bind(':taxonomy', $taxonomy, ParameterType::STRING)
        )->loadObjectList();

        $counts = [];
        foreach ($rows as $row) {
            $counts[(int) $row->term_id] = (int) $row->events;
        }

        return $counts;
    }
}
