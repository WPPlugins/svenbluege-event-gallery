<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Frontend;

use Svenbluege\Component\Eventgallery\Site\Library\Container;

defined('ABSPATH') || exit;

/**
 * The address the scripts of the cart ask for their token, after the page was loaded:
 * `POST /?eventgallery_token=1` answers `{"token": "..."}` - what the task `session.token` of the
 * component is on Joomla (utils/formToken.ts; source/documentation_internal/architecture/wordpress-cart.md).
 *
 * **The token** is the one of the form token port (Platform\WordPressCsrf::token()): the nonce of
 * the REST API for a visitor who is signed in, which the scripts send in `X-WP-Nonce` and by
 * which the routes of the cart know him (Rest\CartRoute); an empty one for a guest, whose
 * requests go without a header and are taken by where they were made.
 *
 * **Outside the REST API**, a query word on the home address answered on `init`, as the
 * thumbnails are: the REST API takes a request without its nonce for a guest's, so only here
 * the visitor who is signed in is known by his cookie alone. A page cannot carry the nonce: it
 * may come out of a cache, and a nonce ends after a day.
 *
 * **A POST and nothing else**: another method gets 405 and no token. No cache keeps the answer
 * (`DONOTCACHEPAGE` and the no-cache headers of WordPress), and no other site can read it - the
 * answer allows no other origin.
 */
final class TokenAddress
{
    /** The query word of the address. */
    public const VARIABLE = 'eventgallery_token';

    /** Called when the plugin starts: the address is answered early on `init`, before a page is looked for. */
    public static function register(): void
    {
        add_action('init', [self::class, 'answerWhenAsked'], 0);
    }

    /** The address for the cart configuration of a page (Rest\CartRoute::addresses()). */
    public static function url(): string
    {
        return add_query_arg(self::VARIABLE, '1', home_url('/'));
    }

    /** Whether the request is one for the token: the query word, whatever its value. */
    public static function isAsked(): bool
    {
        return filter_has_var(INPUT_GET, self::VARIABLE);
    }

    /** On `init`: answers a request for the token and ends it; any other request goes on. */
    public static function answerWhenAsked(): void
    {
        if (self::isAsked()) {
            self::answer();
        }
    }

    /**
     * Answers the token to a POST, 405 to anything else, and ends the request.
     */
    public static function answer(): void
    {
        // the token of this visitor: never an answer for a cache
        Container::application()->doNotCache();
        if (!headers_sent()) {
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0, private');
            header('X-Content-Type-Options: nosniff');
        }

        $method = isset($_SERVER['REQUEST_METHOD']) && \is_string($_SERVER['REQUEST_METHOD']) ? strtoupper(sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD']))) : '';
        if ($method !== 'POST') {
            if (!headers_sent()) {
                header('Allow: POST');
            }
            wp_send_json(['error' => Container::translator()->t('COM_EVENTGALLERY_SESSION_TOKEN_POST_ONLY')], 405);
        }

        wp_send_json(['token' => Container::csrf()->token()], 200);
    }
}
