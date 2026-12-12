<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Administrator\Library\Gdpr;

use Svenbluege\Component\Eventgallery\Administrator\Library\Backend\Toolbar;

defined('ABSPATH') || exit;

/**
 * The toolbar of the page GDPR, as a definition the views hand to the platform
 * (Backend\Toolbar). See documentation_internal/concepts/gdpr.md.
 */
final class GdprToolbars
{
    /**
     * The title, Options and the help.
     *
     * @param string $helpUrl the chapter of the manual
     */
    public static function gdpr(string $helpUrl): Toolbar
    {
        return (new Toolbar('COM_EVENTGALLERY_GDPR', [], 'lock'))
            ->add('options')
            ->add('help', '', ['url' => $helpUrl]);
    }
}
