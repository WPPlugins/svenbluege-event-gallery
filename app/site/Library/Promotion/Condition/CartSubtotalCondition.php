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
 * Compares the subtotal of the cart against a fixed amount. This is the
 * "cart value is higher than 50 EUR" condition.
 */
class CartSubtotalCondition extends AbstractCondition
{
    const TYPE = 'cart.subtotal';

    /**
     * @param \Svenbluege\Component\Eventgallery\Site\Library\LineitemContainer $lineitemcontainer
     *
     * @return bool
     */
    public function matches($lineitemcontainer)
    {
        return $this->compare($lineitemcontainer->getSubTotal()->getAmount(), $this->getValue());
    }
}
