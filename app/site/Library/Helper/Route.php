<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Helper;

use Svenbluege\Component\Eventgallery\Site\Library\Common\RouteHelper;

defined('ABSPATH') || exit;

abstract class Route
{
    protected static $routehelper = null;

    protected static function getRouteHelper() {
        if (self::$routehelper == null) {
            self::$routehelper = new RouteHelper();
        }
        return self::$routehelper;
    }

    public static function getCategoryRoute($catid, /** @noinspection PhpUnusedParameterInspection */$language = 0) {
        return self::getRouteHelper()->getCategoryRoute($catid, $language);
    }

    /**
     * creates a link based on a category id
     * @param $catid
     * @param null $itemid
     * @throws Exception
     * @return string
     */
    public static function createCategoryRoute($catid, $itemid = null) {
        return self::getRouteHelper()->createCategoryRoute($catid, $itemid);
    }

    /**
     * create the route for a ucm link like from the tag component.
     *
     * @param $id
     * @param int $catid
     * @param int $language
     */
    public static function getEventRoute($id, $catid = 0, $language = 0, $layout = null) {
        return self::getRouteHelper()->getEventRoute($id, $catid, $language, $layout);
    }

    /**
     * creates a link to an event
     * @param $foldername
     * @param array $tags
     * @param $catid
     * @param null $itemid
     * @params String $targetLanguageCode
     * @throws Exception
     * @return string
     */
    public static function createEventRoute($foldername, $tags, $catid, $itemid = null, $targetLanguageCode = null)
    {
        return self::getRouteHelper()->createEventRoute($foldername, $tags, $catid, $itemid, $targetLanguageCode);
    }

    /**
     * The placement which shows an event (Port\PlacementsInterface::ofEvent()): an object
     * with `id` and `query['view']` - on Joomla the menu item, hence the name -, or null.
     *
     * @param $targetLanguageCode
     * @param array $tags
     * @param $catid
     * @param $foldername
     * @param $itemid
     * @return object|null
     */
    public static function getMenuItemidForEvent($targetLanguageCode, $tags, $catid, $foldername, $itemid)
    {
        return self::getRouteHelper()->getMenuItemidForEvent($targetLanguageCode, $tags, $catid, $foldername, $itemid);
    }

    /**
     * The address of an event from a page of the component: the event with the menu item of
     * the page and, below a category, the category of the page; the caller turns it into a
     * URL with $this->url().
     *
     * @param string $foldername
     * @param int|string|null $itemid the menu item of the page
     * @param int|string|null $catid the category of the page, none for 'root'
     * @return string
     */
    public static function createEventPageRoute($foldername, $itemid = null, $catid = null)
    {
        return self::getRouteHelper()->createEventPageRoute($foldername, $itemid, $catid);
    }

    /**
     * The link to an event from a template: in a module (rendermode "module") the route of
     * the event with the menu item of the module, else the route from the page with its menu
     * item and category. One decision for the lists of events and the event thumbnails; until
     * 7.0.0 five snippets carried a copy of it.
     *
     * @param \Svenbluege\Component\Eventgallery\Site\Library\Folder\Folder $folder
     * @param \Svenbluege\Component\Eventgallery\Site\Library\View\ViewContextInterface $view the template's $this
     * @return string the URL
     */
    public static function eventLinkOf($folder, $view)
    {
        if (isset($view->rendermode) && $view->rendermode == 'module') {
            return $view->url(self::createEventRoute($folder->getFolderName(), $folder->getTags(), $folder->getCategoryId(), $view->config->getMenuItem()->getMenuItemId()));
        }

        return $view->url(self::createEventPageRoute(
            $folder->getFolderName(),
            $view->currentItemid ?? null,
            isset($view->category) ? $view->category->id : null
        ));
    }

    /**
     * The address of the single image page of a file, with the menu item and the category
     * of the page which links it; the caller turns it into a URL with $this->url().
     *
     * @param string $foldername
     * @param string $filename
     * @param int|string|null $itemid
     * @param int|string|null $catid the category of the page, none for 'root'
     * @param string|null $layout a layout of the page, `minipage` for the page a shared link opens
     * @return string
     */
    public static function createImageRoute($foldername, $filename, $itemid = null, $catid = null, ?string $layout = null)
    {
        return self::getRouteHelper()->createImageRoute($foldername, $filename, $itemid, $catid, $layout);
    }

    /**
     * The address of the share dialog of a file (the raw layout "share" of the single
     * image page); the caller turns it into a URL with $this->url(). A page of an article
     * passes its own address, so that the dialog can share the article.
     *
     * @param string $foldername
     * @param string $filename
     * @param int|string|null $itemid
     * @param string|null $articleUrl
     * @return string
     */
    public static function createShareRoute($foldername, $filename, $itemid = null, $articleUrl = null)
    {
        return self::getRouteHelper()->createShareRoute($foldername, $filename, $itemid, $articleUrl);
    }

    /*
     * The other internal addresses of the component; Common\RouteHelper says what each one is.
     */

    public static function createEventPagingRoute($foldername, $catid, $itemid, ?int $limit = null, int $limitstart = 0)
    {
        return self::getRouteHelper()->createEventPagingRoute($foldername, $catid, $itemid, $limit, $limitstart);
    }

    public static function createEventsRoute($itemid, int $limitstart = 0)
    {
        return self::getRouteHelper()->createEventsRoute($itemid, $limitstart);
    }

    public static function createCategoriesRoute($itemid, $catid = null)
    {
        return self::getRouteHelper()->createCategoriesRoute($itemid, $catid);
    }

    public static function createPlacementRoute($itemid, $catid = null, int $limitstart = 0)
    {
        return self::getRouteHelper()->createPlacementRoute($itemid, $catid, $limitstart);
    }

    public static function createPasswordRoute($foldername, $itemid = null, string $password = '')
    {
        return self::getRouteHelper()->createPasswordRoute($foldername, $itemid, $password);
    }

    public static function createEventAccessRoute(?string $task = null)
    {
        return self::getRouteHelper()->createEventAccessRoute($task);
    }

    public static function createCartRoute(?string $task = null, ?string $layout = null, ?string $format = null)
    {
        return self::getRouteHelper()->createCartRoute($task, $layout, $format);
    }

    public static function createCheckoutRoute(?string $task = null)
    {
        return self::getRouteHelper()->createCheckoutRoute($task);
    }

    public static function createImageSetSelectionRoute()
    {
        return self::getRouteHelper()->createImageSetSelectionRoute();
    }

    public static function createTaskRoute(string $task, string $format)
    {
        return self::getRouteHelper()->createTaskRoute($task, $format);
    }

    public static function createDownloadRoute($foldername, $filename, bool $forSharing = false, ?string $task = null)
    {
        return self::getRouteHelper()->createDownloadRoute($foldername, $filename, $forSharing, $task);
    }

    public static function createMailThumbRoute($orderId, $lineItemId, $token)
    {
        return self::getRouteHelper()->createMailThumbRoute($orderId, $lineItemId, $token);
    }

    public static function createOrderDownloadRoute($orderId, $token, $lineItemId = null)
    {
        return self::getRouteHelper()->createOrderDownloadRoute($orderId, $token, $lineItemId);
    }

    public static function createTrackOrderRoute($documentNumber = null)
    {
        return self::getRouteHelper()->createTrackOrderRoute($documentNumber);
    }

    public static function createOrdersRoute()
    {
        return self::getRouteHelper()->createOrdersRoute();
    }

    public static function createImageFormRoute(string $layout, $foldername, $filename)
    {
        return self::getRouteHelper()->createImageFormRoute($layout, $foldername, $filename);
    }

    public static function createAdministrationRoute(string $view)
    {
        return self::getRouteHelper()->createAdministrationRoute($view);
    }

    public static function createBackendRoute(string $view)
    {
        return self::getRouteHelper()->createBackendRoute($view);
    }
}
