<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Common;
defined('ABSPATH') || exit;


use Svenbluege\Component\Eventgallery\Site\Library\Container;

/**
 * The internal addresses of the pages of Event Gallery (index.php?option=com_eventgallery&view=...),
 * as strings: the URL builder of the platform makes a URL of each (Port\UrlBuilderInterface).
 * Helper\Route is the static front of this class, which the templates call. No other class of
 * the Library writes an internal address itself: a change of the form of an address - a new
 * parameter, the escaping of a name - is made here alone.
 *
 * The class names no platform. What only the platform knows - which placement shows an event
 * or a category (on Joomla a menu item), and whether a category exists - it asks the ports
 * Port\PlacementsInterface and Port\TaxonomyInterface.
 */
class RouteHelper
{
    /**
     * creates a link based on a category id
     * @param $catid
     * @param null $itemid the placement the address names; without one the placement which shows
     *                     the category is asked for (Port\PlacementsInterface::ofCategory())
     * @return string
     */
    public function createCategoryRoute($catid, $itemid = null) {

        if (empty($itemid)) {
            $placement = Container::placements()->ofCategory($catid);
            $itemid = $placement !== null ? $placement->id : null;
        }


        $url = 'index.php?option=com_eventgallery&view=categories&catid='.$catid;

        // if not found, return language specific home link
        if ($itemid != NULL) {
            $url .= '&Itemid=' . $itemid;
        }

        return $url;
    }

    /**
     * create the route for a ucm link like from the tag component.
     *
     * @param $id
     * @param int $catid
     * @param int $language
     */
    public function getEventRoute($id, $catid = 0, $language = 0, $layout = null) {

        $temp = explode(':', $id);
        $id  = $temp[0];

        $db    = Container::get(\Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->select('folder')
            ->from('#__eventgallery_folder')
            ->where('id=' . $db->quote($id));

        $db->setQuery($query);
        $row = $db->loadObject();

        return $this->createEventRoute($row->folder, null, null, null);
    }

    /**
     * creates a link to an event
     * @param $foldername
     * @param array $tags
     * @param $catid
     * @param null $itemid the placement the address names; without one the placement which shows
     *                     the event is asked for (getMenuItemidForEvent())
     * @params String $targetLanguageCode
     * @return string
     */
    public function createEventRoute($foldername, $tags, $catid, $itemid = null, $targetLanguageCode = null)
    {
        $foundViewType = NULL;

        if ($itemid == null) {
            $menuItem = $this->getMenuItemidForEvent($targetLanguageCode, $tags, $catid, $foldername, $itemid);
            if ($menuItem != null) {
                $itemid = $menuItem->id;
                $foundViewType = $menuItem->query['view'];
            }
        }

        $url = 'index.php?option=com_eventgallery&view=event&folder=' . rawurlencode((string) $foldername);

        // if not found, return language specific home link
        if ($itemid != NULL) {
            // if this is an event view we don't need to specific additional data.
            if ($foundViewType == 'event') {
                return 'index.php?Itemid=' . $itemid;
            }

            if ($foundViewType == 'categories') {
                if (!empty($catid) && $catid != 0 && $catid != 'root') {
                    $url .= '&catid='.$catid;
                }
            }
            $url .= '&Itemid=' . $itemid;
        }

        return $url;
    }

    /**
     * The address of an event from a page of the component (Helper\Route::createEventPageRoute()):
     * the event with the menu item of the page and, below a category, the category of the page,
     * so that the event page shows the path of the category the visitor came from.
     *
     * @param string $foldername
     * @param int|string|null $itemid the menu item of the page
     * @param int|string|null $catid the category of the page, none for 'root'
     * @return string
     */
    public function createEventPageRoute($foldername, $itemid = null, $catid = null)
    {
        $url = 'index.php?option=com_eventgallery&view=event&folder=' . rawurlencode((string) $foldername);

        $url .= self::itemid($itemid);

        if (!empty($catid) && $catid != 'root') {
            $url .= '&catid=' . $catid;
        }

        return $url;
    }

    /**
     * The address of the single image page of a file (Helper\Route::createImageRoute()).
     *
     * @param string $foldername
     * @param string $filename
     * @param int|string|null $itemid
     * @param int|string|null $catid
     * @param string|null $layout a layout of the page, `minipage` for the page a shared link opens
     * @return string
     */
    public function createImageRoute($foldername, $filename, $itemid = null, $catid = null, ?string $layout = null)
    {
        $url = 'index.php?option=com_eventgallery&view=singleimage&folder=' . rawurlencode((string) $foldername) . '&file=' . rawurlencode((string) $filename);

        if (!empty($catid) && $catid != 'root') {
            $url .= '&catid=' . $catid;
        }

        $url .= self::itemid($itemid);

        if ($layout !== null) {
            $url .= '&layout=' . $layout;
        }

        return $url;
    }

    /**
     * A folder name as a value in the query of an address which is written into a page as
     * it is - the address of a thumbnail, `...&folder=<name>&file=...` (File\LocalFile): who
     * reads the query - PHP, the router of Joomla, the URL builder of WordPress - decodes the
     * value once and gets the name back, letter for letter.
     *
     * Only what would end or change the value, and what an address cannot carry, is written
     * as its escape: `%` (the start of an escape), `+` (a blank for who reads a query), `&`
     * and `#` (the end of the value), white space and a comma (the end of an address in a
     * `srcset`, which the scripts of the gallery split there), and `"`, `<`, `>`, a backslash,
     * `^`, a backtick and the curly brackets with the pipe, which a browser escapes itself or
     * which the escaping of an address drops. Every other character stays as it is - so the
     * address of a name of letters, digits, `-`, `_`, `.`, a round or square bracket or an
     * umlaut is the one it always was, character for character, and no address which worked
     * changes. An internal address, which the URL builder of a platform reads and writes
     * anew, carries the name with rawurlencode() (the methods above).
     */
    public static function folderInAQuery(string $name): string
    {
        $escaped = preg_replace_callback('/[%+&#,"<>\\\\^`{|}]|\s/u', static fn (array $match): string => rawurlencode($match[0]), $name);

        // a name which is no UTF-8: the characters of ASCII
        return $escaped ?? strtr($name, ['%' => '%25', '+' => '%2B', '&' => '%26', '#' => '%23', ' ' => '%20', ',' => '%2C', '"' => '%22', '<' => '%3C', '>' => '%3E']);
    }

    /**
     * The address of the share dialog of a file (Helper\Route::createShareRoute()).
     *
     * @param string $foldername
     * @param string $filename
     * @param int|string|null $itemid
     * @param string|null $articleUrl
     * @return string
     */
    public function createShareRoute($foldername, $filename, $itemid = null, $articleUrl = null)
    {
        $url = 'index.php?option=com_eventgallery&view=singleimage&layout=share&folder=' . rawurlencode((string) $foldername) . '&file=' . rawurlencode((string) $filename);

        if (!empty($itemid)) {
            $url .= '&Itemid=' . $itemid;
        }

        $url .= '&format=raw';

        if (!empty($articleUrl)) {
            $url .= '&articleurl=' . rawurlencode($articleUrl);
        }

        return $url;
    }

    /**
     * The address of a page of the paging of an event (Page\EventPageSource::paging()): the event in
     * the category it was opened in, on the placement, with the size of a page where the
     * request named one and the first image of the page behind the first page.
     *
     * @param string $foldername
     * @param int|string $catid the category, none for 'root'
     * @param int|string|null $itemid the placement
     * @param int|null $limit the size of a page, none when the request named none
     * @param int $limitstart the first image of the page, none for the first page
     * @return string
     */
    public function createEventPagingRoute($foldername, $catid, $itemid, ?int $limit = null, int $limitstart = 0)
    {
        return 'index.php?option=com_eventgallery&view=event&folder=' . rawurlencode((string) $foldername)
            . ($catid != 'root' ? '&catid=' . (int) $catid : '')
            . '&Itemid=' . $itemid
            . self::paging($limit, $limitstart);
    }

    /**
     * The address of a page of the list of events on a placement (Page\EventsPageSource::paging()).
     *
     * @param int|string|null $itemid the placement
     * @param int $limitstart the first event of the page, none for the first page
     * @return string
     */
    public function createEventsRoute($itemid, int $limitstart = 0)
    {
        return 'index.php?option=com_eventgallery&view=events&Itemid=' . $itemid . self::paging(null, $limitstart);
    }

    /**
     * The address of the page of the categories on a placement: a category below it, or with
     * none the category the placement starts at (the way up of an empty category, Page\CategoriesPage).
     *
     * @param int|string|null $itemid the placement
     * @param int|string|null $catid the category, none for the category of the placement
     * @return string
     */
    public function createCategoriesRoute($itemid, $catid = null)
    {
        return 'index.php?option=com_eventgallery&view=categories' . ($catid === null ? '' : '&catid=' . (int) $catid) . '&Itemid=' . $itemid;
    }

    /**
     * The address of the list a placement shows (the back button of an event): the
     * placement alone, and below a category tree the category.
     *
     * @param int|string|null $itemid the placement
     * @param int|string|null $catid the category of a category tree, none for the list of the placement
     * @param int $limitstart the first entry of the page, none for the first page
     * @return string
     */
    public function createPlacementRoute($itemid, $catid = null, int $limitstart = 0)
    {
        $url = 'index.php?option=com_eventgallery&Itemid=' . $itemid;

        if ($catid !== null && $catid != 'root') {
            $url .= '&view=categories&catid=' . $catid;
        }

        return $url . self::paging(null, $limitstart);
    }

    /**
     * The address of the password page of an event.
     *
     * @param string $foldername
     * @param int|string|null $itemid
     * @param string $password prefills the form, none when ''; only a password which was in the
     *                         address anyway, and which the lock (FolderProtection) says is one
     * @return string
     */
    public function createPasswordRoute($foldername, $itemid = null, string $password = '')
    {
        $url = 'index.php?option=com_eventgallery&view=password&folder=' . rawurlencode((string) $foldername);

        $url .= self::itemid($itemid);

        if ($password !== '') {
            $url .= '&password=' . urlencode($password);
        }

        return $url;
    }

    /**
     * The address of the event access page, or of one of its tasks.
     *
     * @param string|null $task
     * @return string
     */
    public function createEventAccessRoute(?string $task = null)
    {
        return 'index.php?option=com_eventgallery&view=eventaccess' . ($task !== null ? '&task=' . $task : '');
    }

    /**
     * The address of the cart, of one of its tasks or of a layout (the scripts of the cart
     * ask them as `json` and `raw`).
     *
     * @param string|null $task
     * @param string|null $layout
     * @param string|null $format
     * @return string
     */
    public function createCartRoute(?string $task = null, ?string $layout = null, ?string $format = null)
    {
        return 'index.php?option=com_eventgallery&view=cart'
            . ($task !== null ? '&task=' . $task : '')
            . ($layout !== null ? '&layout=' . $layout : '')
            . ($format !== null ? '&format=' . $format : '');
    }

    /**
     * The address of the checkout, or of one of its tasks.
     *
     * @param string|null $task
     * @return string
     */
    public function createCheckoutRoute(?string $task = null)
    {
        return 'index.php?option=com_eventgallery&view=checkout' . ($task !== null ? '&task=' . $task : '');
    }

    /**
     * The address of the dialog which puts one image into the cart (the layout
     * `imagesetselection` of the single image page, raw).
     *
     * @return string
     */
    public function createImageSetSelectionRoute()
    {
        return 'index.php?option=com_eventgallery&view=singleimage&layout=imagesetselection&format=raw';
    }

    /**
     * The address of a task of the site without a view (`hit.count`, `session.token`).
     *
     * @param string $task
     * @param string $format
     * @return string
     */
    public function createTaskRoute(string $task, string $format)
    {
        return 'index.php?option=com_eventgallery&task=' . $task . '&format=' . $format;
    }

    /**
     * The address through which the site hands out a file (File\File): the download, the
     * image for sharing, or a task (`video`). The name of the file is encoded with
     * urlencode(), as it always was.
     *
     * @param string $foldername
     * @param string $filename
     * @param bool $forSharing
     * @param string|null $task
     * @return string
     */
    public function createDownloadRoute($foldername, $filename, bool $forSharing = false, ?string $task = null)
    {
        return 'index.php?option=com_eventgallery&view=download'
            . ($task !== null ? '&task=' . $task : '')
            . ($forSharing ? '&is_for_sharing=true' : '')
            . '&folder=' . rawurlencode((string) $foldername) . '&file=' . urlencode((string) $filename);
    }

    /**
     * The address of the thumbnail of a line item in a mail about an order; the token of the
     * order lets it through without a session.
     *
     * @param int|string $orderId
     * @param int|string $lineItemId
     * @param string $token
     * @return string
     */
    public function createMailThumbRoute($orderId, $lineItemId, $token)
    {
        return 'index.php?option=com_eventgallery&view=download&task=mailthumb&orderid=' . $orderId . '&lineitemid=' . $lineItemId . '&token=' . $token;
    }

    /**
     * The address of a purchased file of an order (`task=order` with its line item) or, without a
     * line item, of the ZIP of the order (`task=zip`); the token of the order lets it through.
     *
     * @param int|string      $orderId
     * @param string          $token
     * @param int|string|null $lineItemId
     * @return string
     */
    public function createOrderDownloadRoute($orderId, $token, $lineItemId = null)
    {
        return 'index.php?option=com_eventgallery&view=download&task=' . ($lineItemId === null ? 'zip' : 'order')
            . '&orderid=' . rawurlencode((string) $orderId)
            . ($lineItemId === null ? '' : '&lineitemid=' . rawurlencode((string) $lineItemId))
            . '&token=' . rawurlencode((string) $token);
    }

    /**
     * The address of the tracking page with the number of an order filled in.
     *
     * @param string|null $documentNumber
     * @return string
     */
    public function createTrackOrderRoute($documentNumber = null)
    {
        return 'index.php?option=com_eventgallery&view=trackorder'
            . ($documentNumber !== null ? '&orderid=' . rawurlencode((string) $documentNumber) : '');
    }

    /**
     * The address of the list of the orders of a member (*My orders*).
     *
     * @return string
     */
    public function createOrdersRoute()
    {
        return 'index.php?option=com_eventgallery&view=orders';
    }

    /**
     * The address of the page of a form about an image - the report or the image by mail.
     *
     * @param string $layout `report` or `sharemail`
     * @param string $foldername
     * @param string $filename
     * @return string
     */
    public function createImageFormRoute(string $layout, $foldername, $filename)
    {
        return 'index.php?option=com_eventgallery&view=singleimage&layout=' . $layout
            . '&folder=' . rawurlencode((string) $foldername) . '&file=' . rawurlencode((string) $filename);
    }

    /**
     * The address of a page of the administration, below the root of the site: what a mail to the
     * administrators links.
     *
     * @param string $view
     * @return string
     */
    public function createAdministrationRoute(string $view)
    {
        return 'administrator/index.php?option=com_eventgallery&view=' . $view;
    }

    /**
     * The address of a page of the administration, from a page of the administration: what a
     * backend form links, for example the list of the S3 accounts.
     *
     * @param string $view
     * @return string
     */
    public function createBackendRoute(string $view)
    {
        return 'index.php?option=com_eventgallery&view=' . $view;
    }

    /**
     * The placement an address names, as `Itemid`: none for no placement (null, 0). A page whose
     * placement has no id passes '' and writes `&Itemid=` without a value, as the pages always did.
     */
    private static function itemid($itemid): string
    {
        if ($itemid === '') {
            return '&Itemid=';
        }

        return !empty($itemid) ? '&Itemid=' . $itemid : '';
    }

    /**
     * The parameters of a page of a paging: the size of a page where one is given, the first
     * entry behind the first page.
     */
    private static function paging(?int $limit, int $limitstart): string
    {
        return ($limit === null ? '' : '&limit=' . $limit) . ($limitstart > 0 ? '&limitstart=' . $limitstart : '');
    }

    /**
     * The placement which shows an event (Port\PlacementsInterface::ofEvent()): on Joomla the
     * menu item, as ever - the name of the method is from then. createEventRoute() reads its
     * `id` and its `query['view']`.
     *
     * @param string|null $targetLanguageCode the language of the placement, the language of the request without one
     * @param array|null $tags the tags of the event
     * @param int|string|null $catid the category of the event
     * @param string $foldername
     * @param mixed $itemid not used
     * @return object|null the placement, null when no placement shows the event
     */
    public function getMenuItemidForEvent($targetLanguageCode, $tags, $catid, $foldername, $itemid)
    {
        return Container::placements()->ofEvent(
            (string) $foldername,
            is_array($tags) ? $tags : null,
            $catid,
            $targetLanguageCode != null ? (string) $targetLanguageCode : null
        );
    }

    /**
     * The address of a category for a link the platform asks for by the id of the category
     * (on Joomla the router of the content type, which the tags component calls): empty when
     * there is no such category. In place of the id the platform may hand over the category
     * itself, an object with the property `id`.
     *
     * @param int|string|object $catid
     * @param mixed $language not used
     * @return string
     */
    public function getCategoryRoute($catid, /** @noinspection PhpUnusedParameterInspection */$language = 0) {
        if (is_object($catid))
        {
            $id = $catid->id ?? 0;
        }
        else
        {
            $id = (int) $catid;

            if ($id < 1 || !Container::taxonomy()->hasCategory($id))
            {
                return '';
            }
        }

        if ($id < 1)
        {
            return '';
        }

        return $this->createCategoryRoute($id);
    }
}
