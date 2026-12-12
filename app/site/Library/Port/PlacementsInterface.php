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
 * Where the site shows an event or a category: its placement.
 *
 * Event Gallery has no pages of its own. A site owner places a gallery on the site - on Joomla
 * with a menu item (a list of events, a category tree, one event), on WordPress with a page
 * which holds a block or a shortcode -, and an address which leads to an event or a category
 * names the placement it is shown in: the internal address carries its id as `Itemid`
 * (Common\RouteHelper builds the address, Port\UrlBuilderInterface makes a URL of it). Which
 * placement that is only the platform knows.
 *
 * A placement is an object with two public properties, the two things an address needs of it:
 *
 * - `id`: what the internal address carries as `Itemid`;
 * - `query['view']`: what the placement shows - `event` (this one event; its address is the
 *   address of the placement), `events` (a list of events) or `categories` (a category tree;
 *   the address of an event keeps its category there).
 *
 * What else the object carries is the platform's. On Joomla it is the menu item
 * (Platform\Joomla\JoomlaPlacements), so code of the Joomla shell which asked for the menu
 * item of an event still gets it.
 */
interface PlacementsInterface
{
    /**
     * The placement which shows an event: the one of the event itself, else a list or a
     * category tree which shows it - one whose tags the event has, if it is limited to tags,
     * and whose category is the category of the event or one above it, if it has a category.
     *
     * @param string              $folderName the folder name of the event
     * @param array|null          $tags       the tags of the event (Folder::getTags()), none when unknown
     * @param int|string|null     $categoryId the category of the event; none, 0 and 'root' for no category
     * @param string|null         $language   the language the placement has to be in, as a tag
     *                                        (`de-DE`); the language of the request without one
     *
     * @return object|null the placement, null when no placement shows the event
     */
    public function ofEvent(string $folderName, ?array $tags = null, int|string|null $categoryId = null, ?string $language = null): ?object;

    /**
     * The placement which shows a category: a category tree which starts at the category or
     * at one above it, in the language of the request.
     *
     * @param int|string|null $categoryId the category; none, 0 and 'root' for the root
     *
     * @return object|null the placement, null when no placement shows the category
     */
    public function ofCategory(int|string|null $categoryId): ?object;
}
