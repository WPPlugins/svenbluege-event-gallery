<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Administrator\Library\Salesstatistics;

use Svenbluege\Component\Eventgallery\Administrator\Library\Backend\Toolbar;
use Svenbluege\Component\Eventgallery\Site\Library\Container;

defined('ABSPATH') || exit;

/**
 * The toolbar of the sales statistics, as a definition the views hand to the platform
 * (Backend\Toolbar). See documentation_internal/concepts/sales-statistics.md, "The page".
 */
final class SalesStatisticsToolbars
{
    /** The page: the title with the icon chart, Options and the chapter of the manual. */
    public static function page(): Toolbar
    {
        return (new Toolbar('COM_EVENTGALLERY_SALESSTATISTICS', [], 'chart'))
            ->add('options')
            ->add('help', '', ['url' => Container::translator()->t('COM_EVENTGALLERY_HELP_URL') . '/sales-statistics']);
    }
}
