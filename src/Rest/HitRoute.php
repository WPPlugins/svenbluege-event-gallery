<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Rest;

use Svenbluege\Component\Eventgallery\Site\Library\Common\ImageViews;

defined('ABSPATH') || exit;

/**
 * The address which counts a view of an image: what the route `v1/eventgallery/imagehitcounter`
 * of the API application is on Joomla (decision D20 of the WordPress plan: a request of a
 * script goes to a route of the REST API in the namespace of the plugin).
 *
 *   POST eventgallery/v1/hits      {"id": 123}      204, with no body
 *
 * The script of the bundle sends it when the lightbox shows an image and when the video of
 * the page of an image starts (EventgalleryBehavior.js), to the address the page hands it in
 * its inline data (Frontend\Assets, address()) - the same script, the same body as on Joomla.
 * The number is the column `hits` of the image, which the page of an image shows where the
 * option "Show image hits" says so.
 *
 * **Which request counts** is the rule of shared code, Common\ImageViews, which the task of
 * Joomla asks as well: a body which names one image, a request which was made by a page of
 * this site or by no browser (Platform\WordPressCsrf::fromThisSite()), and a sender who may
 * see the image on the site (Access\ImageAccess::canSee()) - a published image of a published
 * event, for the roles of the visitor, and unlocked by him where the event has a password:
 * the signed cookie of the plugin is a part of every request (Common\CookieVisitorState).
 *
 * **No nonce for a guest.** A page which a cache keeps cannot carry a fresh one, and a nonce
 * of a guest is the same for every guest of a site. A visitor who is signed in is one for the
 * REST API only with the nonce of WordPress: the page of such a visitor hands the script the
 * address with it (address()), so a member of the roles of an event counts as on his page. A
 * nonce which is stale is the refusal of WordPress (403), and that view is not counted.
 *
 * **The answer**: 400 without a word for a body which names no image, 204 and nothing else
 * for every body which does, whether a view was counted or not.
 */
final class HitRoute
{
    /** The path of the route in the namespace of the plugin (EventsRoute::ROUTES). */
    public const PATH = '/hits';

    /** The longest body the route reads, in bytes: `{"id":<a number of the column>}` with room to spare. */
    public const BODY = ImageViews::BODY;

    /**
     * Called when the plugin starts: the route is told to WordPress when a request is one of
     * the REST API, and in no other.
     */
    public static function register(): void
    {
        add_action('rest_api_init', [self::class, 'routes']);
    }

    public static function routes(): void
    {
        register_rest_route(EventsRoute::ROUTES, self::PATH, [
            'methods' => \WP_REST_Server::CREATABLE,
            'callback' => [self::class, 'count'],
            // everybody may ask; who may count which image is decided for the image (count())
            'permission_callback' => '__return_true',
        ]);
    }

    /**
     * The address of the route for the script of the page which is being built: for a visitor
     * who is signed in with the nonce the REST API knows him by, for a guest without anything.
     */
    public static function address(): string
    {
        $url = rest_url(EventsRoute::ROUTES . self::PATH);

        return is_user_logged_in() ? add_query_arg('_wpnonce', wp_create_nonce('wp_rest'), $url) : $url;
    }

    /**
     * Counts one view of the image of the request, when the request may count it
     * (Common\ImageViews::count()).
     *
     * @param \WP_REST_Request $request
     *
     * @return \WP_REST_Response 204, or 400 for a body which is not `{"id": <number>}`
     */
    public static function count($request)
    {
        return new \WP_REST_Response(null, ImageViews::count((string) $request->get_body()));
    }

    /**
     * The number of the image a body names; null for every body which is not one object with
     * the one member `id`, a whole number above 0.
     */
    public static function idOf(string $body): ?int
    {
        return ImageViews::idOf($body);
    }
}
