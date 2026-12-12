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
 * The events in the sitemap of WordPress core: `wp-sitemap-eventgallery-1.xml`, named by
 * `wp-sitemap.xml` (Sitemaps::core() registers it).
 *
 * Core asks a provider for the number of its pages when it writes the index, and for the
 * entries of one page; both come from the one statement of Events. A site without an event to
 * list has no pages, so the index does not name the provider and its address answers 404.
 * The size of a page is core's (wp_sitemaps_get_max_urls(): 2000, with its filter).
 */
final class CoreProvider extends \WP_Sitemaps_Provider
{
    public function __construct()
    {
        $this->name = Sitemaps::TYPE;
        $this->object_type = Sitemaps::TYPE;
    }

    /**
     * @param int    $page_num       the page, from 1
     * @param string $object_subtype not read: the events have no kinds
     *
     * @return array<int, array{loc: string, lastmod?: string}>
     */
    public function get_url_list($page_num, $object_subtype = '')
    {
        $list = [];
        foreach (Events::part((int) $page_num, self::size()) as $event) {
            $entry = ['loc' => $event['loc']];
            $modified = Events::w3c($event['modified']);
            if ($modified !== '') {
                $entry['lastmod'] = $modified;
            }
            $list[] = $entry;
        }

        return $list;
    }

    /**
     * @param string $object_subtype not read
     */
    public function get_max_num_pages($object_subtype = '')
    {
        return (int) ceil(Events::count() / self::size());
    }

    private static function size(): int
    {
        return max(1, (int) wp_sitemaps_get_max_urls(Sitemaps::TYPE));
    }
}
