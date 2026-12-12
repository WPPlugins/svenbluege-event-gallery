<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Administrator\Library\SystemCheck;

use Svenbluege\Component\Eventgallery\Administrator\Library\Backend\Toolbar;

defined('ABSPATH') || exit;

/**
 * The toolbar of the system check, as a definition the views hand to the platform
 * (Backend\Toolbar). See documentation_internal/concepts/system-check.md.
 */
final class SystemCheckToolbars
{
    /**
     * The fixes the page offers - each asks before it runs -, "Copy for support", which copies the
     * hidden text at the end of the page and is described by the line under the toolbar, Options
     * and the help.
     *
     * @param string|null $fixVersion the database version "Fix Database Version" records; null:
     *                                the fix is not offered
     * @param bool        $fixPackage "Restore Package Registration" is offered
     * @param string      $helpUrl    the chapter of the manual
     */
    public static function systemCheck(?string $fixVersion, bool $fixPackage, string $helpUrl): Toolbar
    {
        $toolbar = new Toolbar('COM_EVENTGALLERY_SYSTEMCHECK', [], 'health');
        if ($fixVersion !== null) {
            $toolbar->add('confirm', 'systemcheck.fixdbversion', ['icon' => 'database', 'label' => 'COM_EVENTGALLERY_SYSTEMCHECK_FIX_DB_VERSION',
                'message' => 'COM_EVENTGALLERY_SYSTEMCHECK_FIX_DB_VERSION_CONFIRM', 'messageArgs' => [$fixVersion]]);
        }
        if ($fixPackage) {
            $toolbar->add('confirm', 'systemcheck.fixpackage', ['icon' => 'box-add', 'label' => 'COM_EVENTGALLERY_SYSTEMCHECK_FIX_EXTENDED_PACKAGE',
                'message' => 'COM_EVENTGALLERY_SYSTEMCHECK_FIX_EXTENDED_PACKAGE_CONFIRM']);
        }

        return $toolbar
            ->add('copy', '', ['name' => 'support', 'id' => 'eg-systemcheck-copy', 'target' => 'eg-systemcheck-support',
                'describedby' => 'eg-systemcheck-copy-note', 'icon' => 'copy', 'label' => 'COM_EVENTGALLERY_SYSTEMCHECK_COPY',
                'done' => 'COM_EVENTGALLERY_SYSTEMCHECK_COPIED'])
            ->add('options')
            ->add('help', '', ['url' => $helpUrl]);
    }
}
