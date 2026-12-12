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
 * Stands in for a payment method whose working class no longer exists,
 * e.g. after its plugin was removed from the package.
 *
 * Orders keep a reference to the method they were paid with, and the order
 * pages in the backend and the frontend ask that method for its name and
 * its texts. Without a stand-in those pages would break for every order
 * ever paid with the removed method. The stand-in answers with the name
 * stored in the database, is never eligible and never published, so it
 * cannot be picked for a new order.
 */
class UnavailablePaymentMethod extends PaymentMethod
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
        return "Unavailable payment method";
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

    public function processOnPaymentSave($lineitemcontainer, $input)
    {
        return false;
    }

    public function verfiyPaymentMethodServiceLineItem($lineitemcontainer)
    {
        return false;
    }
}
