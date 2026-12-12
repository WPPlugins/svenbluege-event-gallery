<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Administrator\Library\Backend;

defined('ABSPATH') || exit;

/**
 * The toolbar of the upload screen, as a definition the views hand to the platform
 * (Backend\Toolbar). The title names the page and nothing else: the event is named by the card
 * right below it. See documentation_internal/concepts/upload-screen.md, "The page".
 */
final class UploadToolbar
{
    private const TITLE = 'COM_EVENTGALLERY_EVENT_UPLOAD_TITLE';

    /**
     * The other two pages of the event, in the order and with the words of the event form and
     * the image list (Images, Upload images, Edit event), then Close to the event list; the side
     * menu leads everywhere else. Joomla names the link to the event form edit-event and draws
     * it with the icon edit.
     */
    public static function of(int $folderId): Toolbar
    {
        return (new Toolbar(self::TITLE, [], 'upload'))
            ->add('link', '', ['icon' => 'images', 'label' => 'COM_EVENTGALLERY_EVENT_TOOLBAR_IMAGES', 'url' => 'index.php?option=com_eventgallery&view=files&folderid=' . $folderId])
            ->add('link', '', ['name' => 'edit-event', 'icon' => 'edit', 'label' => 'COM_EVENTGALLERY_EVENT_TOOLBAR_EDIT', 'url' => 'index.php?option=com_eventgallery&task=event.edit&id=' . $folderId])
            ->add('link', '', ['icon' => 'cancel', 'label' => 'JTOOLBAR_CLOSE', 'url' => 'index.php?option=com_eventgallery&view=events']);
    }
}
