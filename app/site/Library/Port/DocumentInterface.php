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
 * What a page tells the document it is printed in: the head of the page and the breadcrumbs.
 *
 * A page of Event Gallery is a part of a page of the site. What stands around it - the
 * `<title>`, the meta tags, the Open Graph tags a social network reads, the trail of
 * breadcrumbs - belongs to the platform, and the page only says what it is: "I am the event
 * La Palma, this is my description, this is my image". Every value is plain text or a plain
 * address; the platform escapes it where it prints it. A value said twice replaces the first.
 *
 * On Joomla it is the document of the application and its pathway
 * (Platform\Joomla\JoomlaDocument). On WordPress an event lives below a real page, whose
 * head WordPress and the theme print: the adapter keeps what the page said and answers the
 * filters and actions of the head with it (decisions/platform-ports.md
 * names the hook of every method).
 */
interface DocumentInterface
{
    /**
     * The name of the site, as the head of its pages says it: plain text, '' when it has none.
     */
    public function siteName(): string;

    /**
     * The title of the page, without the name of the site: the platform adds that as it does
     * for each of its pages (in front, behind or not at all, as the site owner set it). An
     * empty title leaves the name of the site as the title.
     */
    public function setTitle(string $title): void;

    /**
     * The description of the page as it stands now: what the page said last, else what the
     * platform knows for the page the request shows (on Joomla the meta description of the
     * menu item or the site). '' when there is none.
     */
    public function description(): string;

    /**
     * The meta description of the page.
     */
    public function setDescription(string $description): void;

    /**
     * A meta tag by its name: `<meta name="robots" content="noindex, follow">`. The names the
     * application uses are `robots`, `keywords` and `twitter:card`. An empty content takes the
     * tag out where the platform can.
     */
    public function setMeta(string $name, string $content): void;

    /**
     * An Open Graph property: `<meta property="og:title" content="...">`. The page says all
     * of its properties (Helper\OpenGraph); a platform on which something else prints Open
     * Graph tags for the page - an SEO plugin - decides which of them it hands on.
     *
     * @param string $property the property with its prefix, e.g. og:image:width
     */
    public function setOpenGraph(string $property, string $content): void;

    /**
     * The address the page is to be known by, where the platform does not know it itself: an
     * event of WordPress lives at an address below a real page, and without this the head
     * would name the address of that page for every event. Joomla names the canonical address
     * of its pages itself.
     *
     * @param string $url an absolute URL
     */
    public function setCanonical(string $url): void;

    /**
     * Adds a step to the end of the breadcrumbs: the platform knows the way to the page the
     * request shows (the menu item, the page of WordPress), the page adds what lies below it -
     * the categories, the event, the image.
     *
     * @param string $name the words of the step, plain text
     * @param string $url  the URL of the step, as the URL builder made it for an attribute;
     *                     '' for the page itself, the last step
     */
    public function addBreadcrumb(string $name, string $url = ''): void;
}
