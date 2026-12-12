<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Admin;

use Svenbluege\Eventgallery\WordPress\Frontend\Shortcodes;

defined('ABSPATH') || exit;

/**
 * The three pages of the shop - the cart, the checkout and the orders - and the rules for them:
 * the page of a kind is the oldest page in any state but the trash which holds its shortcode, and
 * a page is made once. `wp eventgallery page create` (Cli\PageCommand) and the card "Shop pages"
 * of the overview (Admin\OverviewScreens) share this class, so both follow the same rules
 * (architecture/wordpress-orders.md, "The commands").
 */
final class ShopPages
{
    /** The kinds of page and the shortcode each page holds. */
    public const SHORTCODES = [
        'cart' => Shortcodes::CART,
        'checkout' => Shortcodes::CHECKOUT,
        'orders' => Shortcodes::ORDERS,
    ];

    /** The language keys of the titles the overview gives the pages it makes. */
    public const TITLE_KEYS = [
        'cart' => 'COM_EVENTGALLERY_OVERVIEW_SHOPPAGES_CART',
        'checkout' => 'COM_EVENTGALLERY_OVERVIEW_SHOPPAGES_CHECKOUT',
        'orders' => 'COM_EVENTGALLERY_OVERVIEW_SHOPPAGES_ORDERS',
    ];

    /** The titles of the pages the command makes without --title. */
    public const TITLES = ['cart' => 'Cart', 'checkout' => 'Checkout', 'orders' => 'Orders'];

    /**
     * The oldest page of the site - in any state but the trash - which holds the shortcode of the
     * kind; null for a site without one. A draft counts, so nothing makes a second page while
     * the first one waits for its owner.
     */
    public static function pageOf(string $kind): ?\WP_Post
    {
        $found = get_posts([
            'post_type' => 'page',
            'post_status' => ['publish', 'draft', 'pending', 'private', 'future'],
            's' => '[' . self::SHORTCODES[$kind],
            'search_columns' => ['post_content'],
            'orderby' => 'ID',
            'order' => 'ASC',
            'numberposts' => 1,
        ]);

        return $found[0] ?? null;
    }

    /**
     * The kinds which have no page.
     *
     * @return string[]
     */
    public static function missing(): array
    {
        return array_values(array_filter(array_keys(self::SHORTCODES), static fn (string $kind): bool => self::pageOf($kind) === null));
    }

    /**
     * Makes a page which holds a shortcode (of a shop kind, or of the galleries): published, the
     * shortcode as a block of the editor.
     *
     * @param string $slug   the part of its address; '' for one made from the title
     * @param int    $parent the id of the page it is a child of
     *
     * @return int|\WP_Error the id of the page
     */
    public static function create(string $shortcode, string $title, string $slug = '', int $parent = 0)
    {
        $page = [
            'post_type' => 'page',
            'post_status' => 'publish',
            'post_title' => $title,
            'post_parent' => $parent,
            // as the block editor stores a shortcode, so that the page opens there without a conversion
            'post_content' => "<!-- wp:shortcode -->\n[" . $shortcode . "]\n<!-- /wp:shortcode -->",
        ];
        if (sanitize_title($slug) !== '') {
            $page['post_name'] = sanitize_title($slug);
        }

        return wp_insert_post($page, true);
    }
}
