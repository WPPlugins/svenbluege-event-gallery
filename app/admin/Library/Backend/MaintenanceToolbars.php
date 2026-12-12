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
 * The toolbars of the three maintenance screens, as definitions the views hand to the platform
 * (Backend\Toolbar): the title and the link to the sibling screen, with the icon and the name
 * the overview gives that tool. Sync Database and the Thumbnail Creator point at each other,
 * because neither is in the menu; Clear Cache points at the Thumbnail Creator, which creates the
 * thumbnails of a cleared image cache again. See documentation_internal/concepts/
 * maintenance-screens.md, "Getting out again".
 */
final class MaintenanceToolbars
{
    private const SYNC = 'index.php?option=com_eventgallery&view=sync';

    private const THUMBNAILS = 'index.php?option=com_eventgallery&view=thumbnailgenerator';

    /** Sync Database, with the link to the Thumbnail Creator. */
    public static function sync(): Toolbar
    {
        return (new Toolbar('COM_EVENTGALLERY_SUBMENU_SYNC_DATABASE'))
            ->add('link', '', ['icon' => 'wrench', 'label' => 'COM_EVENTGALLERY_SUBMENU_THUMBNAILGENERATOR', 'url' => self::THUMBNAILS]);
    }

    /** The Thumbnail Creator, with the link to Sync Database. */
    public static function thumbnailgenerator(): Toolbar
    {
        return (new Toolbar('COM_EVENTGALLERY_SUBMENU_THUMBNAILGENERATOR'))
            ->add('link', '', ['icon' => 'refresh', 'label' => 'COM_EVENTGALLERY_SUBMENU_SYNC_DATABASE', 'url' => self::SYNC]);
    }

    /** Clear Cache, with the link to the Thumbnail Creator. */
    public static function cache(): Toolbar
    {
        return (new Toolbar('COM_EVENTGALLERY_SUBMENU_CLEAR_CACHE'))
            ->add('link', '', ['icon' => 'wrench', 'label' => 'COM_EVENTGALLERY_SUBMENU_THUMBNAILGENERATOR', 'url' => self::THUMBNAILS]);
    }
}
