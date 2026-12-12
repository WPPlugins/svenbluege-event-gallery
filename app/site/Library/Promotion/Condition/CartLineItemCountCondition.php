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
 * Compares the number of distinct line items in the cart. In contrast to
 * CartItemCountCondition an item ordered three times counts as one.
 */
class CartLineItemCountCondition extends AbstractCondition
{
    const TYPE = 'cart.lineitemcount';

    /**
     * @param \Svenbluege\Component\Eventgallery\Site\Library\LineitemContainer $lineitemcontainer
     *
     * @return bool
     */
    public function matches($lineitemcontainer)
    {
        return $this->compare($lineitemcontainer->getLineItemsCount(), $this->getValue());
    }
}
