<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Form;

use Svenbluege\Component\Eventgallery\Site\Library\Common\Quoted;

defined('ABSPATH') || exit;

/**
 * The forms of the site through the engine, read from the XML files of a folder: by default the
 * folder `forms` next to the classes of the site (site/forms of the component).
 */
class SiteForms implements SiteFormsInterface
{
    /** @var string with a separator at the end */
    private $folder;

    public function __construct(?string $folder = null)
    {
        $folder = $folder ?? dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'forms';
        $this->folder = rtrim($folder, '/\\') . DIRECTORY_SEPARATOR;
    }

    public function form(string $name): object
    {
        $form = new Form('com_eventgallery.' . $name);
        if (preg_match('/^\w+$/', $name) !== 1 || !$form->loadFile($this->folder . $name . '.xml')) {
            throw new \RuntimeException('There is no form ' . json_encode($name, Quoted::FLAGS) . '.');
        }

        return $form;
    }
}
