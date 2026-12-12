<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Admin;

use Svenbluege\Component\Eventgallery\Administrator\Library\Backend\ListPage;
use Svenbluege\Component\Eventgallery\Administrator\Library\Backend\ListState;
use Svenbluege\Component\Eventgallery\Administrator\Library\Salesstatistics\SalesStatistics;
use Svenbluege\Component\Eventgallery\Administrator\Library\Salesstatistics\SalesStatisticsToolbars;
use Svenbluege\Component\Eventgallery\Site\Library\Form\Form;

defined('ABSPATH') || exit;

/**
 * What the view of the sales statistics hands its template on WordPress - what
 * View\Salesstatistics\HtmlView of the component hands it on Joomla: every card of the shared code
 * (Salesstatistics\SalesStatistics) for the period of the address, the events of the page in the
 * sort of the address, and the toolbar. A page which only reads: it runs no task (its entry in
 * Screens::SCREENS names none). The dialog "Sold images" asks Rest\SalesStatisticsRoute with the
 * period in its address, as WordPress has no session which keeps it. concepts/sales-statistics.md,
 * "On WordPress".
 */
final class SalesstatisticsScreens
{
    /**
     * The page: the period of the address - "This year" while it names none or one nobody knows,
     * so the filter bar stands open as on Joomla, whose user state holds the period -, the events
     * of the page (20 a page, the size of the definition) and every other card.
     */
    public static function page(BackendView $view): void
    {
        $state = self::state(ListRequest::current(SalesStatistics::definition()));
        $statistics = new SalesStatistics(null, $state->filter('period'), $state->filter('from'), $state->filter('to'));

        $page = new ListPage($statistics->eventCount(), $state->start(), $state->limit());
        $view->items = $statistics->events($state->ordering(), $state->direction(), $page->start(), $page->limit());
        $view->state = null;
        $view->listState = $state;
        $view->listPage = $page;
        $view->filterForm = self::filterForm();

        $view->summary = $statistics->summary();
        $view->trend = $statistics->trend();
        $view->formats = $statistics->salesByFormat();
        $view->statusCards = $statistics->statusCards();
        $view->topFiles = $statistics->topFiles(SalesStatistics::TOP_FILES);
        $view->recentOrders = $statistics->recentOrders(SalesStatistics::RECENT_ORDERS);
        $view->periodText = $statistics->periodText();
        $view->fullOrdering = $state->fullOrdering();
        $view->periodWords = $statistics->words();
        $view->setToolbar(SalesStatisticsToolbars::page());
    }

    /**
     * The state of the address with a period the statistics know: "year" for none and for one
     * nobody knows. The page size is the one of the definition: the page has no Screen Option.
     */
    public static function state(ListState $state): ListState
    {
        $period = \in_array($state->filter('period'), SalesStatistics::PERIODS, true) ? $state->filter('period') : SalesStatistics::DEFAULT_PERIOD;

        return ListState::of(
            $state->definition(),
            ['period' => $period] + $state->filters(),
            $state->ordering(),
            $state->direction(),
            $state->start(),
            $state->definition()->limit
        );
    }

    /** The period of the search tools (forms/filter_salesstatistics.xml), without a form control. */
    public static function filterForm(): Form
    {
        $form = new Form('com_eventgallery.salesstatistics.filter');
        if (!$form->loadFile(\dirname(EVENTGALLERY_PLUGIN_FILE) . '/app/forms/admin/filter_salesstatistics.xml')) {
            throw new \RuntimeException('Event Gallery has no filter form of the sales statistics.');
        }

        return $form;
    }
}
