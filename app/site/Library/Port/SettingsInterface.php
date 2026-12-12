<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Port;

use Svenbluege\Eventgallery\Vendor\Joomla\Registry\Registry;

defined('ABSPATH') || exit;

/**
 * Where the platform keeps the options of Event Gallery: what a site owner set once for the
 * whole site.
 *
 * On Joomla these are the options of the component (Platform\Joomla\JoomlaSettings); on
 * WordPress an option of the site. The application does not ask this port for a single
 * option - Configuration\Main does that, with the defaults and the names the options have,
 * and with what a menu item or a module sets on top. Main is built from what this port
 * hands out.
 */
interface SettingsInterface
{
    /**
     * @return Registry the options as they are stored; an option which was never saved is
     *                  not in it. A copy: changing it changes nothing on the site.
     */
    public function all(): Registry;

    /**
     * Stores these options as the options of the site - all of them, in place of what was
     * stored; a key which is not in them is gone. What the application derived from the old
     * options is forgotten with them (Configuration\Main). The one writer is the import of the
     * data of another site (concepts/transfer.md), which merges before it calls.
     *
     * @param array<string, mixed> $options
     */
    public function replace(array $options): void;
}
