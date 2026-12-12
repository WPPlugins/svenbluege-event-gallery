<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Rest;

use Svenbluege\Component\Eventgallery\Site\Library\Cart\CartAnswer;
use Svenbluege\Component\Eventgallery\Site\Library\Cart\CartApi;
use Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Eventgallery\WordPress\Frontend\Assets;
use Svenbluege\Eventgallery\WordPress\Frontend\PageView;
use Svenbluege\Eventgallery\WordPress\Frontend\TokenAddress;

defined('ABSPATH') || exit;

/**
 * The cart as the scripts reach it on WordPress: one route of the REST API per action of the
 * cart (Library\Cart\CartApi), what the tasks of the cart controller are on Joomla (decision
 * D20 of the WordPress plan; source/documentation_internal/architecture/wordpress-cart.md).
 *
 *   GET  eventgallery/v1/cart                the cart JSON
 *   POST eventgallery/v1/cart/items          folder, file, imagetypeid, quantity
 *   POST eventgallery/v1/cart/items/bulk     items: a JSON list of {folder, file, imagetypeid, quantity}
 *   POST eventgallery/v1/cart/lines/update   lineitemid, and quantity, imagetypeid, comment
 *   POST eventgallery/v1/cart/lines/remove   lineitemid
 *   POST eventgallery/v1/cart/lines/copy     lineitemid
 *   POST eventgallery/v1/cart/clear
 *   POST eventgallery/v1/cart/codes          promotioncode
 *   POST eventgallery/v1/cart/codes/remove   promotioncode
 *   GET  eventgallery/v1/cart/dialog         folder, file: the format dialog of one image, HTML
 *   POST eventgallery/v1/cart/dialog/multi   items: the format dialog of several images, HTML
 *
 * **The scripts get the addresses as `?rest_route=`** (addresses()): the script of the dialog of
 * an image appends `&` and the reference of the image to its address, which a pretty address of
 * the REST API cannot take.
 *
 * **The line item is named in the body**, not in the path: the scripts post `lineitemid` to one
 * address per action, as on Joomla. It is digits or nothing (the pattern of the route), and it is
 * looked up in the cart of the visitor only; the route never takes the id of a cart from the
 * request - the cart is the one of the owner in the signed cookie of the visitor.
 *
 * **What changes the cart is a POST, and only from this site** (CartApi::changesTheCart(),
 * removeCode too): the request was made by a page of this site or by no browser
 * (Port\CsrfInterface::check()). A visitor who is signed in is one for the REST API only with
 * its nonce, which the scripts fetch from the token address (Frontend\TokenAddress) and send
 * in `X-WP-Nonce`; without it he is a guest here, and buys what a guest may buy. A refusal is a
 * 403 with the code `invalid_token`, which the scripts answer with a new token and one more try
 * - also the refusal of a stale nonce by WordPress, which the route words that way (dispatched()).
 * A GET of an address which changes the cart is no route (404).
 *
 * **No CORS header for another site**: an Origin which is not the site gets none of the
 * Access-Control headers (refuseForeignOrigin()).
 *
 * **Reading makes nothing**: the cart JSON and the dialogs of a visitor without a cart answer the
 * empty cart, and leave no cookie and no row (CartManager::cartOfTheVisitor()); the first add
 * makes the owner, the cookie and the row. **No answer is kept by a cache**: every one, a refusal
 * too, says `Cache-Control: no-store`.
 *
 * **Prices never come from the request**: it names folder, file, format and quantity, and the
 * cart prices them; a format is taken only when it is a published one of the set of the event,
 * and an image only when the visitor may buy it (Access\ImageAccess::canBuyNamed(): the shop on,
 * the event in the shop, published, unlocked, for his roles).
 *
 * **The answer** is the JSON of the Joomla tasks: the data, or `{"error": "<sentence>"}` with
 * the status of the error. A dialog is HTML: the snippet of the component, rendered in the view
 * context of a page with the options of the site, and printed through a filter of the elements
 * a dialog is made of (ALLOWED). The sentences of an answer are plain text, which the scripts
 * write as text.
 */
final class CartRoute
{
    /** The path of the routes in the namespace of the plugin (EventsRoute::ROUTES). */
    public const PATH = '/cart';

    /**
     * Each route below PATH, with the action of CartApi it runs and its method: GET for a read,
     * POST for a change - and for the dialog of several images, whose list does not fit into an
     * address.
     */
    public const ACTIONS = [
        '' => ['get', 'GET'],
        '/items' => ['add', 'POST'],
        '/items/bulk' => ['addBulk', 'POST'],
        '/lines/update' => ['updateLine', 'POST'],
        '/lines/remove' => ['remove', 'POST'],
        '/lines/copy' => ['copyLine', 'POST'],
        '/clear' => ['clear', 'POST'],
        '/codes' => ['applyCode', 'POST'],
        '/codes/remove' => ['removeCode', 'POST'],
        '/dialog' => ['dialog', 'GET'],
        '/dialog/multi' => ['dialogMulti', 'POST'],
    ];

    /**
     * What an action reads from the request, by name and kind: `name` a name of an event or a
     * file, a text as it was sent (names are compared as texts); `digits` a number of the
     * request, digits only; `text` one line of text; `note` the note of a buyer, without markup;
     * `list` the JSON list of the scripts. Nothing else of the request is read - a price least of
     * all.
     */
    public const INPUT = [
        'get' => [],
        'add' => ['folder' => 'name', 'file' => 'name', 'quantity' => 'digits', 'imagetypeid' => 'digits'],
        'addBulk' => ['items' => 'list'],
        'updateLine' => ['lineitemid' => 'digits', 'quantity' => 'digits', 'imagetypeid' => 'digits', 'comment' => 'note'],
        'remove' => ['lineitemid' => 'digits'],
        'copyLine' => ['lineitemid' => 'digits'],
        'clear' => [],
        'applyCode' => ['promotioncode' => 'text'],
        'removeCode' => ['promotioncode' => 'text'],
        'dialog' => ['folder' => 'name', 'file' => 'name'],
        'dialogMulti' => ['items' => 'list'],
    ];

    /** The pattern of a number of the request: the id of a line item, a format, a quantity. */
    public const DIGITS = '^[0-9]+$';

    /** The deepest JSON list the route reads: a list of objects of names and numbers. */
    private const DEPTH = 4;

    /**
     * The elements and attributes of a format dialog, for wp_kses(): what a post may hold - the
     * description of a set or a format is a text of the site owner -, the controls of the
     * dialog and the icons of the sprite.
     */
    private const CONTROLS = [
        'button' => ['type' => true, 'class' => true, 'id' => true, 'title' => true, 'disabled' => true, 'tabindex' => true, 'field' => true,
            'aria-label' => true, 'aria-controls' => true, 'aria-selected' => true, 'role' => true, 'data-*' => true],
        'input' => ['type' => true, 'class' => true, 'name' => true, 'value' => true, 'inputmode' => true, 'pattern' => true, 'aria-label' => true, 'data-*' => true],
        'svg' => ['class' => true, 'aria-hidden' => true, 'aria-label' => true, 'role' => true, 'focusable' => true],
        'use' => ['href' => true],
        'div' => ['tabindex' => true],
        'li' => ['aria-current' => true],
    ];

    /** @var string|null the markup of the dialog of this request, between the callback and the moment it is sent */
    private static ?string $fragment = null;

    /**
     * Called when the plugin starts: the routes are told to WordPress when a request is one of
     * the REST API, and in no other.
     */
    public static function register(): void
    {
        add_action('rest_api_init', [self::class, 'routes']);
    }

    public static function routes(): void
    {
        foreach (self::ACTIONS as $path => [$action, $method]) {
            $args = [];
            foreach (self::INPUT[$action] as $name => $kind) {
                if ($kind === 'digits') {
                    // a line item has to be named; a format and a quantity may be left out
                    $args[$name] = ['type' => 'string', 'pattern' => self::DIGITS, 'required' => $name === 'lineitemid'];
                }
            }
            register_rest_route(EventsRoute::ROUTES, self::PATH . $path, [
                'methods' => $method,
                'callback' => [self::class, 'answer'],
                // everybody may ask; a change is taken from this site only (answer()), and what
                // the visitor may buy is decided for the image (CartApi)
                'permission_callback' => '__return_true',
                'args' => $args,
            ]);
        }
        add_filter('rest_post_dispatch', [self::class, 'dispatched'], 10, 3);
        add_filter('rest_pre_serve_request', [self::class, 'serve'], 10, 3);
    }

    /**
     * The addresses of the cart for the cart configuration of a page (View\PageAssets,
     * CART_ADDRESSES), as `?rest_route=` on the home address of the site. A visitor who is
     * signed in gets the two dialogs with the nonce of the REST API, as the counter of the views
     * (HitRoute::address()): a dialog is opened without the token, and the dialog of an event
     * for some roles is his only when the REST API knows him.
     *
     * @return array<string, string> by the names of PageAssets::CART_ADDRESSES, plain (`&` not escaped)
     */
    public static function addresses(): array
    {
        $dialog = static fn (string $path): string => is_user_logged_in()
            ? add_query_arg('_wpnonce', wp_create_nonce('wp_rest'), self::address($path))
            : self::address($path);

        return [
            'add2cartdialogurl' => $dialog('/dialog'),
            'removeUrl' => self::address('/lines/remove'),
            'add2cartUrl' => self::address('/items'),
            'getCartUrl' => self::address(''),
            'add2cartBulkUrl' => self::address('/items/bulk'),
            'add2cartMultiDialogUrl' => $dialog('/dialog/multi'),
            'updateLineItemUrl' => self::address('/lines/update'),
            'clearCartUrl' => self::address('/clear'),
            'cloneLineItemUrl' => self::address('/lines/copy'),
            'tokenUrl' => TokenAddress::url(),
        ];
    }

    /** The address of a route below PATH, as `?rest_route=` on the home address. */
    public static function address(string $path): string
    {
        return add_query_arg('rest_route', '/' . EventsRoute::ROUTES . self::PATH . $path, home_url('/'));
    }

    /**
     * Runs the action of the route of the request.
     *
     * @param \WP_REST_Request $request
     *
     * @return \WP_REST_Response
     */
    public static function answer($request)
    {
        self::$fragment = null;
        $action = self::ACTIONS[self::below((string) $request->get_route())][0] ?? null;
        if ($action === null) {
            return self::json(['error' => ''], 404);
        }

        if (CartApi::changesTheCart($action) && !Container::csrf()->check()) {
            // the code the scripts know (utils/formToken.ts, INVALID_TOKEN)
            return self::json(['error' => Container::translator()->t('COM_EVENTGALLERY_FORM_TOKEN_EXPIRED'), 'code' => 'invalid_token'], 403);
        }

        // the icons of the fragments are symbols of the sprite, whose address the icons learn
        // when the bundle is registered
        Assets::register();
        $view = new PageView(['config' => Main::getInstance()]);

        try {
            $answer = (new CartApi($view))->handle($action, self::input($action, $request));
        } catch (\Exception $failed) {
            // nothing the visitor can repair; the sentence of a change which could not be saved
            return self::json(['error' => Container::translator()->t('COM_EVENTGALLERY_PRODUCT_BUY_IMAGES_CART_ERROR')], 400);
        }

        return self::respond($answer, $view);
    }

    /**
     * What an action reads from the request (INPUT), as CartApi takes it: a text, a list, or
     * nothing for a value which is not there or not of its kind.
     *
     * @param \WP_REST_Request $request
     *
     * @return array<string, mixed>
     */
    public static function input(string $action, $request): array
    {
        $input = [];
        foreach (self::INPUT[$action] ?? [] as $name => $kind) {
            $value = $request->get_param($name);
            if ($kind === 'list') {
                $input[$name] = self::listOf($value);
                continue;
            }
            if (!\is_string($value) && !\is_int($value)) {
                continue;
            }
            $value = (string) $value;
            if ($kind === 'digits' && !preg_match('/' . self::DIGITS . '/', $value)) {
                continue;
            }
            if ($kind === 'text') {
                $value = sanitize_text_field($value);
            } elseif ($kind === 'note') {
                $value = sanitize_textarea_field($value);
            }
            $input[$name] = $value;
        }

        return $input;
    }

    /**
     * A list the scripts sent: a text of JSON (a form field), or what WordPress read from a body
     * of JSON. Anything else is no list.
     *
     * @return array<mixed>|null
     */
    private static function listOf(mixed $value): ?array
    {
        if (\is_string($value)) {
            $value = json_decode($value, true, self::DEPTH);
        }

        return \is_array($value) ? $value : null;
    }

    /**
     * The answer of an action: the JSON, the error with its status, or the dialog, which serve()
     * prints.
     */
    private static function respond(CartAnswer $answer, PageView $view): \WP_REST_Response
    {
        if ($answer->isError()) {
            return self::json(['error' => (string) $answer->message()] + $answer->payload(), $answer->status());
        }

        $snippet = $answer->snippet();
        if ($snippet === null) {
            return self::json($answer->payload(), $answer->status());
        }

        self::$fragment = $view->snippet($snippet);
        $response = new \WP_REST_Response(null, 200);
        $response->header('Cache-Control', 'no-store, private');

        return $response;
    }

    /** @param array<string, mixed> $data */
    private static function json(array $data, int $status): \WP_REST_Response
    {
        $response = new \WP_REST_Response($data, $status);
        $response->header('Cache-Control', 'no-store, private');

        return $response;
    }

    /**
     * On rest_post_dispatch: every answer below the routes of the cart says no-store - also a
     * refusal of WordPress before a callback ran, and the 404 of a GET of a change -, and the
     * refusal of a nonce which is stale or not the visitor's is the refusal of the token the
     * scripts renew (utils/formToken.ts).
     *
     * @param \WP_HTTP_Response $result
     * @param \WP_REST_Server   $server
     * @param \WP_REST_Request  $request
     *
     * @return \WP_HTTP_Response
     */
    public static function dispatched($result, $server, $request)
    {
        if (self::below((string) $request->get_route()) === null) {
            return $result;
        }

        self::refuseForeignOrigin();

        if (!$result instanceof \WP_HTTP_Response) {
            return $result;
        }

        $result->header('Cache-Control', 'no-store, private');
        $data = $result->get_data();
        if ($result->get_status() === 403 && \is_array($data) && ($data['code'] ?? null) === 'rest_cookie_invalid_nonce') {
            $result->set_data(['error' => Container::translator()->t('COM_EVENTGALLERY_FORM_TOKEN_EXPIRED'), 'code' => 'invalid_token']);
        }

        return $result;
    }

    /**
     * WordPress answers every Origin with Access-Control-Allow-Origin and Allow-Credentials
     * (rest_send_cors_headers()), so the page of any site could read the cart of the visitor. An
     * Origin which is not this site (Origin: null included) gets none of the CORS headers; the
     * browser then refuses to hand the answer to that page.
     */
    private static function refuseForeignOrigin(): void
    {
        $origin = get_http_origin();
        if ($origin === '' || is_allowed_http_origin($origin) !== '') {
            return;
        }

        remove_filter('rest_pre_serve_request', 'rest_send_cors_headers');
        // set by the server before the route ran
        header_remove('Access-Control-Expose-Headers');
        header_remove('Access-Control-Allow-Headers');
    }

    /**
     * On rest_pre_serve_request: prints the dialog of this request as HTML in place of the JSON
     * the REST API would send.
     *
     * @param bool              $served whether somebody sent the answer already
     * @param \WP_HTTP_Response $result
     * @param \WP_REST_Request  $request
     *
     * @return bool
     */
    public static function serve($served, $result, $request)
    {
        $html = self::$fragment;
        self::$fragment = null;
        if ($served || $html === null || !\in_array(self::below((string) $request->get_route()), ['/dialog', '/dialog/multi'], true)) {
            return $served;
        }

        if (!headers_sent()) {
            header('Content-Type: text/html; charset=' . get_option('blog_charset'));
        }
        echo wp_kses($html, self::allowed(), self::protocols());

        return true;
    }

    /**
     * The elements and attributes of a format dialog: those of a post and the controls
     * (CONTROLS).
     *
     * @return array<string, array<string, bool>>
     */
    public static function allowed(): array
    {
        $allowed = wp_kses_allowed_html('post');
        foreach (self::CONTROLS as $element => $attributes) {
            $allowed[$element] = $attributes + ($allowed[$element] ?? []);
        }

        return $allowed;
    }

    /**
     * The protocols an address of a dialog may have.
     *
     * @return string[]
     */
    public static function protocols(): array
    {
        return ['http', 'https', 'mailto'];
    }

    /**
     * The path of a route below the routes of the cart - '' for the cart itself -, or null for a
     * route which is not one of them.
     */
    private static function below(string $route): ?string
    {
        $base = '/' . EventsRoute::ROUTES . self::PATH;
        if ($route === $base) {
            return '';
        }

        return str_starts_with($route, $base . '/') ? substr($route, \strlen($base)) : null;
    }
}
