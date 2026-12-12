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
 * The two clean-ups of the statistics of the overview page, over the database of the container:
 * so both platforms delete the same rows. The caller checks the request and the permission
 * first. See documentation_internal/concepts/backend-overview.md, "The cleanup actions".
 */
final class OverviewCleanup
{
    /** A cart which was not modified for this many days is old. */
    public const CART_DAYS = 30;

    private DatabaseInterface $db;

    public function __construct(?DatabaseInterface $db = null)
    {
        $this->db = $db ?? Container::get(DatabaseInterface::class);
    }

    /**
     * Deletes the image rows whose event folder is gone (OverviewStatistics::filesOrphaned()).
     *
     * @return int the number of rows it deleted
     */
    public function removeOrphanedFiles(): int
    {
        $query = $this->db->getQuery(true)
            ->delete('#__eventgallery_file')
            ->where('folder not in (select folder from #__eventgallery_folder)');
        $this->db->setQuery($query)->execute();

        return (int) $this->db->getAffectedRows();
    }

    /**
     * Deletes the carts which were not modified for CART_DAYS days, then the image and service
     * line items which belong neither to a cart nor to an order.
     *
     * @return int the number of carts it deleted
     */
    public function removeOldCarts(): int
    {
        $query = $this->db->getQuery(true)
            ->delete('#__eventgallery_cart')
            ->where($this->db->quoteName('modified') . ' < DATE_SUB(NOW(), INTERVAL ' . self::CART_DAYS . ' DAY)');
        $this->db->setQuery($query)->execute();
        $carts = (int) $this->db->getAffectedRows();

        foreach (['#__eventgallery_imagelineitem', '#__eventgallery_servicelineitem'] as $table) {
            $query = $this->db->getQuery(true)
                ->delete($table)
                ->where('lineitemcontainerid not in (select id from #__eventgallery_cart)')
                ->where('lineitemcontainerid not in (select id from #__eventgallery_order)');
            $this->db->setQuery($query)->execute();
        }

        return $carts;
    }
}
