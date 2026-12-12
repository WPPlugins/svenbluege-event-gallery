<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Admin;

use Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface;
use Svenbluege\Component\Eventgallery\Administrator\Library\Backend\ListPage;
use Svenbluege\Component\Eventgallery\Administrator\Library\Downloadlog\DownloadlogExport;
use Svenbluege\Component\Eventgallery\Administrator\Library\Downloadlog\DownloadlogListData;
use Svenbluege\Component\Eventgallery\Administrator\Library\Downloadlog\DownloadlogListQuery;
use Svenbluege\Component\Eventgallery\Administrator\Library\Downloadlog\DownloadlogToolbars;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Form\Form;

defined('ABSPATH') || exit;

/**
 * What the view of the download log hands its template on WordPress - what
 * View\Downloadlog\HtmlView of the component hands it on Joomla: the entries the search and the
 * filters find, in the order and the page size of the list, and the toolbar of the shared code
 * (Downloadlog\DownloadlogToolbars). Its tasks are what DownloadlogController does on Joomla:
 * Export sends every row of the posted filter as CSV, Clear Log empties the log. The dispatcher
 * (Admin\Screens) runs them only for a POST with the nonce of the screen, and no generic task of
 * a list (`ownTasksOnly`): the log has no state and no delete of one entry.
 * concepts/download-log.md, "On WordPress".
 */
final class DownloadlogScreens
{
    /** The record of an entry in the records port. */
    public const RECORD = 'Downloadlog';

    /** The tasks of the screen, which need no checked row. */
    public const TASKS = ['export', 'truncate'];

    /**
     * The list: the entries of the page with their account, order, event and image, the search,
     * the filters, the sort and the page size of the Screen Options.
     */
    public static function list(BackendView $view): void
    {
        $state = ListRequest::current(DownloadlogListQuery::definition());
        $db = Container::get(DatabaseInterface::class);
        $statement = new DownloadlogListQuery($db);

        $query = $statement->query($state);
        $count = clone $query;
        $count->clear('select')->clear('order')->select('COUNT(*)');
        $page = new ListPage((int) $db->setQuery($count)->loadResult(), $state->start(), $state->limit());
        $query->setLimit($page->limit(), $page->start());

        $view->items = array_values((array) $db->setQuery($query)->loadObjectList());
        $view->state = null;
        $view->listState = $state;
        $view->listPage = $page;
        $view->filterForm = self::filterForm();
        $view->isFiltered = $state->isFiltered();
        $view->loggingOn = DownloadlogListData::loggingOn();
        $view->total = $statement->countAll();
        $view->optionsUrl = OptionsScreen::may() ? Container::urlBuilder()->url(OptionsScreen::INTERNAL, false) : null;
        $view->setToolbar(DownloadlogToolbars::list($view->total));
    }

    /**
     * Export: every row of the search, the filters and the order the list form posted, as the CSV
     * file of the shared code (DownloadlogExport) - a file of the temporary folder for its owner
     * alone, sent through Download\FileResponse and deleted -; the end of the request.
     *
     * @param int[] $ids nothing: the export takes no checked row
     */
    public static function export(string $action, array $ids): never
    {
        $sent = (new DownloadlogExport())->send(ListRequest::posted(DownloadlogListQuery::definition()));
        if (!$sent && !headers_sent()) {
            wp_die(esc_html(Container::translator()->t('JERROR_AN_ERROR_HAS_OCCURRED')), '', ['response' => 500]);
        }
        exit;
    }

    /**
     * Clear Log: every entry, also those outside the filter. The dispatcher has asked for
     * core.delete (ListTasks::PERMISSIONS).
     *
     * @param int[] $ids nothing: Clear Log takes no checked row
     *
     * @return array{0: string, 1: null}
     */
    public static function truncate(string $action, array $ids): array
    {
        (new DownloadlogListQuery())->clear();

        return ['logcleared', null];
    }

    /**
     * The search tools of the list (forms/filter_downloadlog.xml), without a form control. The
     * filter Who names the accounts of WordPress, not the users of Joomla.
     */
    public static function filterForm(): Form
    {
        $form = new Form('com_eventgallery.downloadlog.filter');
        if (!$form->loadFile(\dirname(EVENTGALLERY_PLUGIN_FILE) . '/app/forms/admin/filter_downloadlog.xml')) {
            throw new \RuntimeException('Event Gallery has no filter form of the download log.');
        }
        foreach ($form->getXml()?->xpath('//fields[@name="filter"]/field[@name="who"]/option[@value="user"]') ?: [] as $option) {
            $option[0] = 'COM_EVENTGALLERY_DOWNLOADLOG_WHO_USERS_WORDPRESS';
        }

        return $form;
    }
}
