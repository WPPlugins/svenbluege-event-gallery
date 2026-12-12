<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Methods;
use Svenbluege\Component\Eventgallery\Site\Library\ServiceLineitem;

defined('ABSPATH') || exit;

abstract class SurchargeMethod extends AbstractMethod
{

    protected $_methodtable = 'Surcharge';

    public function getTypeCode() {
        return ServiceLineitem::TYPE_SURCHARGE;
    }

}
