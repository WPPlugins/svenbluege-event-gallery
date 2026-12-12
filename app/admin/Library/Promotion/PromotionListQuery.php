<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Administrator\Library\Promotion;

use Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface;
use Svenbluege\Eventgallery\Vendor\Joomla\Database\ParameterType;
use Svenbluege\Eventgallery\Vendor\Joomla\Database\QueryInterface;
use Svenbluege\Component\Eventgallery\Administrator\Library\Backend\ListDefinition;
use Svenbluege\Component\Eventgallery\Administrator\Library\Backend\ListState;
use Svenbluege\Component\Eventgallery\Site\Library\Container;

defined('ABSPATH') || exit;

/**
 * The statement of the promotion list of the backend (tmpl/promotions/default.php): the ids of the
 * promotions the search tools (forms/filter_promotions.xml) find. Joomla's Model\PromotionsModel
 * keeps its user state and asks this class; the WordPress plugin hands the state of its address.
 * See documentation_internal/concepts/promotions.md, "The list".
 *
 * - **The search** looks at the name and at the display name in every language; `id:12` finds one
 *   promotion.
 * - **The filters**: published (`0` is a filter, empty is none), the kind (with a code, automatic)
 *   and the validity now (active, not yet active, expired) - an empty date and the zero date of old
 *   rows leave that end open, as Promotion::isWithinValidityPeriod() does; now is UTC, as the
 *   database holds the dates.
 * - **The order**: a column of SORT_COLUMNS, then the name and the id; by the end of the validity
 *   the open ends come last.
 */
final class PromotionListQuery
{
    /** The columns the list may sort by. */
    public const SORT_COLUMNS = ['a.name', 'a.validto', 'a.redemptioncount', 'a.priority', 'a.id'];

    /** The filters of the search tools. */
    public const FILTERS = ['published', 'kind', 'validity'];

    /**
     * @param object|null $db the database; null for the one of the container
     */
    public function __construct(private readonly ?object $db = null)
    {
    }

    /** What the promotion list says about itself: its filters and its sort. */
    public static function definition(): ListDefinition
    {
        return new ListDefinition('promotions', self::FILTERS, self::SORT_COLUMNS, 'a.name', 'ASC');
    }

    /**
     * The ids of the promotions of the list for a state, not cut into pages.
     *
     * @param string|null $now the moment the validity is held to, `Y-m-d H:i:s` in UTC; now when left out
     *
     * @return QueryInterface
     */
    public function query(ListState $state, ?string $now = null): object
    {
        if ($state->definition()->name !== 'promotions') {
            throw new \InvalidArgumentException('The promotion list is read with a state of the promotion list.');
        }
        $db = $this->db ?? Container::get(DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->select($db->quoteName('a.id'))
            ->from($db->quoteName('#__eventgallery_promotion', 'a'));

        // "0" is a filter, an empty value is none
        $published = $state->filter('published');
        if (is_numeric($published)) {
            $published = (int) $published;
            $query->where($db->quoteName('a.published') . ' = :published')
                ->bind(':published', $published, ParameterType::INTEGER);
        }

        $codes = '(SELECT 1 FROM ' . $db->quoteName('#__eventgallery_promotion_code', 'c')
            . ' WHERE ' . $db->quoteName('c.promotionid') . ' = ' . $db->quoteName('a.id') . ')';
        switch ($state->filter('kind')) {
            case 'code':
                $query->where('EXISTS ' . $codes);
                break;
            case 'automatic':
                $query->where('NOT EXISTS ' . $codes);
                break;
        }

        $now ??= (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format('Y-m-d H:i:s');
        $open = static fn (string $column): string => '(' . $db->quoteName($column) . ' IS NULL OR ' . $db->quoteName($column) . " = '0000-00-00 00:00:00')";
        $started = '(' . $open('a.validfrom') . ' OR ' . $db->quoteName('a.validfrom') . ' <= :nowfrom)';
        $running = '(' . $open('a.validto') . ' OR ' . $db->quoteName('a.validto') . ' >= :nowto)';
        switch ($state->filter('validity')) {
            case 'active':
                $query->where($started)->where($running)
                    ->bind(':nowfrom', $now)->bind(':nowto', $now);
                break;
            case 'pending':
                $query->where('NOT ' . $open('a.validfrom'))
                    ->where($db->quoteName('a.validfrom') . ' > :nowfrom')
                    ->bind(':nowfrom', $now);
                break;
            case 'expired':
                $query->where('NOT ' . $open('a.validto'))
                    ->where($db->quoteName('a.validto') . ' < :nowto')
                    ->bind(':nowto', $now);
                break;
        }

        $search = trim($state->search());
        if ($search !== '') {
            if (stripos($search, 'id:') === 0) {
                $id = (int) substr($search, 3);
                $query->where($db->quoteName('a.id') . ' = :id')
                    ->bind(':id', $id, ParameterType::INTEGER);
            } else {
                // The display name holds the localizable JSON of every language, so a term is found
                // in whichever language it was entered. Grouped, so the OR does not loosen the filters.
                $like = '%' . $db->escape($search, true) . '%';
                $query->where('(' . $db->quoteName('a.name') . ' LIKE :searchname OR '
                    . $db->quoteName('a.displayname') . ' LIKE :searchdisplayname)')
                    ->bind(':searchname', $like)
                    ->bind(':searchdisplayname', $like);
            }
        }

        // the column and the direction are ones of the definition (ListState)
        $column = $state->ordering();
        if ($column === 'a.validto') {
            // soonest end first, promotions without an end last
            $query->order($open('a.validto') . ' ASC');
        }
        $query->order($db->quoteName($column) . ' ' . $state->direction())
            ->order($db->quoteName('a.name') . ' ASC')
            ->order($db->quoteName('a.id') . ' ASC');

        return $query;
    }
}
