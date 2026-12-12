<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Administrator\Library\Downloadlog;

use Svenbluege\Component\Eventgallery\Administrator\Library\Backend\Toolbar;

defined('ABSPATH') || exit;

/**
 * The toolbar of the download log, as a definition the views hand to the platform
 * (Backend\Toolbar). See documentation_internal/concepts/download-log.md, "Export and Clear Log".
 */
final class DownloadlogToolbars
{
    /**
     * The list: Export, which posts the list form with its search and filters; Clear Log while
     * the log has entries, red, its question with the number of all entries; Options.
     *
     * @param int $total every entry of the log, whatever the filter
     */
    public static function list(int $total): Toolbar
    {
        $toolbar = (new Toolbar('COM_EVENTGALLERY_DOWNLOADLOG', [], 'download'))
            ->add('standard', 'downloadlog.export', ['icon' => 'download', 'label' => 'COM_EVENTGALLERY_DOWNLOADLOG_DOWNLOADBUTTON_ALT']);
        if ($total > 0) {
            $toolbar->add('confirm', 'downloadlog.truncate', ['icon' => 'trash', 'label' => 'COM_EVENTGALLERY_DOWNLOADLOG_TRUNCATE',
                'message' => 'COM_EVENTGALLERY_DOWNLOADLOG_TRUNCATE_CONFIRM', 'count' => $total, 'danger' => true]);
        }

        return $toolbar->add('options');
    }
}
