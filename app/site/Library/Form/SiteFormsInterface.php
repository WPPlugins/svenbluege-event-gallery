<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Form;

defined('ABSPATH') || exit;

/**
 * Where the forms of the site come from: a source the shell hands in. The default is the engine
 * over the XML files (SiteForms); Joomla hands in its own Form (architecture/form-engine.md).
 */
interface SiteFormsInterface
{
    /**
     * @param string $name the name of the XML file in site/forms, without .xml (`userdata`,
     *                     `billingaddress` ...)
     *
     * @return object a form without data, which answers what Joomla's Form answers
     *                (Form\Form, or Joomla's Form)
     */
    public function form(string $name): object;
}
