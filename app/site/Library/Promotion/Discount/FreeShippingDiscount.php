<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Promotion\Discount;

use Svenbluege\Component\Eventgallery\Site\Library\Promotion\DiscountResult;

defined('ABSPATH') || exit;

/**
 * Compensates the shipping costs of the cart.
 *
 * The shipping line item itself stays untouched so the customer still sees which
 * shipping method was chosen and what it normally costs. The promotion simply
 * cancels it out, using the tax rate of the shipping method so the VAT stays
 * correct.
 *
 * This is why promotions are calculated after the shipping costs in
 * CartManager::calculateCart().
 */
class FreeShippingDiscount extends AbstractDiscount
{
    const TYPE = 'shipping.free';

    /**
     * @param \Svenbluege\Component\Eventgallery\Site\Library\LineitemContainer $lineitemcontainer
     *
     * @return DiscountResult
     */
    public function calculate($lineitemcontainer)
    {
        $shipping = $lineitemcontainer->getShippingMethodServiceLineItem();

        if ($shipping == null) {
            return new DiscountResult();
        }

        $amount = $shipping->getPrice()->getAmount();

        if ($amount <= 0) {
            return new DiscountResult();
        }

        return DiscountResult::fromTaxrate($amount, $shipping->getTaxrate());
    }
}
