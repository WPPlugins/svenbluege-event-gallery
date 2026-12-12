<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Platform;

use Svenbluege\Component\Eventgallery\Site\Library\Factory\FolderFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\Folder;
use Svenbluege\Component\Eventgallery\Site\Library\Port\PlacementsInterface;
use Svenbluege\Eventgallery\WordPress\Addresses\PlacementRegistry;
use Svenbluege\Eventgallery\WordPress\Frontend\CategoriesList;

defined('ABSPATH') || exit;

/**
 * The placements on WordPress: the published pages which hold a list of events, the page of the
 * categories, one event or a page which shows no event (Addresses\PlacementRegistry).
 *
 * A placement is an object with what the port asks for - `id`, the id of the page, and
 * `query['view']`, `events`, `categories`, `event` or `eventaccess` - and with what the plugin
 * adds: `query['folder']` for the placement of one event, `query['catid']` for the page of the
 * categories (the category it starts at, `root` for the root), `attributes` (the attributes of
 * its shortcode or block, the options of the placement) and `source` (the name of that shortcode
 * or block).
 *
 * A list of the plugin is limited to no category and no tags (decision D22), and the plugin has
 * one language: a list shows every event, and the tags and the language of a question are not
 * read. The page of the categories shows the categories at and below the category it starts at.
 */
final class WordPressPlacements implements PlacementsInterface
{
    /**
     * The page which shows exactly this event; else the page "Galleries" of the site
     * (PlacementRegistry::DEFAULT_OPTION) while it holds a list, or the page of the categories
     * which shows the category of the event; else the oldest page with a list; else the oldest
     * page of the categories which shows the category of the event; else none - the event has
     * no address then. An event access page shows no event and is never the answer. The
     * category of the event is the one the caller names, else the one the event has; an event
     * without one - and a question which names no event - is shown by a page of the categories
     * which starts at the root.
     */
    public function ofEvent(string $folderName, ?array $tags = null, int|string|null $categoryId = null, ?string $language = null): ?object
    {
        $pages = PlacementRegistry::pages();

        if ($folderName !== '') {
            foreach ($pages as $id => $placement) {
                if ($placement['view'] === 'event' && $placement['folder'] === $folderName) {
                    return self::placement($id, $placement);
                }
            }
        }

        // the category of the event is read only where a page of the categories is asked
        $category = static fn (): int => $categoryId === null ? self::categoryOf($folderName) : self::idOf($categoryId);

        $default = PlacementRegistry::defaultPage();
        if (isset($pages[$default]) && ($pages[$default]['view'] === 'events' || ($pages[$default]['view'] === 'categories' && self::showsCategory($pages[$default], $category())))) {
            return self::placement($default, $pages[$default]);
        }

        foreach ($pages as $id => $placement) {
            if ($placement['view'] === 'events') {
                return self::placement($id, $placement);
            }
        }

        foreach ($pages as $id => $placement) {
            if ($placement['view'] === 'categories' && self::showsCategory($placement, $category())) {
                return self::placement($id, $placement);
            }
        }

        return null;
    }

    /**
     * The page of the categories which shows a category: the one which starts at it or at a
     * category above it - the page "Galleries" of the site first, then the oldest. None for a
     * category which does not exist; the root is shown by a page which starts at the root.
     */
    public function ofCategory(int|string|null $categoryId): ?object
    {
        $category = self::idOf($categoryId);
        if ($category > 0 && !(new WordPressTaxonomy())->hasCategory($category)) {
            return null;
        }

        $pages = PlacementRegistry::pages();
        $default = PlacementRegistry::defaultPage();
        if (isset($pages[$default]) && self::showsCategory($pages[$default], $category)) {
            return self::placement($default, $pages[$default]);
        }
        foreach ($pages as $id => $placement) {
            if (self::showsCategory($placement, $category)) {
                return self::placement($id, $placement);
            }
        }

        return null;
    }

    /**
     * Whether a placement is a page of the categories which shows the category: one which starts
     * at the root, at the category, or at a category above it.
     *
     * @param array<string, mixed> $placement an entry of the registry
     * @param int                  $category  the category; 0 for the root
     */
    public static function showsCategory(array $placement, int $category): bool
    {
        if ($placement['view'] !== 'categories') {
            return false;
        }
        $root = CategoriesList::rootOf($placement);
        if ($root === null) {
            // a page which starts at no category of the site shows nothing
            return false;
        }

        return $root === 0 || $root === $category || \in_array($category, (new WordPressTaxonomy())->categoriesBelow($root), true);
    }

    /** A category as the port names it: none, 0 and `root` are the root, 0. */
    private static function idOf(int|string|null $categoryId): int
    {
        return $categoryId === null || $categoryId === 'root' ? 0 : max(0, (int) $categoryId);
    }

    /** The category of an event by its folder name; 0 for none, and for an event the plugin cannot read. */
    private static function categoryOf(string $folderName): int
    {
        if ($folderName === '') {
            return 0;
        }
        try {
            $event = FolderFactory::getInstance()->getFolder($folderName);
        } catch (\Throwable $error) {
            // an event whose class the plugin does not hold has no category it can show
            return 0;
        }

        return $event instanceof Folder ? max(0, (int) $event->getCategoryId()) : 0;
    }

    /**
     * @param array<string, mixed> $placement an entry of the registry
     */
    private static function placement(int $pageId, array $placement): object
    {
        $query = ['view' => $placement['view']];
        if ($placement['view'] === 'event') {
            $query['folder'] = $placement['folder'];
        }
        if ($placement['view'] === 'categories') {
            $root = (int) CategoriesList::rootOf($placement);
            $query['catid'] = $root === 0 ? 'root' : $root;
        }

        return (object) [
            'id' => $pageId,
            'query' => $query,
            'attributes' => $placement['attributes'],
            'source' => $placement['source'],
        ];
    }
}
