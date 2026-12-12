<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Administrator\Library\File;

use Svenbluege\Component\Eventgallery\Administrator\Library\Backend\Toolbar;
use Svenbluege\Component\Eventgallery\Administrator\Library\Event\EventListData;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\Folder;

defined('ABSPATH') || exit;

/**
 * The toolbars of the image list of an event and of the image form, as definitions the view hands
 * to the platform (Backend\Toolbar). See documentation_internal/concepts/image-screens.md, "The
 * page" and "The image form".
 */
final class FileToolbars
{
    /**
     * "Images of La Palma" (the title of the event, else its folder). Actions for the checked
     * images, each with its words: Publish, Unpublish, Make main image, Remove main image, Show in
     * the image list, Hide from the image list - these six only for a user who may change the
     * state of images which can be changed here, whom the tasks accept -, Delete images and Delete
     * thumbnails, both asking first, each only where the source supports it. Then, after a gap,
     * Upload images (a source which takes uploads), Edit event, Close (the event list), Options and
     * Help, the part "Manage Images" of the chapter "Manage Events" of the manual.
     *
     * @param bool   $canEdit   the images can be changed here (not Flickr)
     * @param bool   $canChange the user may change the state (core.edit.state)
     * @param string $helpUrl   the web address of the chapter of the manual
     */
    public static function list(Folder $folder, bool $canEdit, bool $canChange, string $helpUrl): Toolbar
    {
        $id = (int)$folder->getId();
        $toolbar = new Toolbar('COM_EVENTGALLERY_FILES_TITLE', [EventListData::title($folder, (string)$folder->getFolderName())], 'images');

        $states = $canEdit && $canChange;
        $actions = [];
        if ($states) {
            $actions[] = Toolbar::button('publish', 'files.publish', ['listCheck' => true]);
            $actions[] = Toolbar::button('unpublish', 'files.unpublish', ['listCheck' => true]);
            $actions[] = Toolbar::button('standard', 'files.ismainimage', ['name' => 'mainimage', 'label' => 'COM_EVENTGALLERY_FILES_ACTION_MAINIMAGE', 'icon' => 'star', 'listCheck' => true]);
            $actions[] = Toolbar::button('standard', 'files.isnotmainimage', ['name' => 'notmainimage', 'label' => 'COM_EVENTGALLERY_FILES_ACTION_NOT_MAINIMAGE', 'icon' => 'star-empty', 'listCheck' => true]);
            $actions[] = Toolbar::button('standard', 'files.isnotmainimageonly', ['name' => 'showinlist', 'label' => 'COM_EVENTGALLERY_FILES_ACTION_SHOW_IN_LIST', 'icon' => 'eye', 'listCheck' => true]);
            $actions[] = Toolbar::button('standard', 'files.ismainimageonly', ['name' => 'hidefromlist', 'label' => 'COM_EVENTGALLERY_FILES_ACTION_HIDE_FROM_LIST', 'icon' => 'eye-slash', 'listCheck' => true]);
        }
        if ($folder->supportsFileDeletion()) {
            $actions[] = Toolbar::button('delete', 'files.delete', ['label' => 'COM_EVENTGALLERY_EVENT_DELETE_IMAGES', 'message' => 'COM_EVENTGALLERY_EVENT_IMAGE_ACTION_DELETE_ALERT', 'listCheck' => true]);
        }
        if ($folder->supportsThumbnailDeletion()) {
            $actions[] = Toolbar::button('confirm', 'files.deleteThumbnails', [
                'name' => 'deletethumbnails',
                'icon' => 'images',
                'label' => 'COM_EVENTGALLERY_EVENT_DELETE_THUMBNAILS',
                'message' => 'COM_EVENTGALLERY_EVENT_DELETE_THUMBNAILS_ALERT',
                'listCheck' => true,
            ]);
        }
        if ($actions !== []) {
            $toolbar->addActions($actions);
        }

        // after a gap (files.css): the pages of the event and Close
        if ($folder->supportsFileUpload()) {
            $toolbar->add('link', '', ['icon' => 'upload', 'label' => 'COM_EVENTGALLERY_EVENT_TOOLBAR_UPLOAD', 'url' => 'index.php?option=com_eventgallery&view=upload&folderid=' . $id]);
        }

        return $toolbar
            ->add('link', '', ['name' => 'edit-event', 'icon' => 'edit', 'label' => 'COM_EVENTGALLERY_EVENT_TOOLBAR_EDIT', 'url' => 'index.php?option=com_eventgallery&task=event.edit&id=' . $id])
            ->add('link', '', ['icon' => 'cancel', 'label' => 'JTOOLBAR_CLOSE', 'url' => 'index.php?option=com_eventgallery&view=events'])
            ->add('options')
            ->add('help', '', ['url' => $helpUrl]);
    }

    /**
     * "Image: IMG_0001.jpg" (the guideline "Type: Name" of every form); Save, Save & Close and
     * Close - no Save as Copy: a copy would need a file of its own.
     */
    public static function form(string $fileName): Toolbar
    {
        return (new Toolbar('COM_EVENTGALLERY_FILE_TITLE_EDIT', [$fileName]))
            ->add('apply', 'file.apply')
            ->add('save', 'file.save')
            ->add('cancel', 'file.cancel', ['label' => 'JTOOLBAR_CLOSE']);
    }
}
