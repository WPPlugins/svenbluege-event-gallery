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
use Svenbluege\Component\Eventgallery\Administrator\Library\File\FileStates;
use Svenbluege\Component\Eventgallery\Administrator\Library\Report\ImageReportListData;
use Svenbluege\Component\Eventgallery\Administrator\Library\Report\ImageReportListQuery;
use Svenbluege\Component\Eventgallery\Administrator\Library\Report\ImageReportToolbars;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Form\Form;

defined('ABSPATH') || exit;

/**
 * What the view of the image reports hands its template on WordPress - what
 * View\Messages\HtmlView of the component hands it on Joomla: the reports the search finds, in the
 * order and the page size of the list, and the toolbar of the shared code
 * (Report\ImageReportToolbars). Its tasks are what MessagesController does on Joomla:
 * Unpublish image and Publish image change the images of the checked reports and keep the
 * reports, Delete removes the reports only. concepts/image-reports.md, "On WordPress".
 */
final class ImageReportScreens
{
    /** The record of a report in the records port. */
    public const RECORD = 'Message';

    /**
     * The list: the reports of the page with their image and event, the search, the sort and the
     * page size of the Screen Options. No link to the page of an image on the site: on WordPress
     * an image has an address only below a page which places it.
     */
    public static function list(BackendView $view): void
    {
        $state = ListRequest::current(ImageReportListQuery::definition());
        $db = Container::get(DatabaseInterface::class);

        $query = (new ImageReportListQuery($db))->query($state);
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
        $view->reportingOn = ImageReportListData::reportingOn();
        // the button of a row for who may change the state, whom the tasks accept
        $view->canChange = Screens::may('core.edit.state');
        $view->optionsUrl = OptionsScreen::may() ? Container::urlBuilder()->url(OptionsScreen::INTERNAL, false) : null;
        $view->siteRoot = null;
        $view->setToolbar(ImageReportToolbars::list());
    }

    /**
     * Unpublish image and Publish image: the images of the checked reports which still exist,
     * through the states of the images (File\FileStates::publish()), as the image list writes
     * them. The reports stay. The note counts the images and names the first by its id; a report
     * whose image is gone gets `imagegone`.
     *
     * @param int[] $ids the checked reports
     *
     * @return array{0: string, 1: int|null, 2?: array<string, int>}
     */
    public static function publishImage(string $action, array $ids): array
    {
        $files = (new ImageReportListQuery())->imagesOf($ids);
        if ($files === []) {
            return ['imagegone', null];
        }
        $written = FileStates::publish(array_keys($files), $action === 'publishimage');

        return [$action === 'publishimage' ? 'imagespublished' : 'imagesunpublished', \count($written), [FileScreens::FILE => (int) array_key_first($files)]];
    }

    /**
     * Delete of the checked reports through the records port; their images stay.
     *
     * @param int[] $ids
     *
     * @return array{0: string, 1: int}
     */
    public static function delete(string $action, array $ids): array
    {
        $records = Container::records();
        $deleted = 0;
        foreach ($ids as $id) {
            if ($records->delete(self::RECORD, (int) $id)) {
                $deleted++;
            }
        }

        return ['reportsdeleted', $deleted];
    }

    /** The search tools of the list (forms/filter_messages.xml), without a form control. */
    private static function filterForm(): Form
    {
        $form = new Form('com_eventgallery.messages.filter');
        if (!$form->loadFile(\dirname(EVENTGALLERY_PLUGIN_FILE) . '/app/forms/admin/filter_messages.xml')) {
            throw new \RuntimeException('Event Gallery has no filter form of the image reports.');
        }

        return $form;
    }
}
