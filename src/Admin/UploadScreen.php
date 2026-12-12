<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Admin;

use Svenbluege\Component\Eventgallery\Administrator\Library\Backend\UploadScreen as UploadOfTheEvent;
use Svenbluege\Component\Eventgallery\Administrator\Library\Backend\UploadToolbar;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FolderFactory;

defined('ABSPATH') || exit;

/**
 * What the view of the upload screen hands its template on WordPress - what
 * View\Upload\HtmlView of the component hands it on Joomla (concepts/upload-screen.md, "One
 * screen, two clients"):
 *
 * - the event of the address (`folderid`): what the template prints of it is the shared
 *   Backend\UploadScreen. An id nobody has, no id, and an event of a kind the plugin does not
 *   carry lead to the overview with the note `notfound`;
 * - the client `administrator` and the limit of WordPress, wp_max_upload_size() - the smaller of
 *   the two settings of PHP, which a filter of the site may lower;
 * - the token of the routes of the upload and its header, from the CSRF port: the `wp_rest`
 *   nonce of the user in `X-WP-Nonce` (Rest\AdminRoutes). The template keeps the internal
 *   addresses of the tasks; the URL builder makes them the routes with the folder;
 * - the image list of the event as the end of a run; no Google Photos and no Smart Search: the
 *   plugin has no tasks of Google Photos and no Smart Search;
 * - the toolbar of the shared code: Images, Edit event, and Close to the event list.
 *
 * No keepalive: the dashboard has its heartbeat, the nonce lives 12 to 24 hours, and the uploader
 * reads a fresh one from the page when it resumes. The screen has no record and no task of the
 * admin page (Admin\Screens, the kind `tool`). architecture/wordpress-backend-routes.md, "The tool
 * screens".
 */
final class UploadScreen
{
    /** The view of the upload screen, prepared from the address of the request. */
    public static function prepare(BackendView $view): void
    {
        $id = filter_input(INPUT_GET, 'folderid', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $folder = \is_int($id) ? FolderFactory::getInstance()->getCarriedFolderById($id) : null;
        if ($folder === null) {
            Screens::redirect(Notes::address('', 'notfound'));
        }

        $view->uploadScreen = new UploadOfTheEvent($folder);
        $view->client = 'administrator';
        $view->maxFileSize = (int) wp_max_upload_size();
        $view->csrfToken = Container::csrf()->token();
        $view->tokenHeader = Container::csrf()->header();
        $view->doneUrl = $view->url(FileScreens::listAddress((int) $folder->getId()), false);
        $view->googlePickerUrls = [];
        $view->searchIndexUrl = '';
        $view->setToolbar(UploadToolbar::of((int) $folder->getId()));
    }
}
