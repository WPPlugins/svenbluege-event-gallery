<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Frontend;

use Svenbluege\Component\Eventgallery\Site\Library\Page\CategoriesPage;
use Svenbluege\Component\Eventgallery\Site\Library\Page\Head;
use Svenbluege\Component\Eventgallery\Site\Library\Page\NotFound;
use Svenbluege\Component\Eventgallery\Site\Library\Page\PageResult;
use Svenbluege\Component\Eventgallery\Site\Library\Page\Placement;
use Svenbluege\Component\Eventgallery\Site\Library\Page\Render;
use Svenbluege\Component\Eventgallery\Site\Library\View\Paging;
use Svenbluege\Eventgallery\WordPress\Addresses\PageRequest;
use Svenbluege\Eventgallery\WordPress\Addresses\PlacementRegistry;
use Svenbluege\Eventgallery\WordPress\Platform\WordPressTaxonomy;

defined('ABSPATH') || exit;

/**
 * The page of the categories on a page of WordPress: what `[eventgallery-categories]` shows -
 * the page of the categories of the Joomla component (the menu item "Categories - List"), with
 * the page which holds the shortcode in the place of the menu item.
 *
 * The page is assembled by the code the plugin shares with the component
 * (Library\Page\CategoriesPage) and printed by its templates (Pages, PageView). This class is the
 * WordPress shell around the assembler, as EventsList is around the page of the events:
 *
 * - **The options** (options()): the attributes of the shortcode, read by the rules of every
 *   shortcode of the plugin (Shortcodes), laid over the options of the site. The heading of the
 *   page is the theme's: the list prints none, and the heading of a category is left to the
 *   theme as well (PageView::THE_THEMES).
 * - **The category it starts at** (rootOf()): the attribute `category`, the path of the slugs of
 *   a category from the top (`landscapes/islands`); without one the root of the categories. A path
 *   no category has shows nothing on the page itself, and an editor is told why; whatever stands
 *   below the page is not found.
 * - **The answer** (answer()): registered with the request (Pages::register()), for the page
 *   and for a category below it (`<page>/category/<path>/`, Addresses\Address). It hands the
 *   assembler the list of the plugin - without the events it cannot show (EventsList::events())
 *   - and a paging which counts pages (`.../page/3/`); a page behind the last one is a 404, and
 *   the canonical address is the address the plugin writes for the page. Everybody sees the same
 *   page, as everybody sees the same list (Pages::asEverybody()). A category below the page is a
 *   page of its own: the assembler tells the document its title, which the theme prints as the
 *   heading in place of the title of the page, and its text.
 * - **Where it is shown** (showOnItsPage()): where the shortcode or the block
 *   `eventgallery/categories` (Blocks) stands, on the page of the request; anywhere else nothing,
 *   and a note for the editor. Below the page it prints the page of the request, whichever kind
 *   of page answers it (Pages::typeOf()): an event, its password form, an image.
 * - **The preview of the editor** (preview()): the page for the attributes of a block which is
 *   being edited, on a page which need not be a placement.
 */
final class CategoriesList implements PageType
{
    /** The shortcodes and blocks whose page this class answers. */
    public const SOURCES = [Shortcodes::CATEGORIES, Blocks::CATEGORIES];

    /** The page of the categories among the templates of the plugin (PageView::PAGES). */
    private const PAGE = 'categories/default';

    /** @var string|null the path of the category a page starts at which no category of the site has */
    private static ?string $noSuchCategory = null;

    /**
     * The options of a placement, from the attributes of the shortcode as they are written: the
     * values the shortcode keeps - not the category it starts at, which is no option of the site -
     * and no heading of the list: the title of the page is the H1, and the theme prints it.
     *
     * @param array<int|string, string> $attributes
     *
     * @return array<string, string>
     */
    public static function options(array $attributes): array
    {
        [$values] = Shortcodes::attributes(Shortcodes::CATEGORIES, $attributes);
        unset($values['category']);

        return ['show_page_heading' => '0'] + $values;
    }

    /**
     * The path of the category a placement starts at, as its shortcode or block reads it, without
     * a slash at its ends; '' for the root.
     *
     * @param array<string, mixed> $placement an entry of the registry, or `source` and `attributes`
     */
    public static function pathOf(array $placement): string
    {
        $attributes = (array) ($placement['attributes'] ?? []);
        if (($placement['source'] ?? '') === Blocks::CATEGORIES) {
            $attributes = Blocks::asShortcode(Blocks::CATEGORIES, $attributes);
        }
        [$values] = Shortcodes::attributes(Shortcodes::CATEGORIES, $attributes);

        return trim((string) ($values['category'] ?? ''), '/');
    }

    /**
     * The category a placement starts at: 0 for the root, the term of its path, null for a path
     * no category of the site has.
     *
     * @param array<string, mixed> $placement an entry of the registry, or `source` and `attributes`
     */
    public static function rootOf(array $placement): ?int
    {
        $path = self::pathOf($placement);

        return $path === '' ? 0 : (new WordPressTaxonomy())->byPath($path);
    }

    /**
     * The placement as the assemblers ask for it: a category tree, which says the category it
     * starts at as `catid` (`root` for the root), as the link of a menu item of Joomla says it.
     *
     * @param array<string, mixed> $placement an entry of the registry, or `source` and `attributes`
     */
    public static function placement(int $pageId, array $placement, int $root): Placement
    {
        return Placement::of($pageId, 'categories', PlacementRegistry::configuration($placement), ['view' => 'categories', 'catid' => $root === 0 ? 'root' : $root]);
    }

    /**
     * Whether this class answers a request: a category of a placement of this class - not an
     * event or an image below the page, not the placement of somebody else.
     */
    public static function answers(PageRequest $request): bool
    {
        return $request->view() === 'categories' && \in_array($request->placement['source'] ?? '', self::SOURCES, true);
    }

    public static function templateFor(PageRequest $request): string
    {
        return self::PAGE;
    }

    /**
     * The answer to a request for a category of a placement of this class; null for every other
     * request, and for the page itself where its category is none of the site (the page stays a
     * page of the site, and its editor is told why it shows no gallery).
     */
    public static function answer(PageRequest $request): ?PageResult
    {
        if (!self::answers($request)) {
            return null;
        }
        self::$noSuchCategory = null;

        $root = self::rootOf($request->placement);
        if ($root === null) {
            if ($request->isBelowThePage()) {
                return new NotFound('The page of the categories starts at no category of the site.');
            }
            self::$noSuchCategory = self::pathOf($request->placement);

            return null;
        }

        $placement = self::placement($request->page, $request->placement, $root);
        $result = Pages::asEverybody(static fn (): PageResult => EventsList::noting(static fn (): PageResult => (new CategoriesPage(new CategoriesListSource($request->number, $request->page)))->assemble($placement)));

        if (!$result instanceof Render) {
            return $result;
        }
        $shown = $result->property('paging');
        if ($request->number > 1 && (!$shown instanceof Paging || $shown->current() !== $request->number)) {
            // the assembler lands on the last page for an address behind it
            return new NotFound('The category has no page ' . $request->number . '.');
        }

        if (!$request->isACategory()) {
            // the page itself keeps the title of the page of the site, which the theme prints -
            // also where it starts at a category, whose name the assembler names as the title
            $result = self::withoutTheTitle($result);
        }

        // one address for the page: without a size, which a list does not take from its address
        $result->head()->setCanonical($request->url());

        return $result;
    }

    /** The answer with a head which says everything but a title. */
    private static function withoutTheTitle(Render $result): Render
    {
        $head = new Head();
        foreach ($result->head()->told() as $order) {
            $method = array_shift($order);
            if ($method !== 'setTitle') {
                $head->$method(...$order);
            }
        }

        return new Render($result->layout(), $result->properties(), $head);
    }

    /**
     * What the shortcode - or the block (Blocks) - prints: the page of the request where it is
     * the placement of the page, and nothing anywhere else. Who may edit the page reads below it
     * what the shortcode did not take of its attributes, which events the list left out, and why
     * nothing is shown where nothing is.
     *
     * @param array<int|string, string> $attributes as WordPress read them
     * @param bool                      $block      whether a block prints the page
     */
    public static function showOnItsPage(array $attributes, bool $block = false): string
    {
        // no gallery in a feed: it has neither the stylesheet nor the script
        if (is_feed()) {
            return '';
        }

        [, $notes] = Shortcodes::attributes(Shortcodes::CATEGORIES, $attributes);
        $html = '';

        // The page of the request is printed by what made the page its placement: of a block and
        // a shortcode on one page the first in its content (PlacementRegistry), and the other one
        // shows nothing.
        $request = PageRequest::current();
        $post = get_post();
        $isThePlacement = $request !== null
            && $post instanceof \WP_Post
            && $post->ID === $request->page
            && ($request->placement['source'] ?? '') === ($block ? Blocks::CATEGORIES : Shortcodes::CATEGORIES);

        if (!$isThePlacement) {
            $notes[] = $block ? Notice::categoriesBlockNeedsItsPage() : Notice::categoriesNeedTheirPage();
        } elseif (($type = Pages::typeOf($request)) !== null) {
            // a category, or what stands below the page: an event, its password form, an image
            [$html, $more] = $type::show($request);
            $notes = array_merge($notes, $more);
        }

        return $html . (Notice::isShown() ? Notice::of($notes) : '');
    }

    /**
     * What the placement prints for a category of the request: the page, and the notes for who
     * may edit the page - which events the list left out, a category the page starts at which
     * is none of the site.
     *
     * @return array{0: string, 1: string[]} the markup and the notes
     */
    public static function show(PageRequest $request): array
    {
        $notes = [];
        if (self::$noSuchCategory !== null) {
            $notes[] = Notice::noSuchCategory(self::$noSuchCategory);
        }
        if (!self::answers($request) || !$request->result() instanceof Render) {
            return ['', $notes];
        }

        [$html, $failure] = Pages::html($request, self::PAGE);
        if ($failure !== null) {
            $notes[] = Notice::failed($failure);
        }
        if (EventsList::leftOut() !== []) {
            $notes[] = Notice::leftOut(EventsList::leftOut());
        }

        return [$html, $notes];
    }

    /**
     * The page as the editor shows it while a block is edited (Blocks): the first page of the
     * category these attributes start at, assembled and printed by the code of the page, for the
     * reader of the preview and, as every list, as for a visitor who unlocked nothing. No request
     * leads to a placement here, and the page which is edited may not be one yet: the preview
     * asks neither. The addresses of its links are those of the page as it is saved now - the
     * editor lets nobody follow a link of a preview.
     *
     * @param array<int|string, string> $attributes as a shortcode would carry them
     * @param int                       $pageId     the page which is edited; 0 where the block
     *                                              stands in none (a widget, a template)
     */
    public static function preview(array $attributes, int $pageId): string
    {
        [, $notes] = Shortcodes::attributes(Shortcodes::CATEGORIES, $attributes);
        $html = '';

        try {
            $entry = ['source' => Shortcodes::CATEGORIES, 'attributes' => $attributes];
            $root = self::rootOf($entry);
            if ($root === null) {
                $notes[] = Notice::noSuchCategory(self::pathOf($entry));
            } else {
                $placement = self::placement($pageId, $entry, $root);
                // the sprite of the icons, whose address the icons learn with the bundle
                Assets::register();
                $html = Pages::asEverybody(static fn (): string => EventsList::noting(static function () use ($pageId, $placement): string {
                    $result = (new CategoriesPage(new CategoriesListSource(1, $pageId)))->assemble($placement);

                    return $result instanceof Render ? (new PageView($result->properties()))->render(self::PAGE) : '';
                }));
                if (EventsList::leftOut() !== []) {
                    $notes[] = Notice::leftOut(EventsList::leftOut());
                }
            }
        } catch (\Throwable $error) {
            $html = '';
            $notes[] = Notice::failed($error->getMessage() !== '' ? $error->getMessage() : \get_class($error));
        }

        return $html . (Notice::isShown() ? Notice::of($notes) : '');
    }
}
