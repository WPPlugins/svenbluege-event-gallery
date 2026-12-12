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
 * Compares the total number of ordered items - the sum of all quantities -
 * against a fixed number.
 */
class CartItemCountCondition extends AbstractCondition
{
    const TYPE = 'cart.itemcount';

    /**
     * @param \Svenbluege\Component\Eventgallery\Site\Library\LineitemContainer $lineitemcontainer
     *
     * @return bool
     */
    public function matches($lineitemcontainer)
    {
        return $this->compare($lineitemcontainer->getLineItemsTotalCount(), $this->getValue());
    }
}
