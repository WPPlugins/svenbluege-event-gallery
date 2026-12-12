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
 * Reduces the price by a fixed amount, for example a 50 EUR voucher.
 *
 * The amount is given in the currency configured for the shop. Without an image
 * type filter it comes off the whole cart, with a filter only the matching line
 * items are reduced. The discount is never larger than the items it applies to.
 */
class FixedDiscount extends AbstractDiscount
{
    const TYPE = 'cart.fixed';

    /**
     * The same implementation, but presented as its own option in the admin
     * form so the image type filter is the obvious thing to fill in.
     */
    const TYPE_IMAGETYPE = 'imagetype.fixed';

    /**
     * @param \Svenbluege\Component\Eventgallery\Site\Library\LineitemContainer $lineitemcontainer
     *
     * @return DiscountResult
     */
    public function calculate($lineitemcontainer)
    {
        $amount = (float)$this->get('amount', $this->get('value', 0));

        if ($amount <= 0) {
            return new DiscountResult();
        }

        $lineitems = $this->getBaseLineitems($lineitemcontainer);

        // distribute() already caps the amount at what the line items are worth.
        return $this->distribute($amount, $lineitems);
    }
}
