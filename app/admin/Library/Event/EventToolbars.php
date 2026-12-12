<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Administrator\Library\Event;

use Svenbluege\Component\Eventgallery\Administrator\Library\Backend\Toolbar;
use Svenbluege\Component\Eventgallery\Site\Library\FolderType;

defined('ABSPATH') || exit;

/**
 * The toolbars of the event list and of the event form, as definitions the view hands to the
 * platform (Backend\Toolbar). See documentation_internal/concepts/event-screens.md, "Toolbar", and
 * concepts/event-form.md, "Frame".
 */
final class EventToolbars
{
    /** The id of the template whose content the batch dialog shows, inside the form of the list. */
    public const BATCH_TEMPLATE = '#joomla-dialog-batch';

    /**
     * New (step 0 of the guided tour "create an event" points at it); Actions with Edit, Publish,
     * Unpublish, Put in the shop and Take out of the shop - the four states only for a user who
     * may change them (the tasks refuse anybody else) -, Batch and Delete with its question; Sync
     * Database and Clear Cache with the icons they have wherever they are linked; Options; Help,
     * the chapter "Manage Events" of the manual.
     *
     * @param bool   $canChange the user may change the state (core.edit.state)
     * @param string $helpUrl   the web address of the chapter of the manual
     */
    public static function list(bool $canChange, string $helpUrl): Toolbar
    {
        $actions = [Toolbar::button('edit', 'event.edit')];
        if ($canChange) {
            $actions[] = Toolbar::button('publish', 'events.publish', ['listCheck' => true]);
            $actions[] = Toolbar::button('unpublish', 'events.unpublish', ['listCheck' => true]);
            $actions[] = Toolbar::button('standard', 'events.cartable', ['label' => 'COM_EVENTGALLERY_EVENTS_ACTION_IN_SHOP', 'icon' => 'cart', 'listCheck' => true]);
            $actions[] = Toolbar::button('standard', 'events.notcartable', ['label' => 'COM_EVENTGALLERY_EVENTS_ACTION_NOT_IN_SHOP', 'icon' => 'cart', 'listCheck' => true]);
        }
        // the batch form of the list, shown in a dialog inside the form of the list, so its fields are posted with it
        $actions[] = Toolbar::button('batch', '', [
            'label' => 'JTOOLBAR_BATCH',
            'header' => 'COM_EVENTGALLERY_BATCH_OPTIONS',
            'target' => self::BATCH_TEMPLATE,
            'width' => '800px',
            'height' => 'fit-content',
            'listCheck' => true,
        ]);
        // the item of a menu without an icon of its own, as the list always showed it
        $actions[] = Toolbar::button('delete', 'events.delete', ['message' => 'COM_EVENTGALLERY_EVENT_CONFIRM_DELETION', 'icon' => '']);

        return (new Toolbar('COM_EVENTGALLERY_EVENTS'))
            ->add('new', 'event.add')
            ->addActions($actions)
            ->add('link', '', ['icon' => 'refresh', 'label' => 'COM_EVENTGALLERY_SUBMENU_SYNC_DATABASE', 'url' => 'index.php?option=com_eventgallery&view=sync'])
            ->add('link', '', ['icon' => 'trash', 'label' => 'COM_EVENTGALLERY_SUBMENU_CLEAR_CACHE', 'url' => 'index.php?option=com_eventgallery&view=cache'])
            ->add('options')
            ->add('help', '', ['url' => $helpUrl]);
    }

    /**
     * The form of an event: "Event: La Palma" or "New Event" (the guideline "Type: Name" of every
     * form); Save, Save & Close, Save as Copy and Close - Close last, never at the far right on its
     * own. A copy needs a folder of its own, and the folder of a saved S3 event cannot change, so an
     * S3 event and a new one have no Save as Copy. A saved event then has, after a gap, its pages:
     * Images (where the platform has the image list), Upload images (for a source which takes
     * uploads) and Reset Hits, which asks first and names the hits.
     *
     * @param bool   $isNew      the event is not saved yet
     * @param string $title      the title of a saved event (EventListData::title())
     * @param int    $id         the event
     * @param int    $source     the source the form starts with (a folder type id)
     * @param bool   $upload     the source of the event takes uploads
     * @param int    $hits       the hits of the event
     * @param bool   $imageList  the platform has the image list of an event
     */
    public static function form(bool $isNew, string $title, int $id, int $source, bool $upload, int $hits, bool $imageList = true): Toolbar
    {
        $toolbar = $isNew
            ? new Toolbar('COM_EVENTGALLERY_EVENT_TITLE_NEW')
            : new Toolbar('COM_EVENTGALLERY_EVENT_TITLE_EDIT', [$title]);

        $toolbar->add('apply', 'event.apply')->add('save', 'event.save');
        if (!$isNew && $source !== FolderType::S3) {
            $toolbar->add('save2copy', 'event.save2copy');
        }
        $toolbar->add('cancel', 'event.cancel', ['label' => 'JTOOLBAR_CLOSE']);

        if ($isNew) {
            return $toolbar;
        }

        // after a gap (events.css): the pages of the event and Reset Hits, which asks first
        if ($imageList) {
            $toolbar->add('link', '', ['icon' => 'images', 'label' => 'COM_EVENTGALLERY_EVENT_TOOLBAR_IMAGES', 'url' => 'index.php?option=com_eventgallery&view=files&folderid=' . $id]);
        }
        if ($upload) {
            $toolbar->add('link', '', ['icon' => 'upload', 'label' => 'COM_EVENTGALLERY_EVENT_TOOLBAR_UPLOAD', 'url' => 'index.php?option=com_eventgallery&view=upload&folderid=' . $id]);
        }

        return $toolbar->add('confirm', 'event.resethits', [
            'name' => 'reset-hits',
            'icon' => 'refresh',
            'label' => 'COM_EVENTGALLERY_BUTTON_RESET_EVENT_HITS',
            'message' => 'COM_EVENTGALLERY_BUTTON_RESET_EVENT_HITS_MESSAGE',
            'messageArgs' => [$hits],
        ]);
    }
}
