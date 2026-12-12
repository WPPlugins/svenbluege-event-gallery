<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Administrator\Library\Overview;

use Svenbluege\Component\Eventgallery\Administrator\Library\Backend\Toolbar;

defined('ABSPATH') || exit;

/**
 * The toolbar of the overview page, as a definition the views hand to the platform
 * (Backend\Toolbar). See documentation_internal/concepts/backend-overview.md.
 */
final class OverviewToolbars
{
    /**
     * The name of the component only - with version and build the title wraps over three lines
     * on a phone and runs into the header buttons on a desktop; the statistics card shows them -
     * and Options: the cards of the page are the navigation, and the menu leads everywhere else.
     *
     * @param string $title the language key of the name of the edition
     */
    public static function overview(string $title): Toolbar
    {
        return (new Toolbar($title, [], 'generic.png'))->add('options');
    }
}
