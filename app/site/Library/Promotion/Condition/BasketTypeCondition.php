<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Promotion\Condition;

defined('ABSPATH') || exit;

/**
 * Restricts a promotion to digital, physical or mixed carts.
 */
class BasketTypeCondition extends AbstractCondition
{
    const TYPE = 'cart.baskettype';

    /**
     * @param \Svenbluege\Component\Eventgallery\Site\Library\LineitemContainer $lineitemcontainer
     *
     * @return bool
     */
    public function matches($lineitemcontainer)
    {
        $expected = $this->toArray($this->get('baskettype', $this->get('value')));

        if (count($expected) == 0) {
            return false;
        }

        $expected = array_map('strtoupper', $expected);

        return in_array(strtoupper($lineitemcontainer->getType()), $expected);
    }
}
