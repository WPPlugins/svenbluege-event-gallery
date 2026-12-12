<?php

namespace Svenbluege\Component\Eventgallery\Site\Library\Configuration;

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('ABSPATH') || exit;

class Eventaccess extends Configuration
{
    /**
     * The text a photographer can put above the password field to tell their customers what to do,
     * for example where they got the password from. Empty by default, in which case the page falls
     * back to the generic description.
     *
     * @return string a localizable string, so it still has to go through Localizablestring
     */
    public function getInstructions() {
        return $this->get('eventaccess_instructions', '');
    }
}
