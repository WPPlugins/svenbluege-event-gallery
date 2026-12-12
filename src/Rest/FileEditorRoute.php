<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Rest;

use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Eventgallery\WordPress\Admin\FileScreens;
use Svenbluege\Eventgallery\WordPress\Admin\FormMarkup;

defined('ABSPATH') || exit;

/**
 * The inline editor of the image list on WordPress: what the raw view of the image form of the
 * component (`task=file.edit&...&format=raw` and the save `file.save` with `format=raw`) is on
 * Joomla, as two routes of the REST API below the routes of the backend
 * (architecture/wordpress-backend-routes.md, "The inline editor"):
 *
 *   GET  eventgallery/v1/admin/files/<id>/editor?reorder=0|1   200, text/html: the form of the editor
 *   POST eventgallery/v1/admin/files/<id>/editor               200, text/html: the answer of a save
 *
 * - **Who may use them**: a user who may manage and edit (`core.manage`, which the dispatcher of
 *   Joomla asks, and `core.edit`, the action of the edit task and save), through the identity port in the permission_callback. The token is the nonce of the
 *   REST API (`wp_rest`) in `X-WP-Nonce`, which the script of the list sends as the wrapper of the
 *   page names it: without it a user is nobody to the REST API (401), a user without the
 *   capability gets 403. An id nobody has is a 404 without a body. Nothing is cached.
 * - **The form** (GET) is the template file/edit_modal: the title on one line, the caption, the
 *   format set, "Show in the image list" - disabled for a user without core.edit.state - and, for a
 *   list which may be reordered (`reorder=1`), a user who may change the state and an event in
 *   manual order, the Position.
 * - **The save** (POST) reads the fields below `jform` of the body, through the filters of the
 *   form; the state fields only for a user with core.edit.state, and the Position moves the image
 *   only for him. The answer is the template file/content_modal: the messages of the save and the
 *   texts cell of the row, or the address of the list page which shows the moved image; a refused
 *   value answers the form again with its sentence (Admin\FileScreens::saveFromTheEditor()).
 * - **The markup goes out as HTML**: every value was escaped where the templates print it, and the
 *   whole is filtered once more against the elements and attributes of the form markup of the
 *   engine (Admin\FormMarkup) and of the texts cell and the buttons of the editor (allowed()).
 *
 * The templates keep the internal addresses of the editor; the URL builder makes each the address
 * of its route (ofTheEditor()), and on these routes the addresses of the screens are those of the
 * admin page, as the language file is the one of the backend (AdminRoutes::isAsked()).
 */
final class FileEditorRoute
{
    /** The path of the routes below the routes of the backend (AdminRoutes::PATH). */
    public const PATH = '/files/(?P<id>\d+)/editor';

    /** @var string|null the markup of the answer of this request, between the callback and the moment it is sent */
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
        // the backend's: the index of the namespace, which everybody may read, does not name them
        register_rest_route(EventsRoute::ROUTES, AdminRoutes::PATH . self::PATH, [
            [
                'methods' => 'GET',
                'callback' => [self::class, 'editor'],
                'permission_callback' => [self::class, 'mayUse'],
                'show_in_index' => false,
            ],
            [
                'methods' => 'POST',
                'callback' => [self::class, 'save'],
                'permission_callback' => [self::class, 'mayUse'],
                'show_in_index' => false,
            ],
        ]);
        add_filter('rest_pre_serve_request', [self::class, 'serve'], 10, 3);
    }

    /**
     * Whether the request is one of these routes, as WordPress read its route: the URL builder
     * gives their markup the addresses of the admin page (Platform\WordPressUrlBuilder).
     */
    public static function isAsked(): bool
    {
        $wp = $GLOBALS['wp'] ?? null;
        $route = \is_object($wp) && \is_array($wp->query_vars ?? null) ? ($wp->query_vars['rest_route'] ?? '') : '';

        return \is_string($route) && (bool) preg_match('~^/' . preg_quote(EventsRoute::ROUTES . AdminRoutes::PATH, '~') . '/files/\d+/editor/?$~', '/' . ltrim($route, '/'));
    }

    /** Who may use the editor: who may manage and edit (core.manage, core.edit), as the dispatcher and the edit task of Joomla ask. */
    public static function mayUse($request): bool
    {
        $visitor = Container::identity()->current();

        return $visitor->may('core.manage') && $visitor->may('core.edit');
    }

    /**
     * The address of the route of the editor of an image, as `?rest_route=` on the home address.
     *
     * @param array<string, int> $words `reorder` for the form of a list which may be reordered
     */
    public static function address(int $id, array $words = []): string
    {
        $address = AdminRoutes::address('/files/' . $id . '/editor');

        // appended, not by add_query_arg(), which would encode the path of rest_route again
        return $words === [] ? $address : $address . '&' . http_build_query($words, '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * The route of an internal address of the editor, as the templates of the component write them:
     * the edit task in the raw format (`task=file.edit&id=5&tmpl=component&format=raw&reorder=1`,
     * the pencil of a row) and the action of the form of the editor (`format=raw&layout=edit&id=5`).
     * Null for any other address.
     *
     * @param array<string, mixed> $query the query words of the internal address, decoded
     */
    public static function ofTheEditor(array $query): ?string
    {
        $id = $query['id'] ?? null;
        if (($query['format'] ?? null) !== 'raw' || !\is_string($id) || !ctype_digit($id) || (int) $id < 1) {
            return null;
        }
        $task = $query['task'] ?? null;
        if ($task === 'file.edit') {
            return self::address((int) $id, ($query['reorder'] ?? null) === '1' ? ['reorder' => 1] : []);
        }
        if ($task === null && !isset($query['view']) && ($query['layout'] ?? null) === 'edit') {
            return self::address((int) $id);
        }

        return null;
    }

    /**
     * The form of the editor of an image: 200 with the form, which serve() prints, or 404.
     *
     * @param \WP_REST_Request $request
     *
     * @return \WP_REST_Response
     */
    public static function editor($request)
    {
        $id = (int) $request->get_param('id');

        return self::answer(FileScreens::editor($id, (string) $request->get_param('reorder') === '1'));
    }

    /**
     * A save of the editor: 200 with the answer of the save or the form again, which serve()
     * prints, or 404 for an image nobody has.
     *
     * @param \WP_REST_Request $request
     *
     * @return \WP_REST_Response
     */
    public static function save($request)
    {
        $id = (int) $request->get_param('id');
        $body = (array) $request->get_body_params();
        $posted = \is_array($body['jform'] ?? null) ? $body['jform'] : [];

        return self::answer(FileScreens::saveFromTheEditor($id, $posted));
    }

    /**
     * On rest_pre_serve_request: prints the markup of this request as HTML in place of the JSON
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
        if ($served || $html === null || !preg_match('~^/' . preg_quote(EventsRoute::ROUTES . AdminRoutes::PATH, '~') . '/files/\d+/editor$~', (string) $request->get_route())) {
            return $served;
        }

        if (!headers_sent()) {
            header('Content-Type: text/html; charset=' . get_option('blog_charset'));
        }
        echo wp_kses($html, self::allowed());

        return true;
    }

    /**
     * The elements and attributes of the editor and of its answer, for wp_kses(): the form markup
     * of the engine (Admin\FormMarkup), the buttons and the link of the editor, the code of a file
     * name in the texts cell, the alerts above the fields.
     *
     * @return array<string, array<string, bool>>
     */
    public static function allowed(): array
    {
        $allowed = FormMarkup::ALLOWED;
        $allowed['a'] = ['href' => true, 'class' => true, 'data-*' => true];
        $allowed['code'] = ['class' => true, 'data-*' => true];

        return $allowed;
    }

    /** The answer of a callback: the markup for serve(), or a 404 without a body. */
    private static function answer(?string $html): \WP_REST_Response
    {
        self::$fragment = $html;
        $response = new \WP_REST_Response(null, $html === null ? 404 : 200);
        $response->header('Cache-Control', 'no-store, private');

        return $response;
    }
}
