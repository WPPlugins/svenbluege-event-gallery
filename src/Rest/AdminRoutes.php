<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Rest;

use Svenbluege\Component\Eventgallery\Administrator\Library\Backend\CacheApi;
use Svenbluege\Component\Eventgallery\Administrator\Library\Backend\SyncApi;
use Svenbluege\Component\Eventgallery\Administrator\Library\Backend\ThumbnailApi;
use Svenbluege\Component\Eventgallery\Administrator\Library\Backend\UploadApi;
use Svenbluege\Component\Eventgallery\Administrator\Library\Backend\UploadLimits;
use Svenbluege\Component\Eventgallery\Site\Library\Common\MediaHelper;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FolderFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\S3Folder;
use Svenbluege\Component\Eventgallery\Site\Library\Port\LoggerInterface;
use Svenbluege\Eventgallery\WordPress\Sync\FolderSync;

defined('ABSPATH') || exit;

/**
 * The tools of the backend as the scripts reach them on WordPress: one route of the REST API per
 * action of the action classes of the backend Library, what the tasks of the sync, thumbnail
 * generator, cache and upload controllers are on Joomla (source/documentation_internal/
 * architecture/wordpress-backend-routes.md, "The routes of the tools").
 *
 *   POST eventgallery/v1/admin/sync/init            the rows of Sync Database
 *   POST eventgallery/v1/admin/sync/folder          folder, foldertype
 *   POST eventgallery/v1/admin/sync/files           folder[], file[]
 *   POST eventgallery/v1/admin/thumbnails/init      the rows of the Thumbnail Generator
 *   POST eventgallery/v1/admin/thumbnails/folder    folder, refreshetags
 *   POST eventgallery/v1/admin/thumbnails/files     folder[], file[]
 *   GET  eventgallery/v1/admin/thumbnails/missing   the counter of the missing thumbnails
 *   POST eventgallery/v1/admin/cache/clear          images, googlephotos, googlephotossharedpage, flickr, general
 *   POST eventgallery/v1/admin/upload               multipart: file; folder, doresize, overwrite
 *   POST eventgallery/v1/admin/upload/exists        folder, names[]
 *
 * **Who may ask**: a user who may do the action of the route (the fourth field of ACTIONS), the
 * action the Joomla controller of the tool asks - core.manage for the sync, the thumbnails and the
 * cache, core.edit for the upload -, asked through the identity port (may()) in the
 * permission_callback before an action runs. **The token is the nonce of the REST API**
 * (`wp_rest`, decision N7 (a)): WordPress knows a user who is signed in by his cookie only with
 * it, in the header `X-WP-Nonce` or the field `_wpnonce`. Without it he is nobody, and the route
 * answers 401; a stale nonce or the one of another user is WordPress's 403
 * (`rest_cookie_invalid_nonce`); an address nobody registered its 404 (`rest_no_route`). The
 * routes word none of these differently.
 *
 * **What is taken** is what the sync of the plugin takes (Sync\FolderSync): the sync of a folder
 * gives a row to no file FolderSync::refusedFile() refuses - a video, a link, a file whose
 * content is no image - and names each with its reason in the notes; a folder which is a link
 * becomes no event, is listed with its sentence and is neither synced nor read, image by image
 * (refusedFolder()); the upload refuses a video, and a file or an event folder which is a link,
 * with 415 (refusedRow(), refusedUpload()).
 *
 * **What is read**: per action the values of INPUT, by kind, and the uploaded file from the files
 * of the request; nothing else of the request. The folder of an upload travels in the address
 * (ofTheTask()). A body PHP threw away - a file over post_max_size - is a 413 with the limit
 * before the upload runs, as on Joomla. **Every answer says `Cache-Control: no-store`**, a
 * refusal of WordPress too. The data is the JSON of the Joomla tasks, an error is
 * `{"error": <sentence>}` with its fields and its status. The sentences are keys of the backend
 * language file, which the translator reads on these routes (isAsked()).
 */
final class AdminRoutes
{
    /** The path of the routes in the namespace of the plugin (EventsRoute::ROUTES). */
    public const PATH = '/admin';

    /**
     * Each route below PATH, with its tool, the action of the tool, its method and the action of
     * the component which the user needs: the one the Joomla controller of the tool asks
     * (AjaxGuardTrait::guard() of the sync, the thumbnails and the cache; UploadTaskTrait, which
     * lets a publisher upload without core.manage).
     */
    public const ACTIONS = [
        '/sync/init' => ['sync', 'init', 'POST', 'core.manage'],
        '/sync/folder' => ['sync', 'folder', 'POST', 'core.manage'],
        '/sync/files' => ['sync', 'files', 'POST', 'core.manage'],
        '/thumbnails/init' => ['thumbnails', 'init', 'POST', 'core.manage'],
        '/thumbnails/folder' => ['thumbnails', 'folder', 'POST', 'core.manage'],
        '/thumbnails/files' => ['thumbnails', 'files', 'POST', 'core.manage'],
        '/thumbnails/missing' => ['thumbnails', 'missing', 'GET', 'core.manage'],
        '/cache/clear' => ['cache', 'clear', 'POST', 'core.manage'],
        '/upload' => ['upload', 'upload', 'POST', 'core.edit'],
        '/upload/exists' => ['upload', 'exists', 'POST', 'core.edit'],
    ];

    /** The action classes of the tools. */
    public const TOOLS = [
        'sync' => SyncApi::class,
        'thumbnails' => ThumbnailApi::class,
        'cache' => CacheApi::class,
        'upload' => UploadApi::class,
    ];

    /**
     * What an action reads from the request, by name and kind: `name` a name of an event or a
     * file, a text as it was sent (names are compared as texts); `names` a list of such names;
     * `digits` a number, digits only; `word` one line of text; `flag` true for the word `true`;
     * `file` the uploaded file of that name. Nothing else of the request is read.
     */
    public const INPUT = [
        'sync.init' => [],
        'sync.folder' => ['folder' => 'name', 'foldertype' => 'digits'],
        'sync.files' => ['folder' => 'names', 'file' => 'names'],
        'thumbnails.init' => [],
        'thumbnails.folder' => ['folder' => 'name', 'refreshetags' => 'word'],
        'thumbnails.files' => ['folder' => 'names', 'file' => 'names'],
        'thumbnails.missing' => [],
        'cache.clear' => ['images' => 'name', 'googlephotos' => 'word', 'googlephotossharedpage' => 'word', 'flickr' => 'word', 'general' => 'word'],
        'upload.upload' => ['folder' => 'name', 'file' => 'file', 'doresize' => 'flag', 'overwrite' => 'flag'],
        'upload.exists' => ['folder' => 'name', 'names' => 'names'],
    ];

    /** The pattern of a number of the request. */
    public const DIGITS = '^[0-9]+$';

    /**
     * The task of a Joomla controller which each route of the tools answers: the shared
     * templates of the tool screens keep the internal addresses of these tasks
     * (`index.php?option=com_eventgallery&format=json&task=sync.init`), and the URL builder makes
     * each the address of its route on the admin page of Event Gallery (ofTheTask()).
     */
    public const TASKS = [
        'sync.init' => '/sync/init',
        'sync.processFolder' => '/sync/folder',
        'sync.processFiles' => '/sync/files',
        'thumbnailgenerator.init' => '/thumbnails/init',
        'thumbnailgenerator.processfolder' => '/thumbnails/folder',
        'thumbnailgenerator.processfile' => '/thumbnails/files',
        'cache.process' => '/cache/clear',
        'upload.upload' => '/upload',
        'upload.exists' => '/upload/exists',
    ];

    /**
     * The query words of an internal address of a task which are no words of the route: the
     * component, the view and the task, which the route names, and the format. Every other word
     * travels with the address of the route - the folder of an upload, which the address carries
     * and not the body, because PHP throws a body larger than post_max_size away.
     */
    private const WORDS_OF_THE_TASK = ['option', 'page', 'view', 'task', 'format'];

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
        foreach (self::ACTIONS as $path => [, , $method]) {
            register_rest_route(EventsRoute::ROUTES, self::PATH . $path, [
                'methods' => $method,
                'callback' => [self::class, 'answer'],
                'permission_callback' => [self::class, 'mayUse'],
                // the tools are the backend's: the index of the namespace, which everybody may
                // read, does not name them
                'show_in_index' => false,
            ]);
        }
        add_filter('rest_post_dispatch', [self::class, 'dispatched'], 10, 3);
    }

    /**
     * Who may ask a route: who may do its action of the component (ACTIONS). A route which is
     * not one of ACTIONS is nobody's.
     *
     * @param \WP_REST_Request $request
     */
    public static function mayUse($request): bool
    {
        $action = self::ACTIONS[self::below((string) $request->get_route())][3] ?? null;

        return $action !== null && Container::identity()->current()->may($action);
    }

    /**
     * Whether the request is one of these routes: a request of the REST API below
     * `/eventgallery/v1/admin/`, as WordPress read its route. The translator reads the language
     * file of the backend there, as on the admin page (Platform\WordPressTranslator).
     */
    public static function isAsked(): bool
    {
        $wp = $GLOBALS['wp'] ?? null;
        $route = \is_object($wp) && \is_array($wp->query_vars ?? null) ? ($wp->query_vars['rest_route'] ?? '') : '';

        return \is_string($route) && str_starts_with('/' . ltrim($route, '/'), '/' . EventsRoute::ROUTES . self::PATH . '/');
    }

    /** The address of a route below PATH, as `?rest_route=` on the home address. */
    public static function address(string $path): string
    {
        return add_query_arg('rest_route', '/' . EventsRoute::ROUTES . self::PATH . $path, home_url('/'));
    }

    /**
     * The address of the route which answers the task of an internal address (TASKS): a task of a
     * tool with `format=json`, with the other words of the address (`folder`), encoded once. Null
     * for any other address - also for the same task without `format=json`, which is no request
     * of a script.
     *
     * @param array<string, mixed> $query the query words of the internal address, decoded
     */
    public static function ofTheTask(array $query): ?string
    {
        $task = $query['task'] ?? null;
        if (($query['format'] ?? null) !== 'json' || !\is_string($task) || !isset(self::TASKS[$task])) {
            return null;
        }

        $words = array_filter(
            array_diff_key($query, array_flip(self::WORDS_OF_THE_TASK)),
            static fn ($value): bool => \is_string($value) || \is_int($value)
        );
        $address = self::address(self::TASKS[$task]);

        // appended, not by add_query_arg(), which would encode the path of rest_route again
        return $words === [] ? $address : $address . '&' . http_build_query($words, '', '&', PHP_QUERY_RFC3986);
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
        [$tool, $action] = self::ACTIONS[self::below((string) $request->get_route())] ?? [null, null];
        if ($tool === null) {
            return self::json(['error' => ''], 404);
        }

        // PHP threw the body of a file larger than post_max_size away, and only the address and
        // the headers are left: the answer is the size, as on Joomla, not "no file"
        if ($tool . '.' . $action === 'upload.upload' && self::bodyWasDropped($request)) {
            return self::json(['error' => Container::translator()->t('COM_EVENTGALLERY_EVENT_UPLOAD_ERROR_TOO_LARGE', self::limitText())], 413);
        }

        try {
            $answer = self::tool($tool)->handle($action, self::input($tool . '.' . $action, $request));
        } catch (\Throwable $failed) {
            // what went wrong is for the log of the site, not for the answer
            Container::logger()->log(LoggerInterface::GENERAL, LoggerInterface::ERROR, 'Tool ' . $tool . '.' . $action . ': ' . \get_class($failed) . ': ' . $failed->getMessage());

            return self::json(['error' => Container::translator()->t($tool === 'upload' ? 'COM_EVENTGALLERY_EVENT_UPLOAD_ERROR_SERVER' : 'COM_EVENTGALLERY_SYNC_EVENT_FAILED')], 500);
        }

        return self::json($answer->body(), $answer->status());
    }

    /**
     * The action class of a tool, with the filter of the plugin for the sync and the upload.
     *
     * @return SyncApi|ThumbnailApi|CacheApi|UploadApi
     */
    private static function tool(string $tool): object
    {
        if ($tool === 'sync') {
            return new SyncApi([self::class, 'refusedRow'], [self::class, 'refusedFolder']);
        }
        if ($tool === 'upload') {
            return new UploadApi([self::class, 'refusedUpload']);
        }
        $class = self::TOOLS[$tool];

        return new $class();
    }

    /**
     * Why a file of the folder of an event gets no row from the sync of a route, or null when it
     * may get one: the test of the sync of the plugin (FolderSync::refusedFile()). An object of an
     * event on S3 has no file here: it is taken by its name (FolderSync::refusedRemoteFile()).
     */
    public static function refusedRow(string $folder, string $file): ?string
    {
        $reason = FolderFactory::getInstance()->getFolder($folder) instanceof S3Folder
            ? FolderSync::refusedRemoteFile($file)
            : FolderSync::refusedFile(FolderSync::root() . $folder . DIRECTORY_SEPARATOR, $file);

        return $reason === null ? null : $reason[1];
    }

    /**
     * Why a folder of the images is neither made an event nor synced by a route, or null when it
     * may be: it is a link (FolderSync::refusedFolder()) - what lies behind it is not read. The
     * other reasons of the sync of the plugin, a name which is no folder name and the name of an
     * event in another spelling, the sync of Sync Database asks itself.
     */
    public static function refusedFolder(string $folder): ?string
    {
        // asked per image of a batch: the table is asked only for a link
        if ($folder === '' || !is_link(FolderSync::root() . $folder)) {
            return null;
        }
        $reason = FolderSync::refusedFolder($folder);

        return $reason !== null && $reason[0] === FolderSync::LINK ? $reason[1] : null;
    }

    /**
     * Why an uploaded file is not stored in an event, or null when it may be: the folder of the
     * event or the file of that name in it is a link - what is stored over a link lands where the
     * link points -, or the file is a video, which the plugin shows not yet. The kind and the
     * content of an image the upload asks itself (Backend\UploadApi).
     *
     * @param string $uploaded the path of the uploaded file
     */
    public static function refusedUpload(string $folder, string $file, string $uploaded): ?string
    {
        $translator = Container::translator();
        $path = FolderSync::root() . $folder;
        if (is_link($path)) {
            return $translator->t('COM_EVENTGALLERY_FOLDERSYNC_FOLDER_LINK');
        }
        if (is_link($path . DIRECTORY_SEPARATOR . $file)) {
            return $translator->t('COM_EVENTGALLERY_FOLDERSYNC_FILE_LINK');
        }
        if (FolderSync::isVideo($file, (string) @(new MediaHelper())->getMimeType($uploaded, true))) {
            return $translator->t('COM_EVENTGALLERY_FOLDERSYNC_FILE_VIDEO');
        }

        return null;
    }

    /**
     * Whether PHP threw the body of the request away (UploadLimits::bodyWasDropped()): a POST
     * with a Content-Length, without fields (of a form or of JSON) and without files.
     *
     * @param \WP_REST_Request $request
     */
    public static function bodyWasDropped($request): bool
    {
        return UploadLimits::bodyWasDropped(
            (string) $request->get_method(),
            (int) $request->get_header('content_length'),
            (array) $request->get_body_params() !== [] || (array) $request->get_json_params() !== [],
            (array) $request->get_file_params() !== []
        );
    }

    /**
     * The limit of a file the upload screen names, for a sentence: what wp_max_upload_size()
     * says - the smaller of the two settings of PHP, which a filter of the site may lower.
     */
    public static function limitText(): string
    {
        $limit = (int) wp_max_upload_size();

        return $limit > 0 ? UploadLimits::formatBytes($limit) : '';
    }

    /**
     * What an action reads from the request (INPUT), as the action classes take it.
     *
     * @param \WP_REST_Request $request
     *
     * @return array<string, mixed>
     */
    public static function input(string $action, $request): array
    {
        $input = [];
        foreach (self::INPUT[$action] ?? [] as $name => $kind) {
            if ($kind === 'file') {
                $files = $request->get_file_params();
                $file = \is_array($files) ? ($files[$name] ?? null) : null;
                if (\is_array($file) && isset($file['name'], $file['tmp_name']) && \is_string($file['name']) && \is_string($file['tmp_name'])) {
                    $input[$name] = ['name' => $file['name'], 'tmp_name' => $file['tmp_name'], 'error' => (int) ($file['error'] ?? UPLOAD_ERR_OK)];
                }
                continue;
            }

            $value = $request->get_param($name);
            if ($kind === 'names') {
                if (\is_array($value)) {
                    $input[$name] = array_map(static fn ($one): string => \is_string($one) || \is_int($one) ? (string) $one : '', array_values($value));
                }
                continue;
            }
            if (!\is_string($value) && !\is_int($value)) {
                continue;
            }
            $value = (string) $value;
            if ($kind === 'digits') {
                if (preg_match('/' . self::DIGITS . '/', $value)) {
                    $input[$name] = (int) $value;
                }
            } elseif ($kind === 'flag') {
                $input[$name] = $value === 'true';
            } elseif ($kind === 'word') {
                $input[$name] = sanitize_text_field($value);
            } else {
                $input[$name] = $value;
            }
        }

        return $input;
    }

    /** @param array<mixed> $data */
    private static function json(array $data, int $status): \WP_REST_Response
    {
        $response = new \WP_REST_Response($data, $status);
        $response->header('Cache-Control', 'no-store, private');

        return $response;
    }

    /**
     * On rest_post_dispatch: every answer below `admin/` says no-store - of the tools, of the inline
     * editor (FileEditorRoute) and of the order editor (OrderEditorRoute) -, also a refusal of WordPress
     * before a callback ran (no capability, no or a stale nonce, no route).
     *
     * @param \WP_HTTP_Response $result
     * @param \WP_REST_Server   $server
     * @param \WP_REST_Request  $request
     *
     * @return \WP_HTTP_Response
     */
    public static function dispatched($result, $server, $request)
    {
        if ($result instanceof \WP_HTTP_Response && self::below((string) $request->get_route()) !== null) {
            $result->header('Cache-Control', 'no-store, private');
        }

        return $result;
    }

    /** The path of a route below the routes of the tools, or null for a route which is not one of them. */
    private static function below(string $route): ?string
    {
        $base = '/' . EventsRoute::ROUTES . self::PATH;

        return str_starts_with($route, $base . '/') ? substr($route, \strlen($base)) : null;
    }
}
