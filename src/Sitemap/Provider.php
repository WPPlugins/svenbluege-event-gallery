<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Sitemap;

defined('ABSPATH') || exit;

/**
 * The events as a provider of the sitemap of a plugin for search engines: the three questions
 * Yoast SEO and Rank Math ask whoever adds a sitemap, under the names both use.
 *
 * Rank Math takes any object with these methods (`rank_math/sitemap/providers`). Yoast SEO
 * takes only a class which implements an interface of its own - a class of this plugin does
 * not, so that it can be loaded whatever Yoast SEO becomes -, and is answered through its
 * action for one sitemap and its filter for the index, with the same answers (Sitemaps).
 *
 * The plugins number their pages their own way, so the provider is told: the address of a
 * sitemap by its file name, and whether the first of several pages carries its number
 * (Rank Math: `eventgallery-events-sitemap1.xml`; Yoast SEO: `eventgallery-events-sitemap.xml`,
 * then `eventgallery-events-sitemap2.xml`). A sitemap which is alone has no number in both.
 */
final class Provider
{
    /**
     * @param \Closure(string): string $address        the address of a sitemap of the plugin by its file name
     * @param bool                     $numbersTheFirst whether the first of several pages carries its number
     */
    public function __construct(private readonly \Closure $address, private readonly bool $numbersTheFirst)
    {
    }

    /**
     * @param mixed $type the sitemap which is asked for
     */
    public function handles_type($type): bool
    {
        return $type === Sitemaps::PLUGIN_TYPE;
    }

    /**
     * The entries of the index: one per page of the sitemap, none on a site without an event
     * to list.
     *
     * @param mixed $max_entries the entries of a page of a sitemap
     *
     * @return array<int, array{loc: string, lastmod: string|false}> `lastmod` in UTC, as the
     *         database writes a date - what both plugins hand their own entries
     */
    public function get_index_links($max_entries): array
    {
        $size = max(1, (int) $max_entries);
        $pages = (int) ceil(Events::count() / $size);
        Sitemaps::remember();

        $links = [];
        for ($page = 1; $page <= $pages; $page++) {
            $number = $pages === 1 || ($page === 1 && !$this->numbersTheFirst) ? '' : (string) $page;
            $modified = Events::lastModified(Events::part($page, $size));
            $links[] = [
                'loc' => ($this->address)(Sitemaps::PLUGIN_TYPE . '-sitemap' . $number . '.xml'),
                'lastmod' => $modified !== '' ? $modified : false,
            ];
        }

        return $links;
    }

    /**
     * The entries of one page of the sitemap; none for a page which does not exist, which
     * both plugins answer with 404.
     *
     * @param mixed $type         the sitemap which is asked for
     * @param mixed $max_entries  the entries of a page
     * @param mixed $current_page the page, from 1
     *
     * @return array<int, array{loc: string, mod?: string}> `mod` in UTC, as the database writes a date
     */
    public function get_sitemap_links($type, $max_entries, $current_page): array
    {
        if (!$this->handles_type($type)) {
            return [];
        }
        Sitemaps::remember();

        $links = [];
        foreach (Events::part(max(1, (int) $current_page), max(1, (int) $max_entries)) as $event) {
            $link = ['loc' => $event['loc']];
            if ($event['modified'] !== '') {
                $link['mod'] = $event['modified'];
            }
            $links[] = $link;
        }

        return $links;
    }
}
