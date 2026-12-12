<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Admin;

use Svenbluege\Component\Eventgallery\Administrator\Library\Backend\CacheListing;
use Svenbluege\Component\Eventgallery\Administrator\Library\Backend\MaintenanceToolbars;
use Svenbluege\Component\Eventgallery\Site\Library\Container;

defined('ABSPATH') || exit;

/**
 * What the views of the three tool screens hand their templates on WordPress - what
 * View\Sync\HtmlView, View\Thumbnailgenerator\HtmlView and View\Cache\HtmlView of the component
 * hand them on Joomla (concepts/maintenance-screens.md, "One template on both platforms"):
 *
 * - the token of the routes of the tools and the header it travels in, from the CSRF port: the
 *   `wp_rest` nonce of the user in `X-WP-Nonce` (Rest\AdminRoutes). The templates keep the internal
 *   addresses of the tasks; the URL builder makes them the routes (AdminRoutes::TASKS);
 * - the batch sizes of N11: smaller than on Joomla, so that every request stays within the time
 *   limit of a host, which a plugin cannot raise - a request of the sync reads 10 images, one of the
 *   Thumbnail Creator makes the thumbnails of one image; 4 requests in flight, as on Joomla;
 * - the command of WP-CLI which does the same work without a time limit, for the note of the page;
 * - the listing of Clear Cache: the image cache, the one cache of the plugin;
 * - the toolbar, the definition of the shared code (Backend\MaintenanceToolbars).
 *
 * The screens have no record and no task of the admin page (Admin\Screens, the kind `tool`).
 * architecture/wordpress-backend-routes.md, "The tool screens".
 */
final class ToolScreens
{
    /** The images of one request of the second phase of Sync Database (N11). */
    public const SYNC_FILES_PER_REQUEST = 10;

    /** The images of one request of the Thumbnail Creator: one, whose thumbnails can take seconds (N11). */
    public const THUMBNAILS_PER_REQUEST = 1;

    /** The requests in flight, as on Joomla. */
    public const LANES = 4;

    /** The commands of WP-CLI the note of a screen names. */
    public const SYNC_COMMAND = 'wp eventgallery sync';

    public const THUMBNAILS_COMMAND = 'wp eventgallery thumbnails';

    /** Sync Database. */
    public static function sync(BackendView $view): void
    {
        self::batch($view, self::SYNC_FILES_PER_REQUEST, self::SYNC_COMMAND);
        // WordPress has no Smart Search
        $view->finderWarning = false;
        $view->setToolbar(MaintenanceToolbars::sync());
    }

    /** The Thumbnail Creator. */
    public static function thumbnails(BackendView $view): void
    {
        self::batch($view, self::THUMBNAILS_PER_REQUEST, self::THUMBNAILS_COMMAND);
        $view->setToolbar(MaintenanceToolbars::thumbnailgenerator());
    }

    /** Clear Cache: the folders of the image cache, one per event. */
    public static function cache(BackendView $view): void
    {
        self::token($view);
        $view->folders = CacheListing::ofThePlatform();
        $view->setToolbar(MaintenanceToolbars::cache());
    }

    private static function batch(BackendView $view, int $size, string $command): void
    {
        self::token($view);
        $view->batchSize = $size;
        $view->parallelRequests = self::LANES;
        $view->cliCommand = $command;
    }

    /** The nonce of the REST API and its header, as the scripts send it to the routes of the tools. */
    private static function token(BackendView $view): void
    {
        $view->csrfToken = Container::csrf()->token();
        $view->tokenHeader = Container::csrf()->header();
    }
}
