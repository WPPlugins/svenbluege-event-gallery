<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Frontend;

use Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main;
use Svenbluege\Component\Eventgallery\Site\Library\Page\EventPageSource;

defined('ABSPATH') || exit;

/**
 * The paging, the images and the list of the page of an event on WordPress
 * (Library\Page\EventPage): the paging and the images of shared code, and for the back button
 * the list as its placement shows it - EventsList::events(), without the events the plugin
 * cannot show: every event below a list, the events of the category of the request below the
 * page of the categories (with the categories below it where the options say so), and of the
 * category the page starts at where the request names none.
 */
final class EventDisplaySource extends EventPageSource
{
    /**
     * @param int|string|null $root the category the page of the categories of the request starts
     *                              at, `root` for the root; null below a list
     */
    public function __construct(private readonly int|string|null $root = null)
    {
    }

    public function events(Main $config, int|string|null $catid): array
    {
        if ($this->root === null) {
            return EventsList::events($config);
        }
        $catid = $catid === null || $catid === '' ? $this->root : $catid;

        return EventsList::events($config, $catid, $config->getCategories()->doShowItemsPerCategoryRecursive(), false);
    }
}
