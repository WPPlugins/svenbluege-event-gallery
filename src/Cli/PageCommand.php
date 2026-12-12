<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Cli;

use Svenbluege\Eventgallery\WordPress\Addresses\Address;
use Svenbluege\Eventgallery\WordPress\Addresses\PlacementRegistry;
use Svenbluege\Eventgallery\WordPress\Admin\ShopPages;
use Svenbluege\Eventgallery\WordPress\Frontend\Shortcodes;

defined('ABSPATH') || exit;

/**
 * Makes the pages of the site Event Gallery needs: the page of the galleries, the cart page, the
 * checkout page and the orders page.
 *
 * `wp eventgallery page`: the plugin never makes a page on its own - not when it is activated,
 * not when a shortcode needs one (decision D14 of the WordPress plan): a site owner asks for it,
 * here, or with the button of the overview (Admin\ShopPages). The texts are English and not translated, as
 * those of WP-CLI itself.
 */
final class PageCommand
{
    /** The kinds of page the command makes, the first is the one without a name. */
    private const KINDS = ['galleries', 'cart', 'checkout', 'orders'];

    /**
     * Creates a page of Event Gallery: the page which lists the events (`galleries`, without a
     * name), the page of the cart (`cart`), the checkout (`checkout`) or the orders (`orders`).
     *
     * `galleries` holds the shortcode [eventgallery-events], makes the page the home of all
     * events and remembers it: every event gets its address below it,
     * /galleries/event/<folder>/, and an event which no other page shows on its own is linked
     * there.
     *
     * `cart` holds the shortcode [eventgallery-cart]. It is the page "View cart" of the mini cart
     * and "Go to cart" of the format dialogs lead to; the cart page of a site is the first
     * published page which holds the shortcode.
     *
     * `checkout` holds the shortcode [eventgallery-checkout], the steps of the checkout: the
     * address and the methods, the review and the confirmation of the order.
     *
     * `orders` holds the shortcode [eventgallery-orders]: a guest tracks an order there with its
     * number and e-mail address, a member reads his orders.
     *
     * A page is made once. While it exists - published or as a draft - the command makes no
     * second one and prints the address of the first. A page in the trash counts as gone.
     *
     * ## OPTIONS
     *
     * [<page>]
     * : Which page: `galleries`, `cart`, `checkout` or `orders`.
     * ---
     * default: galleries
     * options:
     *   - galleries
     *   - cart
     *   - checkout
     *   - orders
     * ---
     *
     * [--title=<title>]
     * : The title of the page. Galleries for the page of the galleries, Cart, Checkout and Orders
     * for the others.
     *
     * [--slug=<slug>]
     * : The slug of the page, the part of its address. Made from the title without it.
     *
     * [--parent=<id>]
     * : The id of the page it is a child of.
     *
     * [--porcelain]
     * : Print the id of the page and nothing else.
     *
     * ## EXAMPLES
     *
     *     wp eventgallery page create
     *     wp eventgallery page create --title="Our weddings" --slug=weddings --parent=12
     *     wp eventgallery page create cart
     *     wp eventgallery page create checkout
     *     wp eventgallery page create orders --title="My orders"
     *
     * @param string[]              $args
     * @param array<string, string> $assoc
     */
    public function create(array $args, array $assoc): void
    {
        $porcelain = !empty($assoc['porcelain']);
        $kind = (string) ($args[0] ?? self::KINDS[0]);
        if (!\in_array($kind, self::KINDS, true)) {
            \WP_CLI::error('"' . $kind . '" is no page of Event Gallery. Known: ' . implode(', ', self::KINDS) . '.');
        }
        $isGalleries = $kind === self::KINDS[0];
        $shortcode = $isGalleries ? Shortcodes::EVENTS : ShopPages::SHORTCODES[$kind];

        $existing = $isGalleries ? get_post(PlacementRegistry::defaultPage()) : ShopPages::pageOf($kind);
        if ($existing instanceof \WP_Post && $existing->post_type === 'page' && $existing->post_status !== 'trash') {
            if ($porcelain) {
                \WP_CLI::line((string) $existing->ID);

                return;
            }
            if ($existing->post_status !== 'publish') {
                \WP_CLI::warning('The page "' . $existing->post_title . '" (' . $existing->ID . ') is not published (' . $existing->post_status . '): ' . ($isGalleries ? 'events have no address below it' : 'it is not the ' . $kind . ' page') . ' until it is.');
            }
            \WP_CLI::success('The page "' . $existing->post_title . '" (' . $existing->ID . ') exists already: ' . Address::url((int) $existing->ID));

            return;
        }

        $parent = 0;
        if (isset($assoc['parent']) && $assoc['parent'] !== '') {
            $above = ctype_digit((string) $assoc['parent']) ? get_post((int) $assoc['parent']) : null;
            if (!$above instanceof \WP_Post || $above->post_type !== 'page' || $above->post_status === 'trash') {
                \WP_CLI::error('--parent=' . $assoc['parent'] . ' is not the id of a page of this site.');
            }
            $parent = (int) $above->ID;
        }

        $title = trim((string) ($assoc['title'] ?? ($isGalleries ? 'Galleries' : ShopPages::TITLES[$kind])));
        if ($title === '') {
            \WP_CLI::error('The page needs a title.');
        }

        $id = ShopPages::create($shortcode, $title, (string) ($assoc['slug'] ?? ''), $parent);
        if (is_wp_error($id)) {
            \WP_CLI::error('The page could not be created: ' . $id->get_error_message());
        }
        if ($isGalleries) {
            update_option(PlacementRegistry::DEFAULT_OPTION, (int) $id, true);
        }

        if ($porcelain) {
            \WP_CLI::line((string) $id);

            return;
        }
        \WP_CLI::success('Created the page "' . $title . '" (' . $id . '): ' . Address::url((int) $id));
    }
}
