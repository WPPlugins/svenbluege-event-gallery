<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Page;

use Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main;
use Svenbluege\Component\Eventgallery\Site\Library\View\Paging;

defined('ABSPATH') || exit;

/**
 * What the page of the events (EventsPage) reads where a platform may have its own way:
 * EventsPageSource is the way of shared code.
 */
interface EventsPageSourceInterface
{
    /**
     * The whole list of the events of a placement with this configuration, as the visitor may
     * see it.
     *
     * @return array the events (Folder[])
     */
    public function events(Main $config): array;

    /**
     * The paging of a list of that many events at that many events a page (0: all) on the
     * placement, standing on the page the request asks for.
     */
    public function paging(int $total, int $size, Placement $placement): Paging;
}
