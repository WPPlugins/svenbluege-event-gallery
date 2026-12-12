<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Addresses;

// The name the library has in the sources and on Joomla; the build rewrites it.
use Svenbluege\Eventgallery\Vendor\Joomla\Registry\Registry;
use Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main;
use Svenbluege\Eventgallery\WordPress\Frontend\Shortcodes;

defined('ABSPATH') || exit;

/**
 * The placements of the site: which pages show a list of events, one event, the event access
 * page or the cart, and with which attributes.
 *
 * A placement is a published page whose content holds a shortcode or a block of Event
 * Gallery which shows a list of events, the page of an event, the event access page or the
 * cart - what
 * a menu item of the component is on Joomla. Events get their addresses below such a page (Address), so every
 * request has to know the placement pages before WordPress reads its address: the rewrite
 * rules are made of them (Rules). Reading the content of all pages in every request is out
 * of the question, so the registry is kept in **one option WordPress loads with its other
 * options** (OPTION), and written anew whenever a page is saved, trashed, restored or deleted.
 *
 * **Who is a placement** is said by the shortcodes and blocks themselves: the code which
 * brings a shortcode or a block declares its name here, with what it shows - shortcode() and
 * block(), once, when the plugin starts. The reader of this class finds the declared names in
 * the content of a page and keeps the attributes they were written with: they are the
 * options of the placement, laid over the options of the site (configuration()), as the
 * parameters of a menu item are on Joomla - read by the rules of the shortcode or block
 * (readWith(): an attribute it does not know and a value an attribute does not take are no
 * option). A page with several of them is the placement of the first one in its content. A
 * shortcode or block can be a placement with some of its attributes only: `[eventgallery
 * event="..." mode="page"]` is the page of an event, every other `[eventgallery]` a tag in a
 * text (shortcode(), $when).
 *
 * An entry of the registry, by the id of its page:
 *
 * - `view`: `events` (a list of events), `categories` (the page of the categories: a category
 *   tree with the events of each category), `event` (one event), `cart` (the cart page, which shows
 *   no event either), `checkout` (the checkout page, nor this one), `orders` (the page of the tracking and of the orders, likewise) or `eventaccess` (the event
 *   access page, which shows no event: nothing has an address below it - hasAddressesBelow());
 * - `folder`: the folder name of the event of a placement of one event, else '';
 * - `source`: the name of the shortcode or block which makes the page a placement;
 * - `attributes`: the attributes it was written with, name => value;
 * - `path`: the path of the page below the home address (get_page_uri()), which the rules
 *   are made of. It changes when the page or a page above it gets another slug or parent,
 *   so every save of any page looks at the paths of all placements.
 *
 * One page can be named the default (DEFAULT_OPTION): the page "Galleries" the command
 * `wp eventgallery page create` made. An event which no page shows on its own is shown
 * there (Platform\WordPressPlacements).
 */
final class PlacementRegistry
{
    /** The option which holds the registry; loaded with the options of the site. */
    public const OPTION = 'eventgallery_placements';

    /** The option which holds the id of the page "Galleries" of the site. */
    public const DEFAULT_OPTION = 'eventgallery_page_galleries';

    /** What a placement can show. */
    public const VIEWS = ['events', 'categories', 'event', 'eventaccess', 'cart', 'checkout', 'orders'];

    /**
     * The placements which show no event: the cart page, the checkout page, the orders page, and the event access page,
     * which takes a password and sends the visitor to the page of an event somewhere else.
     */
    private const WITHOUT_EVENTS = ['eventaccess', 'cart', 'checkout', 'orders'];

    /** @var array<string, array{view: string, event: string, when: ?callable}> the shortcodes which make a page a placement */
    private static array $shortcodes = [];

    /** @var array<string, array{view: string, event: string, when: ?callable}> the blocks which do */
    private static array $blocks = [];

    /** @var array<string, callable> by the name of a shortcode or block: what makes options of its attributes */
    private static array $readers = [];

    /**
     * A shortcode makes the page it stands on a placement.
     *
     * @param string $name           the name of the shortcode, `eventgallery-events`
     * @param string $view           what it shows: one of VIEWS
     * @param string $eventAttribute for `event`: the attribute which carries the folder name
     * @param null|callable(array<string, string>): bool $when for a shortcode which is a
     *        placement only with some of its attributes - `[eventgallery mode="page"]` is the
     *        page of an event, `[eventgallery]` a tag in a text -: whether the attributes, as
     *        they are written, make it one. Without it every use of the shortcode does
     */
    public static function shortcode(string $name, string $view, string $eventAttribute = '', ?callable $when = null): void
    {
        self::$shortcodes[$name] = self::declared($view, $eventAttribute, $when);
    }

    /**
     * A block makes the page it stands on a placement.
     *
     * @param string $name           the name of the block, `eventgallery/events`
     * @param string $view           what it shows: one of VIEWS
     * @param string $eventAttribute for `event`: the attribute which carries the folder name
     * @param null|callable(array<string, string>): bool $when as for a shortcode
     */
    public static function block(string $name, string $view, string $eventAttribute = '', ?callable $when = null): void
    {
        self::$blocks[$name] = self::declared($view, $eventAttribute, $when);
    }

    /**
     * How the attributes of a shortcode or block become the options of its placement: the
     * attributes are kept as they are written (an entry of the registry is what the page
     * holds), and whoever asks for the options of a placement gets them through this reader
     * (configuration()). The shortcode reads its attributes with the same rules when it is
     * rendered, so what an editor is told about an attribute and what the addresses of the
     * placement are made with is one reading. A shortcode or block without a reader hands its
     * attributes over as they are.
     *
     * @param string                                               $name    the name of the shortcode or block
     * @param callable(array<string, string>): array<string, mixed> $options the options of the placement for the
     *                                                                       attributes as they are written
     */
    public static function readWith(string $name, callable $options): void
    {
        self::$readers[$name] = $options;
    }

    /** @return array{view: string, event: string, when: ?callable} */
    private static function declared(string $view, string $eventAttribute, ?callable $when): array
    {
        if (!\in_array($view, self::VIEWS, true) || ($view === 'event') !== ($eventAttribute !== '')) {
            throw new \InvalidArgumentException('A placement shows "events", "categories", an "event" named by an attribute, or a page which shows no event.');
        }

        return ['view' => $view, 'event' => $eventAttribute, 'when' => $when];
    }

    /**
     * Keeps the registry in step with the pages of the site. Called when the plugin starts.
     */
    public static function register(): void
    {
        // A page which was saved - made, changed, published, withdrawn, trashed, restored:
        // each of them saves the page.
        add_action('save_post_page', [self::class, 'pageSaved'], 10, 1);
        // A page which was deleted for good. WordPress still has it in memory while it says
        // so, so this page is not asked what it is.
        add_action('deleted_post', [self::class, 'pageDeleted'], 10, 1);
    }

    /**
     * On save_post_page.
     *
     * @param int|string $pageId
     */
    public static function pageSaved($pageId): void
    {
        self::follow((int) $pageId, self::entryOf((int) $pageId));
    }

    /**
     * On deleted_post.
     *
     * @param int|string $postId
     */
    public static function pageDeleted($postId): void
    {
        if (isset(self::pages()[(int) $postId])) {
            self::follow((int) $postId, null);
        }
    }

    /**
     * @param array<string, mixed>|null $entry what the page is now, null for no placement
     */
    private static function follow(int $pageId, ?array $entry): void
    {
        $pages = self::pages();
        if ($entry === null && $pages === []) {
            // a site without a placement saves a page which is none: nothing to follow
            return;
        }
        if ($entry === null) {
            unset($pages[$pageId]);
        } else {
            $pages[$pageId] = $entry;
        }

        // the saved page may be one above a placement: its slug is a part of their paths
        foreach ($pages as $id => $known) {
            if ($id !== $pageId) {
                $pages[$id]['path'] = (string) get_page_uri($id);
            }
        }
        ksort($pages);
        if ($pages !== self::pages()) {
            self::write($pages);
        }
    }

    /**
     * The placements of the site, by the id of their page, the oldest page first.
     *
     * @return array<int, array{view: string, folder: string, source: string, attributes: array<string, string>, path: string}>
     */
    public static function pages(): array
    {
        $stored = get_option(self::OPTION, null);

        // never read yet - a new site, an update from a version without addresses -, or read
        // for other shortcodes and blocks than this version of the plugin knows
        if (!\is_array($stored) || ($stored['for'] ?? null) !== self::names() || !\is_array($stored['pages'] ?? null)) {
            return self::rebuild();
        }

        return $stored['pages'];
    }

    /**
     * The placement of a page.
     *
     * @return array{view: string, folder: string, source: string, attributes: array<string, string>, path: string}|null
     *         null for a page which is none
     */
    public static function of(int $pageId): ?array
    {
        return self::pages()[$pageId] ?? null;
    }

    /**
     * Whether events and pages have addresses below the page of a placement: below a list and
     * below the page of one event, not below an event access page. Who makes the rules of the
     * addresses, lists the pages of the galleries or looks for a page which shows an event
     * asks here.
     *
     * @param array{view: string} $placement an entry of the registry
     */
    public static function hasAddressesBelow(array $placement): bool
    {
        return !\in_array($placement['view'], self::WITHOUT_EVENTS, true);
    }

    /**
     * Whether a placement shows an event: a list and the page of the categories show every
     * event, the page of one event that event and no other, an event access page none. The one rule for every address
     * which names an event below a page - the request (PageRequest::namesAnotherEvent()), the
     * addresses the plugin writes (Platform\WordPressUrlBuilder) and the share dialog
     * (Rest\ShareRoute).
     *
     * @param array{view: string, folder?: string} $placement an entry of the registry
     * @param string                               $folder    the folder name of the event
     */
    public static function shows(array $placement, string $folder): bool
    {
        if (!self::hasAddressesBelow($placement)) {
            return false;
        }

        return $placement['view'] !== 'event' || (string) ($placement['folder'] ?? '') === $folder;
    }

    /**
     * The id of the first page which shows something - `eventaccess` for the event access
     * page of the site -, the oldest page first; 0 for none.
     *
     * @param string $view one of VIEWS
     */
    public static function firstOf(string $view): int
    {
        foreach (self::pages() as $id => $placement) {
            if ($placement['view'] === $view) {
                return (int) $id;
            }
        }

        return 0;
    }

    /**
     * The id of the page "Galleries" of the site, 0 when none was made or it is gone.
     */
    public static function defaultPage(): int
    {
        return max(0, (int) get_option(self::DEFAULT_OPTION, 0));
    }

    /**
     * The options of a placement: the options of the site with the attributes of its
     * shortcode or block on top, as that shortcode or block reads them (readWith()).
     *
     * @param array{attributes: array<string, string>} $placement an entry of the registry
     */
    public static function configuration(array $placement): Main
    {
        $read = self::$readers[(string) ($placement['source'] ?? '')] ?? null;

        return Main::getInstance(new Registry($read !== null ? $read($placement['attributes']) : $placement['attributes']));
    }

    /**
     * Reads the content of every published page anew. The pages which can be a placement
     * name Event Gallery in their content - every shortcode and block of the plugin does -,
     * so only those are read.
     *
     * @return array<int, array{view: string, folder: string, source: string, attributes: array<string, string>, path: string}>
     */
    public static function rebuild(): array
    {
        $candidates = get_posts([
            'post_type' => 'page',
            'post_status' => 'publish',
            'numberposts' => -1,
            'fields' => 'ids',
            's' => 'eventgallery',
            'search_columns' => ['post_content'],
            'orderby' => 'ID',
            'order' => 'ASC',
        ]);

        $pages = [];
        foreach ($candidates as $id) {
            $entry = self::entryOf((int) $id);
            if ($entry !== null) {
                $pages[(int) $id] = $entry;
            }
        }
        self::write($pages);

        return $pages;
    }

    /**
     * What the content of a page makes of it: the first shortcode or block in it which was
     * declared, with its attributes.
     *
     * @return array{view: string, folder: string, source: string, attributes: array<string, string>}|null
     *         null for a content which holds none
     */
    public static function read(string $content): ?array
    {
        if ((self::$shortcodes === [] && self::$blocks === []) || !str_contains($content, 'eventgallery')) {
            return null;
        }

        return self::firstIn(parse_blocks($content));
    }

    /**
     * @param array<int, array<string, mixed>> $blocks as parse_blocks() answers them
     *
     * @return array{view: string, folder: string, source: string, attributes: array<string, string>}|null
     */
    private static function firstIn(array $blocks): ?array
    {
        foreach ($blocks as $block) {
            $name = (string) ($block['blockName'] ?? '');
            if (isset(self::$blocks[$name])) {
                $found = self::placement($name, self::$blocks[$name], (array) ($block['attrs'] ?? []));
                if ($found !== null) {
                    return $found;
                }
                continue;
            }
            if (!empty($block['innerBlocks'])) {
                // a block which holds blocks: columns, a group
                $found = self::firstIn((array) $block['innerBlocks']);
            } else {
                // a text: the content of a page of the classic editor, a shortcode block, a paragraph
                $found = self::firstShortcodeIn((string) ($block['innerHTML'] ?? ''));
            }
            if ($found !== null) {
                return $found;
            }
        }

        return null;
    }

    /**
     * @return array{view: string, folder: string, source: string, attributes: array<string, string>}|null
     */
    private static function firstShortcodeIn(string $text): ?array
    {
        if (self::$shortcodes === [] || !str_contains($text, '[')) {
            return null;
        }
        if (!preg_match_all('/' . get_shortcode_regex(array_keys(self::$shortcodes)) . '/', $text, $found, PREG_SET_ORDER)) {
            return null;
        }
        foreach ($found as $shortcode) {
            // [[eventgallery-events]] is how an editor writes the shortcode as a text
            if ($shortcode[1] === '[' && $shortcode[6] === ']') {
                continue;
            }
            $attributes = shortcode_parse_atts($shortcode[3]);
            $placement = self::placement($shortcode[2], self::$shortcodes[$shortcode[2]], \is_array($attributes) ? $attributes : []);
            if ($placement !== null) {
                return $placement;
            }
        }

        return null;
    }

    /**
     * @param array{view: string, event: string, when: ?callable} $declared
     * @param array<int|string, mixed>                            $attributes
     *
     * @return array{view: string, folder: string, source: string, attributes: array<string, string>}|null
     *         null for a use of the shortcode or block which is no placement (shortcode(), $when)
     */
    private static function placement(string $source, array $declared, array $attributes): ?array
    {
        $kept = [];
        foreach ($attributes as $name => $value) {
            // a word without a value comes under a number, and a block may carry a list: neither
            // is an option. Nor is a number with a fraction or an exponent: the comment of a
            // block may carry the folder name of an event as a whole number, which is the text
            // of its digits (Frontend\Blocks::render() reads it the same way), but `1e5` is
            // not the event `100000` and `2024.0` not the event `2024`.
            if (\is_string($name) && \is_scalar($value) && !\is_float($value)) {
                $kept[$name] = \is_bool($value) ? ($value ? '1' : '0') : (string) $value;
            }
        }
        if ($declared['when'] !== null && !($declared['when'])($kept)) {
            return null;
        }

        return [
            'view' => $declared['view'],
            // The name of the event as the tag itself reads it (Frontend\Shortcodes::named()):
            // without curly quotes, and `&amp;` as the ampersand. WordPress writes an ampersand
            // as that entity when a page is saved by who may not write any markup - in the
            // text of a shortcode and in a text of the comment of a block alike.
            'folder' => $declared['event'] === '' ? '' : Shortcodes::named((string) ($kept[$declared['event']] ?? '')),
            'source' => $source,
            'attributes' => $kept,
        ];
    }

    /**
     * The entry of a page as it is now: null for a page which is not published, is no page,
     * is gone, holds no placement, or holds the placement of an event without naming one.
     *
     * @return array{view: string, folder: string, source: string, attributes: array<string, string>, path: string}|null
     */
    private static function entryOf(int $pageId): ?array
    {
        $page = get_post($pageId);
        if (!$page instanceof \WP_Post || $page->post_type !== 'page' || $page->post_status !== 'publish') {
            return null;
        }
        $entry = self::read((string) $page->post_content);
        if ($entry === null || ($entry['view'] === 'event' && $entry['folder'] === '')) {
            return null;
        }

        return $entry + ['path' => (string) get_page_uri($page)];
    }

    /** @param array<int, array<string, mixed>> $pages */
    private static function write(array $pages): void
    {
        update_option(self::OPTION, ['for' => self::names(), 'pages' => $pages], true);
    }

    /** The names the registry was read for: a new name makes the stored registry an old one. */
    private static function names(): string
    {
        $names = array_merge(array_keys(self::$shortcodes), array_keys(self::$blocks));
        sort($names);

        return implode(',', $names);
    }
}
