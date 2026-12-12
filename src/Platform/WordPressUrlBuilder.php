<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Platform;

use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Port\UrlBuilderInterface;
use Svenbluege\Eventgallery\WordPress\Addresses\Address;
use Svenbluege\Eventgallery\WordPress\Addresses\PageRequest;
use Svenbluege\Eventgallery\WordPress\Addresses\PlacementRegistry;
use Svenbluege\Eventgallery\WordPress\Admin\AdminRequest;
use Svenbluege\Eventgallery\WordPress\Admin\Screens;
use Svenbluege\Eventgallery\WordPress\Frontend\CategoriesList;
use Svenbluege\Eventgallery\WordPress\Frontend\DownloadAddress;
use Svenbluege\Eventgallery\WordPress\Frontend\PaymentReturnAddress;
use Svenbluege\Eventgallery\WordPress\Frontend\SharedPicture;
use Svenbluege\Eventgallery\WordPress\Plugin;
use Svenbluege\Eventgallery\WordPress\Rest\AdminRoutes;
use Svenbluege\Eventgallery\WordPress\Rest\FileEditorRoute;
use Svenbluege\Eventgallery\WordPress\Rest\OrderEditorRoute;
use Svenbluege\Eventgallery\WordPress\Rest\SalesStatisticsRoute;
use Svenbluege\Eventgallery\WordPress\Rest\ShareRoute;
use Svenbluege\Eventgallery\WordPress\Setup\Taxonomies;

defined('ABSPATH') || exit;

/**
 * The addresses on WordPress.
 *
 * The root and the base are those of WordPress. An internal address of the application
 * (index.php?option=com_eventgallery&view=...) becomes the address of a placement page or of
 * what is shown below it (Addresses\Address has the shape):
 *
 *   index.php?option=com_eventgallery&view=events&Itemid=7             /galleries/
 *   ...&view=events&Itemid=7&limitstart=24                             /galleries/page/3/
 *   ...&view=event&folder=wedding&Itemid=7                             /galleries/event/wedding/
 *   ...&view=event&folder=wedding&Itemid=7&limit=50&limitstart=100     /galleries/event/wedding/page/3/?eventgallery_limit=50
 *   ...&view=singleimage&folder=wedding&file=IMG_1.jpg&Itemid=7        /galleries/event/wedding/image/IMG_1-jpg/
 *   ...&view=password&folder=wedding                                   /galleries/event/wedding/?eventgallery_form=password
 *   ...&view=password&folder=wedding&password=abc                      ...?eventgallery_form=password&eventgallery_password=abc
 *   index.php?Itemid=7                                                 /galleries/
 *   ...&view=categories&catid=12&Itemid=8                              /albums/category/landscapes/islands/
 *   ...&view=categories&catid=12&Itemid=8&limitstart=24                /albums/category/landscapes/islands/page/3/
 *   ...&view=event&folder=wedding&catid=12&Itemid=8                    /albums/category/landscapes/islands/event/wedding/
 *   ...&view=singleimage&folder=wedding&file=IMG_1.jpg&catid=12&Itemid=8  .../category/landscapes/islands/event/wedding/image/IMG_1-jpg/
 *   ...&view=eventaccess&Itemid=9                                      /your-gallery/
 *   ...&view=eventaccess&Itemid=9&layout=choose                        /your-gallery/?eventgallery_form=choose
 *   ...&view=eventaccess&task=eventaccess.submit                       /your-gallery/
 *   ...&view=singleimage&layout=minipage&folder=wedding&file=IMG_1.jpg /galleries/event/wedding/image/IMG_1-jpg/?eventgallery_form=share
 *   ...&view=singleimage&layout=share&...&Itemid=7&format=raw          /wp-json/eventgallery/v1/share?event=wedding&file=IMG_1.jpg&page=7
 *   ...&view=download&is_for_sharing=true&folder=wedding&file=IMG_1.jpg  the thumbnail a guest gets, 1200 pixels wide or wider
 *   ...&view=download&folder=wedding&file=IMG_1.jpg                    /?eventgallery_download=1&folder=wedding&file=IMG_1.jpg
 *   ...&view=download&task=order&orderid=o&lineitemid=7&token=t        /?eventgallery_download=1&task=order&orderid=o&lineitemid=7&token=t
 *
 * The downloads - an image, a purchased file, the ZIP of an order, the thumbnail of a line
 * item (`task=zip`, `mailthumb`) - are a query word on the home address
 * (Frontend\DownloadAddress), from every page, the dashboard as well; the video route
 * (`task=video`) is none of the plugin. So is the return of a payment provider
 * (Frontend\PaymentReturnAddress):
 *
 *   ...&view=checkout&task=processPayment&paymentmethodid=3&orderid=o  /?eventgallery_payment=1&paymentmethodid=3&orderid=o
 *   ...&view=checkout&task=processPayment                              '' (no method)
 *
 *   ...&view=singleimage&layout=sharemail&folder=wedding&file=IMG_1.jpg /galleries/event/wedding/image/IMG_1-jpg/?eventgallery_form=sharemail
 *   ...&view=singleimage&layout=report&folder=wedding&file=IMG_1.jpg    ...?eventgallery_form=report
 *   ...&view=singleimage&task=sendImageMail&layout=sharemail           the address of the request: the form posts to the page it stands on
 *
 * The three addresses of the sharing: the page a shared link opens is the address of the image
 * with a variable (Address::FORM_SHARE), the share dialog a route of the REST API
 * (Rest\ShareRoute), and the picture a network loads the thumbnail of the image at the address
 * every guest gets it at (Frontend\SharedPicture) - '' for an image which has none.
 *
 * The event access page is a page of the site which holds its shortcode or block: its form is
 * sent to the page itself, and its chooser is the page with a variable. An address which
 * names no such page (`Itemid`) gets the one of the request, else the oldest of the site. No
 * event has an address below it: an address of an event which names an event access page as
 * its placement is answered as one which names none.
 *
 * `Itemid` is the id of the placement page, as it is the id of the menu item on Joomla. An
 * address without one - or with one which is no placement - stays on the placement of the
 * request where that one shows the event (a list shows every event, the page of one event
 * its own): a visitor who is sent to the password form of an event and back does not change
 * the page he reads, as the router of Joomla keeps the menu item of a request. Everywhere
 * else it gets the placement which shows its event (Port\PlacementsInterface::ofEvent()).
 * The password form of an event is its address with a variable (Address::VAR_FORM); the
 * password a link carries only fills that form. The application counts entries
 * (`limitstart`), an address of WordPress counts pages: the first entry is divided by the
 * size of a page - the `limit` of the address, else the option of the placement.
 *
 * The cart page is a page of the site which holds `[eventgallery-cart]`, as the event access page
 * is one; the address of the cart and of its forms:
 *
 *   ...&view=cart                                                      /cart/
 *   ...&view=cart&task=updateCart                                      /cart/
 *   ...&view=cart&task=applyPromotionCode                              /cart/?eventgallery_form=code
 *   ...&view=cart&task=removePromotionCode                             /cart/?eventgallery_form=removecode
 *
 * The checkout page is the page which holds `[eventgallery-checkout]`; its steps and its forms:
 *
 *   ...&view=checkout                                                  /checkout/ (the review)
 *   ...&view=checkout&task=change (or &layout=change)                  /checkout/?eventgallery_step=change
 *   ...&view=checkout&task=confirm                                     /checkout/?eventgallery_step=confirm
 *   ...&view=checkout&task=saveChanges                                 /checkout/?eventgallery_form=save
 *   ...&view=checkout&task=createOrder                                 /checkout/?eventgallery_form=order
 *
 * A number is the id of a page of the site: the options of the checkout name the pages of the
 * terms, the privacy policy and the legal notice by their ids, where Joomla names an article.
 * It is the address of that page while it is published, '' otherwise.
 *
 * The orders page is the page of the site which holds `[eventgallery-orders]`: the tracking page, the
 * list of the orders of a member and one of them are that one page, told apart by variables:
 *
 *   ...&view=orders                                                    /orders/
 *   ...&view=order&id=<id>                                             /orders/?eventgallery_order=<id>
 *   ...&view=trackorder                                                /orders/
 *   ...&view=trackorder&orderid=2026-17                                /orders/?orderid=2026-17
 *   ...&view=trackorder&task=order                                     /orders/?eventgallery_form=track
 *
 * A category (`view=categories&catid=`) is the page of the categories the address names where
 * that page shows the category, else the one which shows it (Port\PlacementsInterface::
 * ofCategory()), with the path of the category below it; the category the page starts at is the
 * page itself. An event or an image with a category (`catid`) below the page of the categories
 * which shows the category stands below that category: the category is the way the visitor
 * came, and the canonical address of the event is the one without it (Frontend\EventDisplay). A
 * category is dropped from the address of an event below a list, which shows every event.
 *
 * An address the plugin has no page for gives '', which is what the port says for an address
 * the platform cannot build: the cart or the checkout while no page of the site holds its
 * shortcode, a category while no page of the categories shows it, the video route, a task - and
 * an event while no page of the site is a placement. An address which is no internal
 * one comes back as it is, as on Joomla.
 *
 * Every address is a full URL, also where the caller did not ask for one ($absolute):
 * WordPress writes full URLs everywhere, and a filter of the site may rely on it.
 */
final class WordPressUrlBuilder implements UrlBuilderInterface
{
    /** The view of the overview of the component on Joomla: the admin page without a view here. */
    private const OVERVIEW = 'eventgallery';

    public function url(string $url, bool $xhtml = true, bool $absolute = false): string
    {
        return self::ofAny($url, $xhtml);
    }

    public function siteUrl(string $url, bool $xhtml = true): string
    {
        return self::ofAny($url, $xhtml);
    }

    /** An internal address, a page named by its id (ofAPage()), or an address as it is. */
    private static function ofAny(string $url, bool $xhtml): string
    {
        $home = self::ofTheHome($url, $xhtml);
        if ($home !== null) {
            return $home;
        }
        // the inline editors of the image list and of the order list, and the dialog of the sold
        // images of the sales statistics, answer on a route of the REST API with the addresses of
        // the admin page (Rest\FileEditorRoute, Rest\OrderEditorRoute, Rest\SalesStatisticsRoute)
        if (self::isInternal($url) && (AdminRequest::onTheAdminPage() || FileEditorRoute::isAsked() || OrderEditorRoute::isAsked() || SalesStatisticsRoute::isAsked())) {
            return self::ofTheDashboard($url, $xhtml);
        }
        if (self::isInternal($url)) {
            return self::ofInternal($url, $xhtml);
        }

        return $url !== '' && ctype_digit($url) ? self::ofAPage((int) $url, $xhtml) : $url;
    }

    /**
     * The values of query words encoded once, as add_query_arg() takes them as they are; a list
     * (`filter[search]`) value by value.
     *
     * @param array<string, mixed> $query
     *
     * @return array<string, mixed>
     */
    private static function encoded(array $query): array
    {
        return array_map(static fn ($value) => \is_array($value) ? self::encoded($value) : rawurlencode((string) $value), $query);
    }

    /**
     * An address which is no page - the thumbnail of a line item for a mail - is the address
     * every other one is: a full URL, which the builder writes for the query word of the
     * downloads (Frontend\DownloadAddress), plain.
     */
    public function plainUrl(string $url): string
    {
        $home = self::ofTheHome($url, false);
        if ($home !== null) {
            return $home;
        }
        if (self::isInternal($url) && (AdminRequest::onTheAdminPage() || FileEditorRoute::isAsked() || OrderEditorRoute::isAsked())) {
            return self::ofTheDashboard($url, false);
        }

        return self::isInternal($url) ? self::ofInternal($url, false) : $url;
    }

    /**
     * An internal address on the admin page of Event Gallery: that page with the query words of
     * the address but `option` - the screens of the backend keep the addresses of the component
     * (architecture/wordpress-backend.md, "Addresses"). Any other page of the dashboard - one
     * which renders a shortcode in a page builder - keeps the addresses of the site:
     *
     *   index.php?option=com_eventgallery&view=watermarks              admin.php?page=eventgallery&view=watermarks
     *   index.php?option=com_eventgallery&task=watermark.edit&id=5     admin.php?page=eventgallery&task=watermark.edit&id=5
     *   index.php?option=com_eventgallery&layout=edit&id=5             admin.php?page=eventgallery&view=<the view of the request>&layout=edit&id=5
     *   index.php?option=com_eventgallery&view=eventgallery            admin.php?page=eventgallery
     *
     * The overview of the component, Joomla's default view `eventgallery`, is the admin page
     * without a view. An address which names neither a view nor a task - the action of an edit form - keeps
     * the view of the request, as Joomla posts such a form to the view it shows. Parameters for
     * the page of the request (`&...`) are the page of the request with those words. The words
     * are written as the address has them, encoded once.
     *
     * Three addresses of Joomla's own screens which the overview and the page GDPR link have a place in
     * WordPress (N4):
     *
     *   index.php?option=com_categories&view=categories&extension=com_eventgallery   edit-tags.php?taxonomy=eventgallery_category
     *   index.php?option=com_config&view=component&component=com_eventgallery       admin.php?page=eventgallery&view=options
     *   index.php?option=com_users&view=users                                         users.php
     *
     * The task of a tool which a script asks (`format=json&task=sync.init`, ...) is the route of
     * the REST API which answers it (Rest\AdminRoutes::TASKS), not this page; so are the two
     * addresses of the inline editor of the image list (Rest\FileEditorRoute::ofTheEditor()) and
     * those of the quick status change of the order list, whose action names view=order
     * (Rest\OrderEditorRoute::ofTheEditor()):
     *
     *   ...&task=file.edit&id=5&tmpl=component&format=raw&reorder=1   ?rest_route=/eventgallery/v1/admin/files/5/editor&reorder=1
     *   ...&format=raw&layout=edit&id=5                                ?rest_route=/eventgallery/v1/admin/files/5/editor
     *   ...&task=order.edit&id=ego5&tmpl=component&format=raw          ?rest_route=/eventgallery/v1/admin/orders/ego5/editor
     *   ...&view=order&format=raw&layout=edit&id=ego5                  ?rest_route=/eventgallery/v1/admin/orders/ego5/editor
     */
    private static function ofTheDashboard(string $internal, bool $xhtml): string
    {
        $query = [];
        $part = str_starts_with($internal, '&') ? substr($internal, 1) : (string) wp_parse_url($internal, PHP_URL_QUERY);
        wp_parse_str(str_replace('&amp;', '&', $part), $query);

        $option = (string) ($query['option'] ?? '');
        if ($option === 'com_categories' && ($query['extension'] ?? '') === 'com_eventgallery') {
            $url = admin_url(Screens::termScreen(Taxonomies::CATEGORY));

            return $xhtml ? htmlspecialchars($url, ENT_COMPAT, 'UTF-8') : $url;
        }
        if ($option === 'com_users' && ($query['view'] ?? '') === 'users') {
            $url = admin_url('users.php');

            return $xhtml ? htmlspecialchars($url, ENT_COMPAT, 'UTF-8') : $url;
        }
        if ($option === 'com_config' && ($query['component'] ?? '') === 'com_eventgallery') {
            $query = ['view' => 'options'];
        }
        unset($query['option'], $query['page']);

        $route = AdminRoutes::ofTheTask($query) ?? FileEditorRoute::ofTheEditor($query) ?? OrderEditorRoute::ofTheEditor($query);
        if ($route !== null) {
            return $xhtml ? htmlspecialchars($route, ENT_COMPAT, 'UTF-8') : $route;
        }

        if (($query['view'] ?? null) === self::OVERVIEW) {
            unset($query['view']);
        } elseif (!isset($query['view']) && !isset($query['task'])) {
            // the screen the request shows: its view, else the controller of its task
            $view = AdminRequest::current()->screen();
            if ($view !== '') {
                $query = ['view' => $view] + $query;
            }
        }

        $url = add_query_arg(self::encoded(['page' => Plugin::MENU_SLUG] + $query), admin_url('admin.php'));

        return $xhtml ? htmlspecialchars($url, ENT_COMPAT, 'UTF-8') : $url;
    }

    /**
     * The address of the site, as a visitor sees it (home_url()): https://example.org/, or
     * https://example.org/blog/ for a site in a folder - which is not always the folder the
     * files of WordPress are in (site_url()).
     */
    public function root(bool $pathOnly = false): string
    {
        return self::address(home_url('/'), $pathOnly);
    }

    /**
     * The home page: home_url(), which a plugin for several languages answers with the home
     * page of the language of the request.
     */
    public function home(): string
    {
        return home_url('/');
    }

    /**
     * On a page of the dashboard its address (admin_url()), else the root of the site.
     */
    public function base(bool $pathOnly = false): string
    {
        return is_admin() ? self::address(admin_url(), $pathOnly) : $this->root($pathOnly);
    }

    /**
     * The return address of a payment (Frontend\PaymentReturnAddress) and the downloads
     * (Frontend\DownloadAddress), query words on the home address: the site's, also on a page of
     * the dashboard, where a mail with a link to pay or to download is sent from (an order set to
     * paid or shipped). The downloads stand below no placement.
     *
     * @return string|null null for an address which is neither
     */
    private static function ofTheHome(string $url, bool $xhtml): ?string
    {
        $home = self::isInternal($url) ? PaymentReturnAddress::ofInternal($url) ?? DownloadAddress::ofInternal($url) : null;

        return $home !== null && $xhtml ? htmlspecialchars($home, ENT_COMPAT, 'UTF-8') : $home;
    }

    /**
     * @return string the URL of an internal address, '' for one the plugin has no page for
     */
    private static function ofInternal(string $internal, bool $xhtml): string
    {
        // the three views of the orders - the tracking page, *My orders*, one order - are one page
        $orders = Address::ofInternalOrders($internal);
        if ($orders !== null) {
            return self::ofTheOrdersPage($orders, $xhtml);
        }

        $asked = Address::ofInternal($internal);
        if ($asked === null) {
            return '';
        }
        if ($asked['layout'] === Address::LAYOUT_PICTURE) {
            // the picture of a shared link is no page: it stands below no placement
            $url = SharedPicture::address($asked['folder'], $asked['file']);

            return $xhtml ? htmlspecialchars($url, ENT_COMPAT, 'UTF-8') : $url;
        }
        $isAForm = \in_array($asked['layout'], [Address::FORM_SHAREMAIL, Address::FORM_REPORT], true);
        if ($isAForm && $asked['folder'] === '' && $asked['file'] === '' && PageRequest::current()?->isImageForm()) {
            // the form posts to the page it stands on: the action of the template names no image
            $request = PageRequest::current();
            $asked['page'] = $request->page;
            $asked['folder'] = $request->event;
            $asked['file'] = $request->file;
        } elseif (str_starts_with($internal, '&')) {
            // parameters for the page of the request
            $request = PageRequest::current();
            if ($request === null) {
                return '';
            }
            $asked['page'] = $request->page;
            $asked['view'] = $asked['view'] !== '' ? $asked['view'] : $request->view();
            $asked['folder'] = $asked['folder'] !== '' ? $asked['folder'] : $request->event;
            $asked['file'] = $asked['file'] !== '' ? $asked['file'] : $request->file;
            $asked['limit'] ??= $request->limit;
            $asked['category'] = $asked['category'] > 0 ? $asked['category'] : $request->categoryId();
        }

        $pageId = $asked['page'];
        $placement = $pageId > 0 ? PlacementRegistry::of($pageId) : null;
        if ($asked['view'] === 'eventaccess') {
            return self::ofTheAccessPage($placement !== null && $placement['view'] === 'eventaccess' ? $pageId : 0, $asked['layout'], $xhtml);
        }
        if ($asked['view'] === 'cart') {
            return self::ofTheCartPage($placement !== null && $placement['view'] === 'cart' ? $pageId : 0, $asked['layout'], $xhtml);
        }
        if ($asked['view'] === 'checkout') {
            return self::ofTheCheckoutPage($placement !== null && $placement['view'] === 'checkout' ? $pageId : 0, $asked['layout'], $xhtml);
        }
        if ($asked['view'] === 'categories') {
            return self::ofACategory($placement !== null && $placement['view'] === 'categories' ? $pageId : 0, $asked['category'], $asked['start'], $xhtml);
        }
        if ($placement !== null && !PlacementRegistry::hasAddressesBelow($placement) && ($asked['view'] !== '' || $asked['folder'] !== '')) {
            // an event access page shows no event: the address is one without a placement
            $placement = null;
        }
        if ($placement !== null && $asked['folder'] !== '' && !PlacementRegistry::shows($placement, $asked['folder'])) {
            // the page of one event shows no other event: neither has an address below it
            $placement = null;
        }
        if ($placement === null) {
            // no placement named, or a page which is none (any more): the page of the request
            // where it shows the event, else the one which shows the event
            $pageId = self::ofTheRequest($asked['folder']);
            if ($pageId === 0) {
                $found = Container::placements()->ofEvent($asked['folder']);
                $pageId = $found !== null ? (int) $found->id : 0;
            }
            $placement = PlacementRegistry::of($pageId);
            if ($placement === null) {
                return '';
            }
        }

        $view = $asked['view'] !== '' ? $asked['view'] : ($asked['folder'] !== '' ? 'event' : $placement['view']);
        if ($view === 'eventaccess') {
            // the page alone was named (index.php?Itemid=9)
            return self::ofTheAccessPage($pageId, '', $xhtml);
        }
        $more = [];
        if ($view === 'password') {
            // the password form of an event: the address of the event, with the form named
            if ($asked['folder'] === '') {
                return '';
            }
            $view = 'event';
            $asked['start'] = 0;
            $asked['limit'] = null;
            $more = [Address::VAR_FORM => Address::FORM_PASSWORD, Address::VAR_PASSWORD => $asked['password']];
        }
        $event = $view === 'events' ? '' : $asked['folder'];
        $file = $view === 'singleimage' ? $asked['file'] : '';
        if ($view === 'singleimage' && ($event === '' || $file === '')) {
            return '';
        }
        if ($view === 'event' && $event === '' && $placement['view'] !== 'event') {
            // the page of an event, and no event: only a placement of one event has an answer
            return '';
        }
        if ($file === '' && $placement['view'] === 'event' && $placement['folder'] === $event) {
            // the event of the placement is the placement, as below a menu item of an event
            $event = '';
        }

        $number = 1;
        if ($asked['start'] > 0 && $file === '') {
            $number = Address::pageOf($asked['start'], $asked['limit'] ?? self::sizeOf($placement, $view));
        }

        // an event opened in a category below the page of the categories which shows it
        $category = $event !== '' && $asked['category'] > 0 ? self::pathBelow($placement, $asked['category']) : '';

        // an address of the sharing is one of an image (Address::ofInternal())
        if ($asked['layout'] === Address::LAYOUT_SHARE) {
            $url = ShareRoute::address($pageId, $event, $file);

            return $xhtml ? htmlspecialchars($url, ENT_COMPAT, 'UTF-8') : $url;
        }
        if ($asked['layout'] === Address::LAYOUT_MINIPAGE) {
            $more = [Address::VAR_FORM => Address::FORM_SHARE];
        }
        if ($isAForm && $view === 'singleimage') {
            $more = [Address::VAR_FORM => $asked['layout']];
        }

        $url = Address::url($pageId, $event, $file, $number, $asked['limit'], $more, $category);

        return $xhtml ? htmlspecialchars($url, ENT_COMPAT, 'UTF-8') : $url;
    }

    /**
     * The address of a category: below the page of the categories the address names where it
     * shows the category - no category is the one it starts at -, else below the page of the
     * request where that one shows it, else below the page the placements name for it; the
     * category the page starts at is the page itself.
     *
     * @param int $pageId   the page the address names when it is a page of the categories; 0 for none
     * @param int $category the category; 0 for the root
     * @param int $start    the first event of the page of the list, from 0
     *
     * @return string '' where no page of the categories shows the category
     */
    private static function ofACategory(int $pageId, int $category, int $start, bool $xhtml): string
    {
        $placement = $pageId > 0 ? PlacementRegistry::of($pageId) : null;
        // no category with a page named is the category the page starts at, as the request of a
        // menu item of Joomla carries the category of the menu item
        if ($placement === null || ($category > 0 && !WordPressPlacements::showsCategory($placement, $category))) {
            $request = PageRequest::current();
            $pageId = 0;
            if ($request !== null && WordPressPlacements::showsCategory($request->placement, $category)) {
                $pageId = $request->page;
            } else {
                $found = Container::placements()->ofCategory($category);
                $pageId = $found !== null ? (int) $found->id : 0;
            }
            $placement = $pageId > 0 ? PlacementRegistry::of($pageId) : null;
            if ($placement === null) {
                return '';
            }
        }

        $number = $start > 0 ? Address::pageOf($start, self::sizeOf($placement, 'categories')) : 1;
        $url = Address::url($pageId, '', '', $number, null, [], self::pathBelow($placement, $category));

        return $xhtml ? htmlspecialchars($url, ENT_COMPAT, 'UTF-8') : $url;
    }

    /**
     * The path of a category below a placement: '' for every placement but the page of the
     * categories, for a category it does not show, and for the category it starts at.
     *
     * @param array<string, mixed> $placement an entry of the registry
     */
    private static function pathBelow(array $placement, int $category): string
    {
        if ($category <= 0 || !WordPressPlacements::showsCategory($placement, $category) || CategoriesList::rootOf($placement) === $category) {
            return '';
        }

        return (new WordPressTaxonomy())->path($category);
    }

    /**
     * The address of an event access page, or of its chooser.
     *
     * @param int    $pageId the page the address names when it is an event access page; 0 for
     *                       the one of the request, else the oldest of the site
     * @param string $layout Address::FORM_CHOOSE for the chooser, '' for the form
     *
     * @return string '' on a site without an event access page
     */
    private static function ofTheAccessPage(int $pageId, string $layout, bool $xhtml): string
    {
        if ($pageId === 0) {
            $request = PageRequest::current();
            $pageId = $request !== null && $request->placement['view'] === 'eventaccess' ? $request->page : PlacementRegistry::firstOf('eventaccess');
        }
        if ($pageId === 0) {
            return '';
        }

        $url = Address::url($pageId, '', '', 1, null, $layout === Address::FORM_CHOOSE ? [Address::VAR_FORM => Address::FORM_CHOOSE] : []);

        return $xhtml ? htmlspecialchars($url, ENT_COMPAT, 'UTF-8') : $url;
    }

    /**
     * The address of the cart page: the page `[eventgallery-cart]` stands on, which the address
     * names, else the one of the request, else the oldest of the site; with the form of the
     * promotion code field it posts to (Address::FORM_CODE, FORM_CODE_REMOVE).
     *
     * @param int    $pageId the page the address names when it is a cart page; 0 for none
     * @param string $form   Address::FORM_CODE or Address::FORM_CODE_REMOVE, '' for the page
     *
     * @return string '' on a site without a cart page
     */
    private static function ofTheCartPage(int $pageId, string $form, bool $xhtml): string
    {
        if ($pageId === 0) {
            $request = PageRequest::current();
            $pageId = $request !== null && $request->placement['view'] === 'cart' ? $request->page : PlacementRegistry::firstOf('cart');
        }
        if ($pageId === 0) {
            return '';
        }

        $url = Address::url($pageId, '', '', 1, null, $form !== '' ? [Address::VAR_FORM => $form] : []);

        return $xhtml ? htmlspecialchars($url, ENT_COMPAT, 'UTF-8') : $url;
    }

    /**
     * The address of the checkout page - the page `[eventgallery-checkout]` stands on, which the
     * address names, else the one of the request, else the oldest of the site - with its step
     * (Address::VAR_STEP) or the form it posts to (Address::VAR_FORM); the review is the page
     * itself.
     *
     * @param int    $pageId the page the address names when it is a checkout page; 0 for none
     * @param string $step   Address::STEP_CHANGE, STEP_CONFIRM, FORM_SAVE, FORM_ORDER, or '' for the review
     *
     * @return string '' on a site without a checkout page
     */
    private static function ofTheCheckoutPage(int $pageId, string $step, bool $xhtml): string
    {
        if ($pageId === 0) {
            $request = PageRequest::current();
            $pageId = $request !== null && $request->placement['view'] === 'checkout' ? $request->page : PlacementRegistry::firstOf('checkout');
        }
        if ($pageId === 0) {
            return '';
        }

        $more = match ($step) {
            Address::FORM_SAVE, Address::FORM_ORDER => [Address::VAR_FORM => $step],
            Address::STEP_CHANGE, Address::STEP_CONFIRM => [Address::VAR_STEP => $step],
            default => [],
        };
        $url = Address::url($pageId, '', '', 1, null, $more);

        return $xhtml ? htmlspecialchars($url, ENT_COMPAT, 'UTF-8') : $url;
    }

    /**
     * The address of the orders page: the page `[eventgallery-orders]` stands on, which the address
     * names, else the one of the request, else the oldest of the site. The number of an order (the
     * link of an order mail) is the variable `orderid`, the order of a member from the list of *My
     * orders* the variable of Address::VAR_ORDER, and the tracking form posts to the page with
     * Address::FORM_TRACK.
     *
     * @param array{view: string, page: int, number: string, order: string, form: bool} $asked Address::ofInternalOrders()
     *
     * @return string '' on a site without an orders page
     */
    private static function ofTheOrdersPage(array $asked, bool $xhtml): string
    {
        $pageId = $asked['page'];
        $placement = $pageId > 0 ? PlacementRegistry::of($pageId) : null;
        if ($placement === null || $placement['view'] !== 'orders') {
            $request = PageRequest::current();
            $pageId = $request !== null && $request->placement['view'] === 'orders' ? $request->page : PlacementRegistry::firstOf('orders');
        }
        if ($pageId === 0) {
            return '';
        }

        $url = Address::url($pageId, '', '', 1, null, $asked['form'] ? [Address::VAR_FORM => Address::FORM_TRACK] : []);
        $more = [];
        if ($asked['number'] !== '') {
            // add_query_arg() takes a value as it is
            $more[Address::VAR_ORDER_NUMBER] = rawurlencode($asked['number']);
        }
        if ($asked['order'] !== '') {
            $more[Address::VAR_ORDER] = rawurlencode($asked['order']);
        }
        if ($more !== []) {
            $url = add_query_arg($more, $url);
        }

        return $xhtml ? htmlspecialchars($url, ENT_COMPAT, 'UTF-8') : $url;
    }

    /**
     * The address of a page of the site named by its id, as the options of the checkout name
     * the pages of the terms, the privacy policy and the legal notice (`tac_article_link`,
     * `pp_article_link`, `impress_article_link`; on Joomla the link of an article): its
     * permalink while it is a published page, '' for anything else.
     */
    private static function ofAPage(int $pageId, bool $xhtml): string
    {
        $page = get_post($pageId);
        if (!$page instanceof \WP_Post || $page->post_type !== 'page' || $page->post_status !== 'publish') {
            return '';
        }
        $url = (string) get_permalink($page);

        return $xhtml ? htmlspecialchars($url, ENT_COMPAT, 'UTF-8') : $url;
    }

    /**
     * The placement page of the request, when an address which names no placement can stay
     * on it: the request leads to a list or to the page of the categories - which show every
     * event -, or to the page of the event the address names. 0 for every other request, and for
     * an address without an event.
     */
    private static function ofTheRequest(string $folder): int
    {
        $request = PageRequest::current();
        if ($request === null || $folder === '') {
            return 0;
        }
        $shows = (string) $request->placement['view'];

        return \in_array($shows, ['events', 'categories'], true) || ($shows === 'event' && (string) $request->placement['folder'] === $folder) ? $request->page : 0;
    }

    /**
     * The entries of a page of a placement: "Max events per page" of its list and of the page
     * of the categories, "Max images per page" of an event.
     *
     * @param array<string, mixed> $placement an entry of the registry
     */
    private static function sizeOf(array $placement, string $view): int
    {
        $options = PlacementRegistry::configuration($placement)->getEventsList();

        return max(0, \in_array($view, ['events', 'categories'], true) ? (int) $options->getMaxEventsPerPage() : (int) $options->getMaxImagesPerPage());
    }

    /**
     * An internal address is one Joomla's router takes for its own: it starts with index.php,
     * or with & (parameters for the current page). Everything else - a full URL, the path of a
     * file - is an address already.
     */
    private static function isInternal(string $url): bool
    {
        return str_starts_with($url, 'index.php') || str_starts_with($url, '&');
    }

    /**
     * An address with a slash at its end, or only its path without one: '' for a site in the
     * root of its host.
     */
    private static function address(string $url, bool $pathOnly): string
    {
        if (!$pathOnly) {
            return rtrim($url, '/') . '/';
        }

        return rtrim((string) wp_parse_url($url, PHP_URL_PATH), '/');
    }
}
