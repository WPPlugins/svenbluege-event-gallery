<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Addresses;

defined('ABSPATH') || exit;

/**
 * Teaches WordPress the addresses below the placement pages: the query variables, four
 * rewrite rules per placement page which shows events (a list, the page of the categories, the
 * page of one event - not the event access page, which has nothing below it) and five more for
 * the categories below the page of the categories, and what the canonical redirect of WordPress
 * may do with such an address.
 *
 * **The rules** are added in every request, on init, from the registry of the placements -
 * which costs no query: the registry is an option WordPress has in memory, with the path of
 * every placement page in it. WordPress keeps the rules of the site in an option of its own
 * and reads an address with those; a rule which is added on init joins them only when the
 * rules are flushed. Flushing is expensive and must not happen in every request, and a hook
 * of "a page was saved" is the wrong moment for it (the request which saves has added its
 * rules before the page changed). So the plugin keeps a **signature** of what its rules are
 * made of - the permalink structure, the front page, the id and the path of every placement
 * page - and flushes on init when the signature differs from the one it stored: once after a
 * placement was added, moved, renamed or removed, after the front page or the structure
 * changed, and after an update of the plugin which changes the rules (VERSION).
 *
 * **The canonical redirect** of WordPress (redirect_canonical()) knows the placement page
 * and not what is below it. Two of its answers are wrong for these addresses, both measured
 * (spike K1 of the WordPress plan):
 *
 * - below a placement which is the front page it sends `/event/<folder>/` to `/`;
 * - an address which is answered 404 and names a page (`page_id`, which every rule of ours
 *   does) is sent to that page: an unknown event would be a 301 to the list.
 *
 * For a request below a placement the plugin names the canonical address itself: no redirect
 * for the address as the plugin writes it, a redirect to it for every other way to write it
 * (without the slash at the end, with the query variables in place of the path), none at
 * all for a 404 and where permalinks are plain.
 */
final class Rules
{
    /** The option which holds the signature the rules were last flushed for. */
    public const SIGNATURE_OPTION = 'eventgallery_rules';

    /** Counted up when the rules of Address::rules() change, so that an update flushes them. */
    private const VERSION = 2;

    public static function register(): void
    {
        add_filter('query_vars', [self::class, 'variables']);
        // behind the post types and taxonomies of the site (10), in front of nothing which reads an address
        add_action('init', [self::class, 'add'], 20);
        add_filter('redirect_canonical', [self::class, 'canonical'], 10, 2);
    }

    /**
     * On query_vars: WordPress drops every variable of a request it was not told about.
     *
     * @param string[] $variables
     *
     * @return string[]
     */
    public static function variables($variables): array
    {
        return array_merge((array) $variables, Address::VARIABLES);
    }

    /**
     * On init: the rules of every placement page, and a flush when they are not the rules
     * WordPress stored.
     */
    public static function add(): void
    {
        $signature = [self::VERSION, (string) get_option('permalink_structure')];

        foreach (PlacementRegistry::pages() as $pageId => $placement) {
            if (!PlacementRegistry::hasAddressesBelow($placement)) {
                // the event access page: nothing stands below it, and no rule is made for it
                continue;
            }
            $path = self::path($pageId, $placement);
            $categories = $placement['view'] === 'categories';
            foreach (Address::rules($path, $pageId, $categories) as $pattern => $reads) {
                add_rewrite_rule($pattern, $reads, 'top');
            }
            // a page which becomes the page of the categories, or stops being it, has other rules
            $signature[] = $pageId . ':' . $path . ($categories ? ':categories' : '');
        }

        $signature = md5((string) wp_json_encode($signature));
        if (get_option(self::SIGNATURE_OPTION) !== $signature) {
            flush_rewrite_rules(false);
            update_option(self::SIGNATURE_OPTION, $signature, true);
        }
    }

    /**
     * The path of a placement page below the home address: '' for the front page of the site.
     *
     * @param array{path: string} $placement an entry of the registry
     */
    public static function path(int $pageId, array $placement): string
    {
        if (get_option('show_on_front') === 'page' && (int) get_option('page_on_front') === $pageId) {
            return '';
        }

        return $placement['path'];
    }

    /**
     * On redirect_canonical.
     *
     * @param string|false $redirect  where WordPress would send the visitor
     * @param string       $requested the address of the request
     *
     * @return string|false
     */
    public static function canonical($redirect, $requested)
    {
        $request = PageRequest::current();
        if ($request === null) {
            return $redirect;
        }
        if ($request->isNotFound()) {
            return false;
        }
        if (!$request->isBelowThePage()) {
            // the placement page itself: WordPress knows its address
            return $redirect;
        }
        if ((string) get_option('permalink_structure') === '') {
            return false;
        }

        $canonical = $request->url();
        $asked = (string) wp_parse_url((string) $requested, PHP_URL_PATH);
        $wanted = (string) wp_parse_url($canonical, PHP_URL_PATH);
        // The escapes of an address are the same in capitals and in small letters, and
        // WordPress asks a second time before it redirects - for the address it is about to
        // send the visitor to, with its escapes in small letters (redirect_canonical(), "protect
        // against chained redirects"). Compared letter for letter, the address of an event
        // `a+b` (`a%2Bb`) was another one than itself there, WordPress took that for a chain,
        // and the request with the variables was answered where it stood.
        if (self::withSmallEscapes($asked) === self::withSmallEscapes($wanted)) {
            return false;
        }

        // Another way to write it - without the slash at the end, or with the variables in
        // place of the path: the address as the plugin writes it, with what else the request
        // carried.
        $others = [];
        wp_parse_str((string) wp_parse_url((string) $requested, PHP_URL_QUERY), $others);
        $others = array_diff_key($others, array_flip(Address::VARIABLES), ['page_id' => 0]);

        return $others === [] ? $canonical : add_query_arg(urlencode_deep($others), $canonical);
    }

    /** A path with the escapes of its characters in small letters: `%2B` and `%2b` are one character. */
    private static function withSmallEscapes(string $path): string
    {
        return (string) preg_replace_callback('/%[0-9A-Fa-f]{2}/', static fn (array $escape): string => strtolower($escape[0]), $path);
    }
}
