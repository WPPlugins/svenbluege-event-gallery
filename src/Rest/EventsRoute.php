<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Rest;

use Svenbluege\Component\Eventgallery\Site\Library\Access\ImageAccess;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FolderFactory;
use Svenbluege\Component\Eventgallery\Site\Library\File\File;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\Folder;
use Svenbluege\Eventgallery\WordPress\Plugin;

defined('ABSPATH') || exit;

/**
 * What the editor of the blocks asks the site: which events there are, and which images an
 * event has - for the two selects of the blocks `eventgallery/event` and `eventgallery/image`
 * (blocks/editor.js). The first routes of the plugin in the REST API, in its namespace
 * `eventgallery/v1` (decision D20).
 *
 *   GET eventgallery/v1/events                  [{"folder": "2022-mallorca", "name": "Mallorca II"}, ...]
 *   GET eventgallery/v1/events/<folder>/files   [{"file": "IMG_1.jpg", "title": "A pine"}, ...]
 *
 * **Who may ask for the events**: who may edit the posts of others (LIST_CAPABILITY,
 * `edit_others_posts`: an editor and an administrator have it, an author and a contributor
 * do not), or who may manage Event Gallery (`eventgallery_manage`, asked through the identity
 * port). The list names every event of the site - also one which is not published yet and
 * one behind a password -, and that is for who is trusted with the content of the whole site
 * or with the events, not for who writes posts of his own (the maintainer, 2026-10-13;
 * source/documentation_internal/decisions/wordpress-edition.md). Everybody
 * else gets the refusal of WordPress (401 for a visitor, 403 for a user), with nothing in it.
 * The editor of the blocks is told beforehand whether its user gets the list (mayList(), and
 * Frontend\Blocks hands it to the script), and does not ask where he does not: an author and
 * a contributor type the folder name of the event.
 *
 * **Who may ask for the images of an event**: who may edit posts (CAPABILITY, `edit_posts`) -
 * who can put a block into one.
 *
 * **What they answer, and nothing more**: of an event its folder name, which a block and a
 * shortcode name it by, and its name without markup - of every event of the site, published
 * or not: an editor may prepare a page for an event which is published later. An event the
 * plugin cannot show yet (its images lie on Flickr or on a shared page) is left
 * out. Of an image its file name and its title without markup - the published images of an
 * event a text may show to everybody; an event with a password or for some roles answers an
 * empty list, as its block shows the locked placeholder whichever image is named. No
 * description, no password, no roles, no address of a file.
 *
 * **A folder name no event has** is a 404 for who gets the list - he chose from it, and the
 * event is gone. For who does not it is an empty list, the answer of an event which is not
 * published or stands behind a password: who types names is not told which of them exist.
 */
final class EventsRoute
{
    /** The namespace of the routes of the plugin in the REST API. */
    public const ROUTES = 'eventgallery/v1';

    /** What a user needs to ask for the images of an event: the capability of who writes posts. */
    public const CAPABILITY = 'edit_posts';

    /**
     * What a user needs to get the list of the events: the capability of who edits what
     * others wrote. The roles of WordPress which have it are the editor and the
     * administrator; the author and the contributor have `edit_posts` and not this. A
     * capability and no role: a site with roles of its own decides by what a role may do. Who
     * may manage Event Gallery gets the list as well (mayList()).
     */
    public const LIST_CAPABILITY = 'edit_others_posts';

    /**
     * Called when the plugin starts: the routes are told to WordPress when a request is one
     * of the REST API, and in no other.
     */
    public static function register(): void
    {
        add_action('rest_api_init', [self::class, 'routes']);
    }

    public static function routes(): void
    {
        register_rest_route(self::ROUTES, '/events', [
            'methods' => \WP_REST_Server::READABLE,
            'callback' => [self::class, 'events'],
            'permission_callback' => [self::class, 'mayList'],
        ]);
        register_rest_route(self::ROUTES, '/events/(?P<folder>[^/]+)/files', [
            'methods' => \WP_REST_Server::READABLE,
            'callback' => [self::class, 'files'],
            'permission_callback' => [self::class, 'mayAsk'],
            'args' => [
                'folder' => [
                    'description' => __('The folder name of an event.', 'svenbluege-event-gallery'),
                    'type' => 'string',
                    'required' => true,
                ],
            ],
        ]);
    }

    /** The permission callback of the images of an event. */
    public static function mayAsk(): bool
    {
        return current_user_can(self::CAPABILITY);
    }

    /**
     * The permission callback of the list of the events - and what the editor of the blocks
     * is told about its user, so that it asks only where it gets an answer.
     */
    public static function mayList(): bool
    {
        return current_user_can(self::LIST_CAPABILITY) || Container::identity()->current()->canManage();
    }

    /**
     * The events of the site, by their names.
     *
     * @return \WP_REST_Response a list of {folder, name}
     */
    public static function events()
    {
        $database = Plugin::database();
        $query = $database->getQuery(true)
            ->select($database->quoteName('folder'))
            ->from($database->quoteName('#__eventgallery_folder'))
            ->order($database->quoteName('folder'));

        $events = [];
        foreach ($database->setQuery($query)->loadColumn() as $folder) {
            $event = self::eventOf((string) $folder);
            if ($event !== null) {
                $events[] = ['folder' => (string) $event->getFolderName(), 'name' => self::words((string) $event->getDisplayName())];
            }
        }
        usort($events, static fn (array $a, array $b): int => strnatcasecmp($a['name'], $b['name']) ?: strcmp($a['folder'], $b['folder']));

        return rest_ensure_response($events);
    }

    /**
     * The published images of an event, in the order of the event.
     *
     * @param \WP_REST_Request $request
     *
     * @return \WP_REST_Response|\WP_Error a list of {file, title}; for a folder name no event
     *                                     has 404 - and an empty list for who does not get
     *                                     the list of the events
     */
    public static function files($request)
    {
        $event = self::eventOf(self::named((string) $request['folder']));
        if ($event === null) {
            if (!self::mayList()) {
                // as an event he may not know of: nothing says whether the name exists
                return rest_ensure_response([]);
            }

            return new \WP_Error('eventgallery_no_such_event', __('No event has this folder name.', 'svenbluege-event-gallery'), ['status' => 404]);
        }

        $files = [];
        // what a text may show to everybody; a protected event shows a placeholder for each image
        if (ImageAccess::getInstance()->canShowInArticle($event)->allowed) {
            foreach ($event->getFiles() as $file) {
                if ($file instanceof File) {
                    $files[] = ['file' => (string) $file->getFileName(), 'title' => self::words((string) $file->getFileTitle())];
                }
            }
        }

        return rest_ensure_response($files);
    }

    /**
     * The folder name a route carries in its path, as it was written: without the slashes
     * WordPress adds to every variable of a request - an apostrophe of a name, which a script
     * sends as it is (encodeURIComponent() leaves it), arrived as `\'` -, and decoded once.
     * WordPress hands a route of the path over as the browser sent it
     * (`/wp-json/eventgallery/v1/events/a%2Bb/files`); where permalinks are plain the route
     * is a value of the query (`?rest_route=/...`), which PHP has decoded already - decoded
     * once more, a name with a percent sign and two digits behind it named another event.
     * The same reading as Addresses\PageRequest::written().
     */
    private static function named(string $written): string
    {
        $written = wp_unslash($written);

        return filter_has_var(INPUT_GET, 'rest_route') ? $written : rawurldecode($written);
    }

    /** The event of a folder name; null for none, and for one the plugin cannot read yet. */
    private static function eventOf(string $folder): ?Folder
    {
        if ($folder === '') {
            return null;
        }
        try {
            $event = FolderFactory::getInstance()->getFolder($folder);
        } catch (\Error $error) {
            if (Plugin::notInThePlugin($error) === null) {
                throw $error;
            }

            return null;
        }

        return $event instanceof Folder ? $event : null;
    }

    /** A text an editor wrote as plain words: a select shows no markup. */
    private static function words(string $text): string
    {
        return trim(html_entity_decode(wp_strip_all_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }
}
