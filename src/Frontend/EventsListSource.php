<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Frontend;

use Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main;
use Svenbluege\Component\Eventgallery\Site\Library\Page\EventsPageSourceInterface;
use Svenbluege\Component\Eventgallery\Site\Library\Page\Placement;
use Svenbluege\Component\Eventgallery\Site\Library\View\Paging;
use Svenbluege\Eventgallery\WordPress\Addresses\Address;

defined('ABSPATH') || exit;

/**
 * The list and the paging of a list of events on WordPress (Library\Page\EventsPage): the
 * list of the plugin (EventsList::events()), and a paging which counts pages as the addresses
 * of WordPress do (`.../page/3/`).
 */
final class EventsListSource implements EventsPageSourceInterface
{
    /**
     * @param int $number the page of the list the address names, counted from 1
     * @param int $pageId the page of the site the list stands on, whose addresses the paging
     *                    writes; 0 where it stands on none (the preview of a widget), whose
     *                    paging leads nowhere (`#`)
     */
    public function __construct(private readonly int $number, private readonly int $pageId)
    {
    }

    public function events(Main $config): array
    {
        return EventsList::events($config);
    }

    public function paging(int $total, int $size, Placement $placement): Paging
    {
        $pageId = $this->pageId;

        return Paging::of(
            $total,
            ($this->number - 1) * $size,
            $size,
            static fn (int $page): string => $pageId > 0 ? Address::url($pageId, '', '', $page) : '#'
        );
    }
}
