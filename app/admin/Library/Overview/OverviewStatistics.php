<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Administrator\Library\Overview;

use Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface;
use Svenbluege\Component\Eventgallery\Site\Library\Container;

defined('ABSPATH') || exit;

/**
 * The counters of the overview page of the backend, over the database of the container: so the
 * page counts the same on every platform. See documentation_internal/concepts/backend-overview.md,
 * "Who prepares what".
 */
final class OverviewStatistics
{
    private DatabaseInterface $db;

    public function __construct(?DatabaseInterface $db = null)
    {
        $this->db = $db ?? Container::get(DatabaseInterface::class);
    }

    /**
     * The counters as one array of integers: events, files (images whose folder exists),
     * filesOrphaned (images whose folder is gone), carts, orders, downloads, imageHits.
     *
     * @return array<string, int>
     */
    public function all(): array
    {
        return [
            'events' => $this->events(),
            'files' => $this->files(),
            'filesOrphaned' => $this->filesOrphaned(),
            'carts' => $this->carts(),
            'orders' => $this->orders(),
            'downloads' => $this->downloads(),
            'imageHits' => $this->imageHits(),
        ];
    }

    public function events(): int
    {
        return $this->count('#__eventgallery_folder');
    }

    /** The images whose event folder exists. */
    public function files(): int
    {
        return $this->count('#__eventgallery_file file, #__eventgallery_folder folder', 'file.folder=folder.folder');
    }

    /** Every image row, also those whose folder is gone. */
    public function filesTotal(): int
    {
        return $this->count('#__eventgallery_file');
    }

    /**
     * Image rows whose event folder is gone - what the clean-up of the overview page removes.
     * A sync which no longer finds a folder deletes the folder, not the images below it, so
     * their titles, captions and prices survive a folder which was renamed by accident.
     */
    public function filesOrphaned(): int
    {
        return $this->count('#__eventgallery_file', 'folder not in (select folder from #__eventgallery_folder)');
    }

    public function carts(): int
    {
        return $this->count('#__eventgallery_cart');
    }

    public function orders(): int
    {
        return $this->count('#__eventgallery_order');
    }

    public function downloads(): int
    {
        return $this->count('#__eventgallery_downloadlog');
    }

    /** The hits of every image together. */
    public function imageHits(): int
    {
        $query = $this->db->getQuery(true)
            ->select('sum(hits)')
            ->from('#__eventgallery_file');

        return (int) $this->db->setQuery($query)->loadResult();
    }

    private function count(string $table, ?string $where = null): int
    {
        $query = $this->db->getQuery(true)
            ->select('count(1)')
            ->from($table);
        if ($where !== null) {
            $query->where($where);
        }

        return (int) $this->db->setQuery($query)->loadResult();
    }
}
