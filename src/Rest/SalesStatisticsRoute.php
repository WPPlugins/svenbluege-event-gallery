<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Rest;

use Svenbluege\Component\Eventgallery\Administrator\Library\Salesstatistics\SalesStatistics;
use Svenbluege\Component\Eventgallery\Site\Library\Container;

defined('ABSPATH') || exit;

/**
 * The dialog "Sold images" of the sales statistics on WordPress: what the task
 * salesstatistics.fileSales of the component is on Joomla, as a route of the REST API below the
 * routes of the backend (architecture/wordpress-backend-routes.md, "The sold images of an event"):
 *
 *   GET eventgallery/v1/admin/salesstatistics/files?folder=<name>&period=<period>[&from=&to=]
 *       200, the JSON of SalesStatistics::dialogAnswer()
 *
 * - **Who may use it**: a user who may manage Event Gallery (`core.manage`, the action the guard of
 *   the AJAX controller of Joomla asks), through the identity port in the permission_callback. The
 *   token is the nonce of the REST API (`wp_rest`) in the address (`_wpnonce`), as for the
 *   connection check of an S3 account: the script of the page fetches the address the server
 *   printed and sends no header. Without it a user is nobody to the REST API (401), a user without
 *   the capability gets 403.
 * - **What is read**: the folder of an event (a name, bound into the statement), the period - one
 *   of SalesStatistics::PERIODS, anything else is this year - and its two days (Y-m-d, anything
 *   else is no day), from the address and nothing else. WordPress keeps no session, so the period
 *   of the page comes in the address the page printed. The answer is the sales data of the shop:
 *   no cache keeps it.
 */
final class SalesStatisticsRoute
{
    /** The path of the route below the routes of the backend (AdminRoutes::PATH). */
    public const PATH = '/salesstatistics/files';

    /**
     * Called when the plugin starts: the route is told to WordPress when a request is one of the
     * REST API, and in no other.
     */
    public static function register(): void
    {
        add_action('rest_api_init', [self::class, 'routes']);
    }

    public static function routes(): void
    {
        // the backend's: the index of the namespace, which everybody may read, does not name it
        register_rest_route(EventsRoute::ROUTES, AdminRoutes::PATH . self::PATH, [
            'methods' => 'GET',
            'callback' => [self::class, 'answer'],
            'permission_callback' => [self::class, 'mayUse'],
            'show_in_index' => false,
        ]);
    }

    /**
     * Whether the request is this route, as WordPress read its route: the URL builder gives the
     * links of the answer the addresses of the admin page (Platform\WordPressUrlBuilder).
     */
    public static function isAsked(): bool
    {
        $wp = $GLOBALS['wp'] ?? null;
        $route = \is_object($wp) && \is_array($wp->query_vars ?? null) ? ($wp->query_vars['rest_route'] ?? '') : '';

        return \is_string($route) && '/' . trim($route, '/') === '/' . EventsRoute::ROUTES . AdminRoutes::PATH . self::PATH;
    }

    /** Who may see the sold images: who may manage Event Gallery, as the guard of Joomla asks. */
    public static function mayUse($request): bool
    {
        return Container::identity()->current()->may('core.manage');
    }

    /**
     * The address of the route for the period of the page, with the nonce of the REST API of the
     * user in it, as `?rest_route=` on the home address; the script adds `&folder=`.
     *
     * @param array<string, int|string> $words the period of the page (SalesStatistics::words())
     */
    public static function address(array $words): string
    {
        $period = [];
        foreach (['period', 'from', 'to'] as $name) {
            if (isset($words[$name]) && (string) $words[$name] !== '') {
                $period[$name] = (string) $words[$name];
            }
        }
        $query = $period === [] ? '' : '&' . http_build_query($period, '', '&', PHP_QUERY_RFC3986);

        // appended, not by add_query_arg(), which would encode the path of rest_route again
        return AdminRoutes::address(self::PATH) . $query . '&_wpnonce=' . rawurlencode(wp_create_nonce('wp_rest'));
    }

    /**
     * The images of the event of the address sold in its period, by revenue.
     *
     * @param \WP_REST_Request $request
     *
     * @return \WP_REST_Response
     */
    public static function answer($request)
    {
        $words = (array) $request->get_query_params();
        $text = static fn (string $name): string => isset($words[$name]) && \is_string($words[$name]) ? $words[$name] : '';
        $day = static fn (string $name): string => preg_match('/^\d{4}-\d{2}-\d{2}$/', $text($name)) ? $text($name) : '';

        $statistics = new SalesStatistics(null, $text('period'), $day('from'), $day('to'));
        $response = new \WP_REST_Response($statistics->dialogAnswer($text('folder')), 200);
        $response->header('Cache-Control', 'no-store, private');

        return $response;
    }
}
