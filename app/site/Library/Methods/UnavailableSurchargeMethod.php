<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Methods;

use Svenbluege\Component\Eventgallery\Site\Library\Database\Localizablestring;

defined('ABSPATH') || exit;

/**
 * Stands in for a surcharge whose working class no longer exists.
 * See UnavailablePaymentMethod for the reasoning.
 */
class UnavailableSurchargeMethod extends SurchargeMethod
{
    /** @noinspection PhpMissingParentConstructorInspection */
    public function __construct($item)
    {
        $this->_object = $item;
        $this->_object_id = $item->id;
        $this->_ls_displayname = new Localizablestring($this->_object->displayname);
        $this->_ls_description = new Localizablestring($this->_object->description);
    }

    static public function getClassName()
    {
        return "Unavailable surcharge";
    }

    public function isEligible($cart)
    {
        return false;
    }

    public function isPublished()
    {
        return false;
    }

    public function isDefault()
    {
        return false;
    }

    protected function _loadMethodData()
    {
    }
}
