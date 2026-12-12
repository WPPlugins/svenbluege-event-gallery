<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Factory;
defined('ABSPATH') || exit;

/**
 * @extends AbstractFactory<SurchargeMethodFactory>
 */
class SurchargeMethodFactory extends MethodFactory
{
    /**
     * name of the sql table like #__foobar
     */
    protected $_methodtablename = '#__eventgallery_surcharge';

    /**
     * A row of the table is a SurchargeMethod.
     */
    protected $_methodclass = \Svenbluege\Component\Eventgallery\Site\Library\Methods\SurchargeMethod::class;

    protected function createUnavailableMethod($item)
    {
        return new \Svenbluege\Component\Eventgallery\Site\Library\Methods\UnavailableSurchargeMethod($item);
    }

}
