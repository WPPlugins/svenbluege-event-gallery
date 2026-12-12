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
use Svenbluege\Eventgallery\Vendor\Joomla\Database\QueryInterface;
use Svenbluege\Component\Eventgallery\Administrator\Library\Backend\ListDefinition;
use Svenbluege\Component\Eventgallery\Administrator\Library\Backend\ListState;
use Svenbluege\Component\Eventgallery\Administrator\Library\Common\Period;
use Svenbluege\Component\Eventgallery\Site\Library\Common\Downloadlog;
use Svenbluege\Component\Eventgallery\Site\Library\Container;

defined('ABSPATH') || exit;

/**
 * The statement of the download log (tmpl/downloadlog/default.php): every download of a large or
 * original image, every purchase and every image sent by mail (#__eventgallery_downloadlog, written
 * by Library\Common\Downloadlog). A row comes with the account who downloaded (juser_*, an account
 * of the users port), the order of a purchase (order_*) and the ids of the event and the image
 * while they exist. Joomla's Model\DownloadlogModel keeps its user state and asks this class; the
 * WordPress plugin hands the state of its address. See
 * documentation_internal/concepts/download-log.md, "The list".
 *
 * - **The search** (forms/filter_downloadlog.xml) looks at the file, the folder, the event title,
 *   the name, email and user name of the account, the order number and the order email.
 * - **The filters**: the type; who - accounts, buyers with an order, guests -; the bots -
 *   included, without, only -; the period - any time, today, the last 7 or 30 days, a month, a
 *   year or from - to, in the time zone of the user (Common\Period).
 * - **The order**: newest or oldest first; entries of the same second by their id.
 */
final class DownloadlogListQuery
{
    /** The columns the list may sort by; anything else falls back to the newest first. */
    public const SORT_COLUMNS = ['dl.created', 'dl.id'];

    /** The filters of the search tools; a filter named here opens the filter bar while it is set. */
    public const FILTERS = ['type', 'who', 'bots', 'period', 'month', 'year', 'from', 'to'];

    /** The periods of the filter; anything else is any time. */
    public const PERIODS = ['today', '7d', '30d', 'month', 'year', 'range'];

    /**
     * @param object|null $db the database; null for the one of the container
     */
    public function __construct(private readonly ?object $db = null)
    {
    }

    /** What the list of the download log says about itself: its filters, its sort. */
    public static function definition(): ListDefinition
    {
        return new ListDefinition('downloadlog', self::FILTERS, self::SORT_COLUMNS, 'dl.created', 'DESC');
    }

    /**
     * The entries of the list for a state, not cut into pages.
     *
     * @param int|null $now for tests: the moment "now" is
     *
     * @return QueryInterface
     */
    public function query(ListState $state, ?int $now = null): object
    {
        if ($state->definition()->name !== 'downloadlog') {
            throw new \InvalidArgumentException('The download log is read with a state of that list.');
        }
        $db = $this->database();
        // the accounts of the platform: on Joomla #__users with id, name, username and email
        $users = Container::users()->columns();
        $user = static fn (string $column): string => 'u.' . $users[$column];
        $query = $db->getQuery(true)
            ->select($db->quoteName('dl') . '.*')
            ->select([
                $db->quoteName($user('id'), 'juserid'),
                $db->quoteName($user('name'), 'juser_name'),
                $db->quoteName($user('username'), 'juser_username'),
                $db->quoteName($user('email'), 'juser_email'),
                $db->quoteName('o.documentno', 'order_number'),
                $db->quoteName('o.email', 'order_email'),
                $db->quoteName('folder.id', 'folder_id'),
                $db->quoteName('file.id', 'file_id'),
            ])
            ->from($db->quoteName('#__eventgallery_downloadlog', 'dl'))
            ->join('LEFT', $db->quoteName($users['table'], 'u'), $db->quoteName($user('id')) . ' = ' . $db->quoteName('dl.userid'))
            ->join('LEFT', $db->quoteName('#__eventgallery_order', 'o'),
                $db->quoteName('dl.type') . ' = ' . $db->quote(Downloadlog::TYPE_PURCHASE_FILE) . ' AND ' . $db->quoteName('o.id') . ' = ' . $db->quoteName('dl.reference'))
            ->join('LEFT', $db->quoteName('#__eventgallery_folder', 'folder'), $db->quoteName('folder.folder') . ' = ' . $db->quoteName('dl.folder'))
            ->join('LEFT', $db->quoteName('#__eventgallery_file', 'file'),
                $db->quoteName('file.folder') . ' = ' . $db->quoteName('dl.folder') . ' AND ' . $db->quoteName('file.file') . ' = ' . $db->quoteName('dl.file'));

        $search = trim($state->search());
        if ($search !== '') {
            $like = '%' . $db->escape($search, true) . '%';
            $columns = ['dl.file', 'dl.folder', 'folder.description', $user('name'), $user('email'), $user('username'), 'o.documentno', 'o.email'];
            $query->where('(' . implode(' OR ', array_map(static fn ($column) => $db->quoteName($column) . ' LIKE :search', $columns)) . ')')
                ->bind(':search', $like);
        }

        $type = $state->filter('type');
        if (isset(Downloadlog::$TYPES[$type])) {
            $query->where($db->quoteName('dl.type') . ' = :type')->bind(':type', $type);
        }

        $purchase = $db->quote(Downloadlog::TYPE_PURCHASE_FILE);
        switch ($state->filter('who')) {
            case 'user':
                $query->where($db->quoteName($user('id')) . ' IS NOT NULL');
                break;
            case 'buyer':
                $query->where($db->quoteName('dl.type') . ' = ' . $purchase);
                break;
            case 'guest':
                $query->where($db->quoteName($user('id')) . ' IS NULL')->where($db->quoteName('dl.type') . ' <> ' . $purchase);
                break;
        }

        switch ($state->filter('bots')) {
            case 'no':
                $query->where('(' . $db->quoteName('dl.isbot') . ' IS NULL OR ' . $db->quoteName('dl.isbot') . ' = 0)');
                break;
            case 'only':
                $query->where($db->quoteName('dl.isbot') . ' = 1');
                break;
        }

        [$from, $to] = self::periodBounds($state, $now);
        if ($from !== null) {
            $query->where($db->quoteName('dl.created') . ' >= :from')->bind(':from', $from);
        }
        if ($to !== null) {
            $query->where($db->quoteName('dl.created') . ' < :to')->bind(':to', $to);
        }

        // the column and the direction are ones of the definition (ListState)
        $query->order($db->quoteName($state->ordering()) . ' ' . $state->direction())->order($db->quoteName('dl.id') . ' ' . $state->direction());

        return $query;
    }

    /**
     * The period of the filter as UTC bounds, the end excluded, in the time zone of the user
     * (Common\Period).
     *
     * @param int|null $now for tests: the moment "now" is
     *
     * @return array{0: string|null, 1: string|null}
     */
    public static function periodBounds(ListState $state, ?int $now = null): array
    {
        $period = $state->filter('period');

        return Period::bounds(\in_array($period, self::PERIODS, true) ? $period : '', [
            'year' => $state->filter('year'),
            'month' => $state->filter('month'),
            'from' => $state->filter('from'),
            'to' => $state->filter('to'),
        ], $now);
    }

    /** Every entry of the log, whatever the filter - what Clear Log deletes. */
    public function countAll(): int
    {
        $db = $this->database();

        return (int) $db->setQuery($db->getQuery(true)->select('COUNT(1)')->from($db->quoteName('#__eventgallery_downloadlog')))->loadResult();
    }

    /** Clear Log: every entry, also those outside the filter. */
    public function clear(): void
    {
        $db = $this->database();
        $db->setQuery('TRUNCATE TABLE ' . $db->quoteName('#__eventgallery_downloadlog'))->execute();
    }

    private function database(): object
    {
        return $this->db ?? Container::get(DatabaseInterface::class);
    }
}
