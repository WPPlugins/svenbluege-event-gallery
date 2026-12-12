<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Administrator\Library\Downloadlog;

use Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface;
use Svenbluege\Component\Eventgallery\Site\Library\Container;

defined('ABSPATH') || exit;

/**
 * The years the filter of the download log offers (concepts/download-log.md): the current year
 * and the years the log has entries of, newest first. The current year comes from the clock the
 * object was made with - a test hands in a fixed one through the container -, else from a
 * DateTimeImmutable of now; never from date(), which the scanner of the WordPress plugin refuses
 * in shared code.
 */
final class DownloadlogYears
{
    /** @var \Closure|null fn (): \DateTimeImmutable the moment which is now */
    private ?\Closure $now;

    public function __construct(?\Closure $now = null)
    {
        $this->now = $now;
    }

    /** The years of the container, where a test put some there, else the ones of the clock. */
    public static function current(): self
    {
        return Container::has(self::class) ? Container::get(self::class) : new self();
    }

    /**
     * The current year, then the years of the log which are not the current one, newest first.
     *
     * @return int[]
     */
    public function offered(?DatabaseInterface $db = null): array
    {
        $years = self::inTheLog($db);
        $current = (int) ($this->now !== null ? ($this->now)() : new \DateTimeImmutable())->format('Y');
        if (!in_array($current, $years, true)) {
            array_unshift($years, $current);
        }

        return $years;
    }

    /**
     * The years the log has entries of, newest first: DISTINCT YEAR(created) over the table of the
     * log.
     *
     * @param DatabaseInterface|null $db the database to ask; the one of the container for none
     *
     * @return int[]
     */
    public static function inTheLog(?DatabaseInterface $db = null): array
    {
        $db ??= Container::get(DatabaseInterface::class);
        $years = $db->setQuery($db->getQuery(true)
            ->select('DISTINCT YEAR(' . $db->quoteName('created') . ') AS ' . $db->quoteName('year'))
            ->from($db->quoteName('#__eventgallery_downloadlog'))
            ->where($db->quoteName('created') . ' IS NOT NULL')
            ->order($db->quoteName('year') . ' DESC'))->loadColumn();

        return array_values(array_filter(array_map('intval', $years)));
    }
}
