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
use Svenbluege\Component\Eventgallery\Site\Library\Folder\Folder;
use Svenbluege\Component\Eventgallery\Site\Library\View\Paging;

defined('ABSPATH') || exit;

/**
 * What the page of an event (EventPage) reads where a platform may have its own way:
 * EventPageSource is the way of shared code.
 */
interface EventPageSourceInterface
{
    /**
     * The paging of the images of the event, opened in that category (`root` for none) on the
     * placement, standing on the page the request asks for.
     */
    public function paging(Folder $folder, int|string $catid, Placement $placement): Paging;

    /**
     * The images of the page the paging stands on, or all images of the event ($all).
     *
     * @return array the images (File[])
     */
    public function images(Folder $folder, bool $all, Paging $paging, Main $config): array;

    /**
     * The whole list of the events of a placement with this configuration in that category,
     * as the visitor may see it: the list the back button counts in.
     *
     * @return array the events (Folder[])
     */
    public function events(Main $config, int|string|null $catid): array;
}
