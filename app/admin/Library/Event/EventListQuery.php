<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Administrator\Library\Event;

use Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface;
use Svenbluege\Eventgallery\Vendor\Joomla\Database\ParameterType;
use Svenbluege\Eventgallery\Vendor\Joomla\Database\QueryInterface;
use Svenbluege\Component\Eventgallery\Administrator\Library\Backend\ListDefinition;
use Svenbluege\Component\Eventgallery\Administrator\Library\Backend\ListState;
use Svenbluege\Component\Eventgallery\Site\Library\Container;

defined('ABSPATH') || exit;

/**
 * The statement of the event list of the backend (tmpl/events/default.php): the events with the
 * title of their category and the names of their own format set and watermark (NULL where the
 * event names none), filtered, searched and sorted by the state of the list. Joomla's
 * Model\EventsModel keeps its user state and asks this class; the WordPress plugin hands the
 * state of its address. See documentation_internal/concepts/event-screens.md.
 *
 * - **published**: 1, 0, `scheduled` (published, the window has not started) and `expired`
 *   (published, the window has ended); the window is compared with now in UTC, written as the
 *   database writes a date.
 * - **type**: the source of the event; **category**; **tag** (a subquery, so an event is
 *   listed once); **cartable** (in the shop or not); **imagetypeset** (`none` or a set);
 *   **account**: `s3:<id>` or `flickr:<id>` with the source of the account, because an event
 *   keeps the id of an account of another source when its source changed.
 * - **The search** looks at the folder, the title (the column description) and the description
 *   (text); `id:12` finds the event with that id.
 * - **The order**: a column of SORT_COLUMNS, then the id in the same direction, so events with
 *   the same value always come in the same order. The category is sorted as the platform sorts
 *   its categories: Joomla by the category tree, WordPress by the name.
 *
 * The title of the category, the order by it and the tag filter read the tables of the platform:
 * the taxonomy store writes them into the statement (Port\TaxonomyStoreInterface). The category
 * filter compares the column catid of the event, on every platform.
 */
final class EventListQuery
{
    /** The columns the list can be sorted by, as the sort select and the column heads name them. */
    public const SORT_COLUMNS = [
        'f.ordering',
        'f.date',
        'f.folder',
        'category_title',
        'f.hits',
        'f.cartable',
        'f.published',
        'f.id',
    ];

    /** The filters of the search tools; a filter named here opens the filter bar while it is set. */
    public const FILTERS = ['published', 'type', 'category', 'tag', 'cartable', 'imagetypeset', 'account'];

    /** A date before this one is no date: old rows store 0000-00-00 00:00:00 for "none". */
    private const EARLIEST_DATE = '1000-01-01 00:00:00';

    /**
     * The sources of the account filter: the word of the value => the source as the column
     * foldertypeid stores it (S3Folder::ID, FlickrFolder::ID) and the column of the account. The
     * numbers are the stored ones: the classes of the sources need the platform, and a platform
     * without a source still filters the rows which name it.
     */
    public const ACCOUNT_SOURCES = [
        's3' => [3, 'f.s3accountid'],
        'flickr' => [2, 'f.flickraccountid'],
    ];

    /**
     * @param object|null             $db  the database; null for the one of the container
     * @param \DateTimeImmutable|null $now the moment the publishing windows are compared with;
     *                                     the moment of the call unless a test names one
     */
    public function __construct(private readonly ?object $db = null, private readonly ?\DateTimeImmutable $now = null)
    {
    }

    /** What the event list says about itself: its filters, its sort and its page size. */
    public static function definition(): ListDefinition
    {
        return new ListDefinition('events', self::FILTERS, self::SORT_COLUMNS, 'f.ordering', 'DESC');
    }

    /**
     * The events of the list for a state, not cut into pages.
     *
     * @return QueryInterface
     */
    public function query(ListState $state): object
    {
        if ($state->definition()->name !== 'events') {
            throw new \InvalidArgumentException('The event list is read with a state of the event list.');
        }
        $db = $this->db ?? Container::get(DatabaseInterface::class);
        $taxonomy = Container::taxonomyStore();
        $query = $db->getQuery(true);

        $query->select('f.*');
        $taxonomy->selectCategoryTitle($query, 'f.catid', 'category_title');
        $query->select([
            $db->quoteName('ts.name', 'imagetypeset_name'),
            $db->quoteName('ts.published', 'imagetypeset_published'),
            $db->quoteName('wm.name', 'watermark_name'),
        ])
            ->from($db->quoteName('#__eventgallery_folder', 'f'))
            ->join('LEFT', $db->quoteName('#__eventgallery_imagetypeset', 'ts'), $db->quoteName('ts.id') . ' = ' . $db->quoteName('f.imagetypesetid'))
            ->join('LEFT', $db->quoteName('#__eventgallery_watermark', 'wm'), $db->quoteName('wm.id') . ' = ' . $db->quoteName('f.watermarkid'));

        // Every condition is a condition of its own, joined with AND. where() takes the glue of
        // the whole clause from its first call, so a condition which needs OR keeps its brackets.

        // Published, unpublished, and the published events which are not visible yet or any more
        $published = $state->filter('published');
        if ($published === '1') {
            $query->where($db->quoteName('f.published') . ' = 1');
        } elseif ($published === '0') {
            $query->where('(' . $db->quoteName('f.published') . ' IS NULL OR ' . $db->quoteName('f.published') . ' <> 1)');
        } elseif ($published === 'scheduled' || $published === 'expired') {
            $now = $this->now($db);
            $query->where($db->quoteName('f.published') . ' = 1')
                ->bind(':now', $now);
            if ($published === 'scheduled') {
                $query->where($db->quoteName('f.publish_up') . ' > :now');
            } else {
                $earliest = self::EARLIEST_DATE;
                $query->where($db->quoteName('f.publish_down') . ' < :now')
                    ->where($db->quoteName('f.publish_down') . ' >= :earliest')
                    ->bind(':earliest', $earliest);
            }
        }

        // The source (the folder type)
        $type = $state->filter('type');
        if (is_numeric($type)) {
            $type = (int)$type;
            $query->where($db->quoteName('f.foldertypeid') . ' = :type')
                ->bind(':type', $type, ParameterType::INTEGER);
        }

        // The category
        $category = $state->filter('category');
        if (is_numeric($category) && (int)$category > 0) {
            $category = (int)$category;
            $query->where($db->quoteName('f.catid') . ' = :catid')
                ->bind(':catid', $category, ParameterType::INTEGER);
        }

        // One tag. A subquery, so an event is listed once.
        $tag = $state->filter('tag');
        if (is_numeric($tag) && (int)$tag > 0) {
            $taxonomy->whereEventHasTag($query, 'f.id', (int)$tag);
        }

        // In the shop or not; Folder::isCartable() takes only 1 for in the shop
        $cartable = $state->filter('cartable');
        if ($cartable === '1') {
            $query->where($db->quoteName('f.cartable') . ' = 1');
        } elseif ($cartable === '0') {
            $query->where('(' . $db->quoteName('f.cartable') . ' IS NULL OR ' . $db->quoteName('f.cartable') . ' <> 1)');
        }

        // The account of the source: "s3:<id>" or "flickr:<id>" - an event keeps the id of an account
        // of another source when its source changed, so the source is part of the condition
        if (preg_match('/^(s3|flickr):(\d+)$/', $state->filter('account'), $account)) {
            [$accountType, $column] = self::ACCOUNT_SOURCES[$account[1]];
            $accountId = (int)$account[2];
            $query->where($db->quoteName('f.foldertypeid') . ' = :accounttype')
                ->where($db->quoteName($column) . ' = :accountid')
                ->bind(':accounttype', $accountType, ParameterType::INTEGER)
                ->bind(':accountid', $accountId, ParameterType::INTEGER);
        }

        // The format set an event names as its own, or none (the event sells the default set)
        $formatSet = $state->filter('imagetypeset');
        if ($formatSet === 'none') {
            $query->where('(' . $db->quoteName('f.imagetypesetid') . ' IS NULL OR ' . $db->quoteName('f.imagetypesetid') . ' = 0)');
        } elseif (is_numeric($formatSet) && (int)$formatSet > 0) {
            $formatSet = (int)$formatSet;
            $query->where($db->quoteName('f.imagetypesetid') . ' = :imagetypeset')
                ->bind(':imagetypeset', $formatSet, ParameterType::INTEGER);
        }

        // The search: the folder, the title (the column description) and the description (text);
        // id:12 finds the event with that id
        $search = trim($state->search());
        if ($search !== '') {
            if (stripos($search, 'id:') === 0) {
                $id = (int)substr($search, 3);
                $query->where($db->quoteName('f.id') . ' = :id')
                    ->bind(':id', $id, ParameterType::INTEGER);
            } else {
                $search = '%' . $db->escape($search, true) . '%';
                $query->where('(' . implode(' OR ', [
                    $db->quoteName('f.folder') . ' LIKE :search',
                    $db->quoteName('f.description') . ' LIKE :search',
                    $db->quoteName('f.text') . ' LIKE :search',
                ]) . ')')
                    ->bind(':search', $search);
            }
        }

        // The order: a column of SORT_COLUMNS, then the id in the same
        // direction, so events with the same value - the same ordering, too - always come in the
        // same order
        $orderCol = \in_array($state->ordering(), self::SORT_COLUMNS, true) ? $state->ordering() : 'f.ordering';
        $orderDirn = $state->direction() === 'ASC' ? 'ASC' : 'DESC';
        if ($orderCol === 'category_title') {
            $taxonomy->orderByCategoryTitle($query, $orderDirn);
        } else {
            $query->order($db->quoteName($orderCol) . ' ' . $orderDirn);
        }
        if ($orderCol !== 'f.id') {
            $query->order($db->quoteName('f.id') . ' ' . $orderDirn);
        }

        return $query;
    }

    /** Now in UTC, written as the database writes a date. */
    private function now(object $db): string
    {
        $utc = new \DateTimeZone('UTC');
        $now = $this->now !== null ? $this->now->setTimezone($utc) : new \DateTimeImmutable('now', $utc);

        return $now->format($db->getDateFormat());
    }
}
