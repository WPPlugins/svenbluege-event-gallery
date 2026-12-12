<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Administrator\Library\Report;

use Svenbluege\Component\Eventgallery\Administrator\Library\Backend\Toolbar;

defined('ABSPATH') || exit;

/**
 * The toolbar of the image reports, as a definition the views hand to the platform
 * (Backend\Toolbar). See documentation_internal/concepts/image-reports.md, "The list".
 */
final class ImageReportToolbars
{
    /**
     * The list: Delete with its question (the images stay), Options. No New - reports come only
     * from visitors.
     */
    public static function list(): Toolbar
    {
        return (new Toolbar('COM_EVENTGALLERY_MESSAGES', [], 'flag'))
            ->add('delete', 'messages.delete', ['message' => 'COM_EVENTGALLERY_MESSAGES_DELETE_CONFIRM', 'listCheck' => true])
            ->add('options');
    }
}
