<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Plugin\EventgalleryShipping\Standard\Workingclass;

use Svenbluege\Component\Eventgallery\Site\Library\Enum\BasketType;
use Svenbluege\Component\Eventgallery\Site\Library\LineitemContainer;
use Svenbluege\Component\Eventgallery\Site\Library\Methods\ShippingMethod;

defined('ABSPATH') || exit;

class Standard extends ShippingMethod
{
    public function getSupportedBasketTypes() {
        return [BasketType::TYPE_PHYSICAL, BasketType::TYPE_MIXED];
    }

    static public  function getClassName() {
        return "Shipping: Standard Ground";
    }
}
