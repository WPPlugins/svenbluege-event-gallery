<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Port;

defined('ABSPATH') || exit;

/**
 * What the application needs from the platform to turn an internal address into
 * a URL a browser can use.
 *
 * The internal address is the one the code has always used,
 * index.php?option=com_eventgallery&view=...; the platform turns it into its own
 * URL scheme. On Joomla this is Route::_ and Uri; see Platform\Joomla\JoomlaUrlBuilder.
 * Common\RouteHelper builds the internal addresses of an event, a category and an image.
 */
interface UrlBuilderInterface
{
    /**
     * Turns an internal address into a URL.
     *
     * An internal address starts with index.php, or with & for parameters of the current
     * page. An address the platform cannot build - it has no page for it - gives ''. An
     * address which is no internal one (a full URL, the path of a file) comes back as it is,
     * whatever $xhtml and $absolute say. The same holds for siteUrl().
     *
     * @param string $url      the internal address, e.g. index.php?option=com_eventgallery&view=events
     * @param bool   $xhtml    escape & as &amp; for HTML attributes (the default); false for
     *                         a URL which goes into JavaScript or a redirect
     * @param bool   $absolute include scheme and host
     * @return string
     */
    public function url(string $url, bool $xhtml = true, bool $absolute = false): string;

    /**
     * Turns an internal address into the absolute URL of a page of the site, also when the code
     * runs in the backend: a mail about an order is sent from there as well, and its links lead
     * to the site, through the menu item of the site the router picks.
     *
     * @param string $url   the internal address, e.g. index.php?option=com_eventgallery&view=trackorder
     * @param bool   $xhtml escape & as &amp; for HTML attributes (the default); false for a
     *                      URL which goes into the data of a mail or a redirect
     * @return string
     */
    public function siteUrl(string $url, bool $xhtml = true): string;

    /**
     * Turns an internal address which is no page - a download, the thumbnail of a line item - into
     * the absolute URL a mail or a page prints for it: as plain as the platform writes it, never
     * through a menu item or a page of the site (a protected one would send the client of a mail
     * to a login), and from the backend as well, where the mail is sent from. An address the
     * platform cannot build gives ''; one which is no internal address comes back as it is.
     *
     * @param string $url the internal address, e.g. index.php?option=com_eventgallery&view=download&task=mailthumb
     * @return string a plain URL (`&` not escaped)
     */
    public function plainUrl(string $url): string;

    /**
     * The root URL of the site with a trailing slash, e.g. https://example.org/.
     * Path only, it has no trailing slash: '' for a site in the web root,
     * /subfolder for one in a subfolder (Joomla's Uri::root(true)).
     *
     * @param bool $pathOnly only the path, without scheme and host
     * @return string
     */
    public function root(bool $pathOnly = false): string;

    /**
     * The base URL of the current client (on Joomla the site or the administrator).
     *
     * @param bool $pathOnly only the path, without scheme and host
     * @return string
     */
    public function base(bool $pathOnly = false): string;

    /**
     * The address of the home page a visitor of this request is sent to: the home page of the
     * language of the page where the site has one per language, else the root of the site.
     *
     * @return string a plain URL, for a redirect or - escaped by a template - for a link
     */
    public function home(): string;
}
