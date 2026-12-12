<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Sitemap;

use Svenbluege\Eventgallery\WordPress\Addresses\PlacementRegistry;
use Svenbluege\Eventgallery\WordPress\Platform\WordPressSettings;
use Svenbluege\Eventgallery\WordPress\Plugin;

defined('ABSPATH') || exit;

/**
 * The events of the site in the sitemap: of WordPress core, of Yoast SEO or of Rank Math -
 * whichever of the three writes the sitemap of the site
 * (source/documentation_internal/decisions/wordpress-seo-and-sitemaps.md).
 *
 * An event is no post: it lives at an address below a page of the site
 * (`<list>/event/<folder>/`), and a sitemap lists posts, terms and users. Without this class
 * a search engine learns of an event only by following the links of a list.
 *
 * **Exactly one sitemap lists an event.** Each of the three is answered through its own way
 * in, and only the one which is in charge asks:
 *
 * | Who writes the sitemap | The way in                                                     | The address                       |
 * |------------------------|----------------------------------------------------------------|-----------------------------------|
 * | WordPress core         | a provider, registered on `wp_sitemaps_init` (CoreProvider)    | `wp-sitemap-eventgallery-1.xml`   |
 * | Yoast SEO              | the action `wpseo_do_sitemap_eventgallery-events` and the      | `eventgallery-events-sitemap.xml` |
 * |                        | filter `wpseo_sitemap_index` - what `register_sitemap()` adds  |                                   |
 * | Rank Math              | the filter `rank_math/sitemap/providers` (Provider)            | `eventgallery-events-sitemap.xml` |
 *
 * Both plugins switch the sitemap of core off while their own is on (`wp_sitemaps_enabled`),
 * and core's comes back when theirs is switched off: the provider of core is registered only
 * while core's sitemaps are on, and the hooks of a plugin fire only while it writes sitemaps.
 * Nothing here asks which plugin is installed. The sitemap has another name for the plugins
 * (PLUGIN_TYPE) than for core (TYPE): both plugins read the variable `sitemap` of a request
 * as core does, so the address of core's sitemap of the events would be answered by the
 * plugin with its sitemap of the same name - a second address for one sitemap.
 *
 * **Nothing is a dependency**, as in the bridge to the two plugins (Seo\Bridge): they are
 * spoken to through their hooks, and where an object or a class of theirs is used - the
 * renderer of Yoast SEO, the stored sitemaps of both - the code asks first whether it is
 * there and can do it.
 *
 * **Which events, with which address**: Events. **No picture** and no `priority` or
 * `changefreq`: the record says why.
 *
 * **A protected event is in no sitemap** (decision D17) - also not as the page of the site
 * which is the page of that one event: the three are told to leave such a page out of their
 * sitemap of the pages, and the event access page with it, which says `noindex` as well
 * (Events::pagesOutOfTheSitemap()).
 *
 * **Nothing of ours is kept between two requests.** Core writes its sitemap anew for every
 * request, and so does Yoast SEO unless a site switched its transients on. Rank Math keeps
 * every sitemap, in a file or a transient, for a hundred days. So whatever changes the list
 * says so (changed()): an event which is stored or deleted (Platform\WordPressRecords), the
 * images of an event which were synced (Sync\FolderSync), and the three options which decide
 * about the list - the placements of the site, its page "Galleries", the options of Event
 * Gallery - when WordPress stores another value for one of them (register()). Once per
 * request, when it ends, the sitemap of the events, the sitemap of the pages and the index
 * are taken out of what the plugins keep (invalidate()), through their classes. And because
 * a publishing window opens and closes without anybody storing anything, a kept sitemap is
 * also thrown away when it is asked for after the next such moment (remember(), expire()).
 */
final class Sitemaps
{
    /** The name of the provider of the events for core: a part of the address of its sitemap. Letters only, as core reads it. */
    public const TYPE = 'eventgallery';

    /** The name of the sitemap of the events for Yoast SEO and Rank Math: the address is `<name>-sitemap.xml`. */
    public const PLUGIN_TYPE = 'eventgallery-events';

    /** The argument of a query of WordPress which leaves posts out by their ids. */
    private const WITHOUT = 'post__not_in';

    /**
     * The option which holds the next moment a publishing window opens or closes, as time()
     * counts it: a sitemap a plugin kept is older than its events after it. Not loaded with
     * the options of the site - only a request for a sitemap reads it.
     */
    public const UNTIL_OPTION = 'eventgallery_sitemap_until';

    /** The sitemaps of a plugin for search engines which change with an event: ours, the pages (a page of one event), the index. */
    private const KEPT = [self::PLUGIN_TYPE, 'page', '1'];

    /** The start of the name of a transient in which Yoast SEO keeps a sitemap: `yst_sm_<type>_<page>:<validators>`. */
    private const YOAST_KEY = 'yst_sm_';

    /** The entries of a page of the sitemap of the events for Yoast SEO. */
    private const YOAST_SIZE = 1000;

    private static bool $changed = false;

    private static bool $remembered = false;

    /**
     * Called when the plugin starts. Hooks, and nothing else: no event is read before a
     * sitemap is asked for.
     */
    public static function register(): void
    {
        // core
        add_action('wp_sitemaps_init', [self::class, 'core']);
        add_filter('wp_sitemaps_posts_query_args', [self::class, 'coreWithoutProtectedPages'], 10, 2);
        add_filter('pre_handle_404', [self::class, 'coreDecidesAbout404'], 10, 2);

        // Yoast SEO
        add_action('wpseo_do_sitemap_' . self::PLUGIN_TYPE, [self::class, 'yoastSitemap']);
        add_filter('wpseo_sitemap_index', [self::class, 'yoastIndex']);
        add_filter('wpseo_exclude_from_sitemap_by_post_ids', [self::class, 'withProtectedPages']);

        // Rank Math
        add_filter('rank_math/sitemap/providers', [self::class, 'rankMathProviders']);
        add_filter('rank_math/sitemap/entry', [self::class, 'rankMathEntry'], 10, 3);

        // a sitemap one of the two kept, asked for after a publishing window opened or closed
        add_action('parse_request', [self::class, 'expire']);

        // what changes the list without storing an event: the placements of the site, its
        // page "Galleries", its options. WordPress says so only for a value which is another.
        foreach ([PlacementRegistry::OPTION, PlacementRegistry::DEFAULT_OPTION, WordPressSettings::OPTION] as $option) {
            add_action('add_option_' . $option, [self::class, 'changed'], 10, 0);
            add_action('update_option_' . $option, [self::class, 'changed'], 10, 0);
            add_action('delete_option_' . $option, [self::class, 'changed'], 10, 0);
        }
    }

    // ---- WordPress core ------------------------------------------------------------------------

    /**
     * On wp_sitemaps_init: the provider of the events, while core writes the sitemap of the
     * site. A plugin for search engines which writes its own switches core's off.
     *
     * @param mixed $sitemaps the sitemaps of core (WP_Sitemaps)
     */
    public static function core($sitemaps): void
    {
        if ($sitemaps instanceof \WP_Sitemaps && $sitemaps->sitemaps_enabled()) {
            wp_register_sitemap_provider(self::TYPE, new CoreProvider());
        }
    }

    /**
     * On pre_handle_404: a request for the sitemap of the events is no request for the list of
     * the posts. WordPress reads the number of a page of the sitemap as the number of a page
     * of the blog (`paged`), finds no posts there on a site with fewer posts than events, and
     * says 404 - in front of core's sitemap, which then prints the second page of the events
     * with that status, and no search engine reads it. Core's own sitemaps have the same
     * trouble only where a site has more users or terms than posts. Whether the page exists
     * is said by who renders the sitemap: core answers a page without entries with 404 itself.
     *
     * @param mixed $handled whether somebody else decided already
     * @param mixed $query   the query of the request (WP_Query)
     *
     * @return mixed true for a request for the sitemap of the events
     */
    public static function coreDecidesAbout404($handled, $query = null)
    {
        if ($handled || !$query instanceof \WP_Query || $query->get('sitemap') !== self::TYPE) {
            return $handled;
        }

        return true;
    }

    /**
     * On wp_sitemaps_posts_query_args: the sitemap of the pages without the pages of a
     * protected event.
     *
     * @param mixed $arguments the arguments of the query of the posts of a sitemap
     * @param mixed $postType  the post type of the sitemap
     *
     * @return mixed
     */
    public static function coreWithoutProtectedPages($arguments, $postType)
    {
        if ($postType !== 'page' || !\is_array($arguments)) {
            return $arguments;
        }
        $protected = Events::pagesOutOfTheSitemap();
        if ($protected !== []) {
            $arguments[self::WITHOUT] = array_values(array_unique(array_merge((array) ($arguments[self::WITHOUT] ?? []), $protected)));
        }

        return $arguments;
    }

    // ---- Yoast SEO -----------------------------------------------------------------------------

    /**
     * On wpseo_do_sitemap_eventgallery-events: one page of the sitemap of the events, written by the
     * renderer of Yoast SEO as it writes the sitemap of the posts. A page which does not
     * exist is a 404 of Yoast SEO.
     */
    public static function yoastSitemap(): void
    {
        $yoast = $GLOBALS['wpseo_sitemaps'] ?? null;
        if (!\is_object($yoast) || !\is_callable([$yoast, 'set_sitemap'])) {
            return;
        }

        $page = max(1, (int) get_query_var('sitemap_n'));
        $links = self::yoastProvider()->get_sitemap_links(self::PLUGIN_TYPE, self::yoastSize(), $page);

        $renderer = $yoast->renderer ?? null;
        if ($links === [] || !\is_object($renderer) || !\is_callable([$renderer, 'get_sitemap'])) {
            if (\is_callable([$yoast, 'set_bad_sitemap'])) {
                $yoast->set_bad_sitemap(true);
            }

            return;
        }

        $yoast->set_sitemap($renderer->get_sitemap($links, self::PLUGIN_TYPE, $page));
    }

    /**
     * On wpseo_sitemap_index: the pages of the sitemap of the events, behind the sitemaps
     * Yoast SEO names itself - in the words of its own entries.
     *
     * @param mixed $more what others added to the index
     */
    public static function yoastIndex($more): string
    {
        $more = \is_string($more) ? $more : '';

        foreach (self::yoastProvider()->get_index_links(self::yoastSize()) as $link) {
            $modified = Events::w3c((string) $link['lastmod']);
            $more .= "\t<sitemap>\n"
                . "\t\t<loc>" . esc_xml($link['loc']) . "</loc>\n"
                . ($modified !== '' ? "\t\t<lastmod>" . esc_xml($modified) . "</lastmod>\n" : '')
                . "\t</sitemap>\n";
        }

        return $more;
    }

    /**
     * On wpseo_exclude_from_sitemap_by_post_ids: the pages of a protected event, with what
     * others exclude.
     *
     * @param mixed $excluded ids of posts
     *
     * @return mixed
     */
    public static function withProtectedPages($excluded)
    {
        $protected = Events::pagesOutOfTheSitemap();

        return $protected === [] ? $excluded : array_values(array_unique(array_merge(\is_array($excluded) ? $excluded : [], $protected)));
    }

    private static function yoastProvider(): Provider
    {
        return new Provider(
            static fn (string $file): string => \is_callable(['WPSEO_Sitemaps_Router', 'get_base_url'])
                ? (string) \WPSEO_Sitemaps_Router::get_base_url($file)
                : home_url('/' . $file),
            false
        );
    }

    /**
     * The entries of a page of the sitemap of the events for Yoast SEO: the number Yoast SEO
     * starts from. The index and the pages are both counted here, so they agree whatever a
     * site made of the size of the other sitemaps.
     */
    private static function yoastSize(): int
    {
        return self::YOAST_SIZE;
    }

    // ---- Rank Math -----------------------------------------------------------------------------

    /**
     * On rank_math/sitemap/providers: the provider of the events, which Rank Math asks for
     * the entries of its index and for the pages of the sitemap.
     *
     * @param mixed $providers the providers others added
     *
     * @return mixed
     */
    public static function rankMathProviders($providers)
    {
        if (\is_array($providers)) {
            $providers[] = new Provider(
                static fn (string $file): string => \is_callable(['RankMath\\Sitemap\\Router', 'get_base_url'])
                    ? (string) \RankMath\Sitemap\Router::get_base_url($file)
                    : home_url('/' . $file),
                true
            );
        }

        return $providers;
    }

    /**
     * On rank_math/sitemap/entry: no entry for the page of a protected event.
     *
     * @param mixed $entry  the entry of a sitemap
     * @param mixed $type   what it is an entry of: `post`, `term`, `user`
     * @param mixed $object the post, the term or the user
     *
     * @return mixed false for an entry which is left out
     */
    public static function rankMathEntry($entry, $type = '', $object = null)
    {
        if ($type === 'post' && \is_object($object) && isset($object->ID) && \in_array((int) $object->ID, Events::pagesOutOfTheSitemap(), true)) {
            return false;
        }

        return $entry;
    }

    // ---- what a plugin keeps -------------------------------------------------------------------

    /**
     * Something changed which a sitemap shows: an event, its images, the placements, an
     * option. When the request ends, the sitemaps a plugin for search engines kept are thrown
     * away - once, however many events a sync stored.
     */
    public static function changed(): void
    {
        Events::forget();

        if (self::$changed) {
            return;
        }
        self::$changed = true;

        if (did_action('shutdown') > 0) {
            self::invalidate();
        } else {
            add_action('shutdown', [self::class, 'invalidate'], 5);
        }
    }

    /**
     * Takes the sitemap of the events, the sitemap of the pages and the index out of what
     * Yoast SEO and Rank Math keep. Nothing happens on a site without them, and nothing for
     * Yoast SEO while it keeps no sitemap (its default).
     */
    public static function invalidate(): void
    {
        self::$changed = false;

        $yoast = $GLOBALS['wpseo_sitemaps'] ?? null;
        $kept = \is_object($yoast) ? ($yoast->cache ?? null) : null;
        if (\is_object($kept) && \is_callable([$kept, 'is_enabled']) && $kept->is_enabled() && \is_callable(['WPSEO_Sitemaps_Cache_Validator', 'invalidate_storage'])) {
            foreach (self::KEPT as $type) {
                \WPSEO_Sitemaps_Cache_Validator::invalidate_storage($type);
            }
            self::deleteWhatYoastKept();
        }

        if (\defined('RANK_MATH_VERSION') && \is_callable(['RankMath\\Sitemap\\Cache', 'invalidate_storage'])) {
            foreach (self::KEPT as $type) {
                \RankMath\Sitemap\Cache::invalidate_storage($type);
            }
        }
    }

    /**
     * Deletes the rows in which Yoast SEO kept the three sitemaps. Its invalidate_storage()
     * only moves on to a new validator: its clean-up hands the whole condition to prepare()
     * as one text and deletes nothing. A validator is a number in base 61 made from the time,
     * and its letters differ in case - MySQL compares the name of an option without case, so
     * a new validator can name the row of an old one, and Yoast SEO hands out that old
     * sitemap for up to a day: a new event is missing, a protected one is still listed. With
     * an external object cache Yoast SEO keeps nothing in the table, and the keys of the
     * cache know case.
     */
    private static function deleteWhatYoastKept(): void
    {
        if (wp_using_ext_object_cache()) {
            return;
        }

        $database = Plugin::database();
        $conditions = [];
        foreach (self::KEPT as $type) {
            foreach (['_transient_', '_transient_timeout_'] as $transient) {
                $conditions[] = $database->quoteName('option_name') . ' LIKE '
                    . $database->quote($database->escape($transient . self::YOAST_KEY . $type . '_', true) . '%', false);
            }
        }
        $database->setQuery(
            $database->getQuery(true)
                ->delete($database->quoteName('#__options'))
                ->where('(' . implode(' OR ', $conditions) . ')')
        )->execute();
        wp_cache_delete('alloptions', 'options');
    }

    /**
     * A sitemap is written for a plugin which may keep it: the next moment a publishing
     * window opens or closes is stored, so that expire() knows a kept sitemap which is older
     * than its events. One statement, once per request, and the option is written only when
     * the moment is another.
     */
    public static function remember(): void
    {
        if (self::$remembered) {
            return;
        }
        self::$remembered = true;

        $next = Events::nextChange();
        if ((int) get_option(self::UNTIL_OPTION, 0) !== $next) {
            update_option(self::UNTIL_OPTION, $next, false);
        }
    }

    /**
     * On parse_request, before a plugin for search engines answers a sitemap from what it
     * kept: a request for the sitemap of the events or for the index, after the moment a
     * publishing window opened or closed, throws the kept sitemaps away. Every other request
     * ends at the first line.
     *
     * @param mixed $request the request as WordPress read it (WP)
     */
    public static function expire($request): void
    {
        $asked = \is_object($request) && \is_array($request->query_vars ?? null) ? ($request->query_vars['sitemap'] ?? '') : '';
        if ($asked !== self::PLUGIN_TYPE && $asked !== '1') {
            return;
        }

        $until = (int) get_option(self::UNTIL_OPTION, 0);
        if ($until > 0 && time() >= $until) {
            delete_option(self::UNTIL_OPTION);
            self::invalidate();
        }
    }
}
