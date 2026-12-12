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
 * Reduces the price by a percentage, for example a 20% discount.
 *
 * Without an image type filter the percentage is taken from the whole cart.
 * With a filter only the matching line items are reduced, which turns the same
 * rule into "20% off all downloads". An optional maxdiscount caps the result.
 */
class PercentDiscount extends AbstractDiscount
{
    const TYPE = 'cart.percent';

    /**
     * The same implementation, but presented as its own option in the admin
     * form so the image type filter is the obvious thing to fill in.
     */
    const TYPE_IMAGETYPE = 'imagetype.percent';

    /**
     * @param \Svenbluege\Component\Eventgallery\Site\Library\LineitemContainer $lineitemcontainer
     *
     * @return DiscountResult
     */
    public function calculate($lineitemcontainer)
    {
        $percent = (float)$this->get('percent', $this->get('value', 0));

        if ($percent <= 0) {
            return new DiscountResult();
        }

        // a promotion must not turn into a surcharge.
        if ($percent > 100) {
            $percent = 100;
        }

        $lineitems = $this->getBaseLineitems($lineitemcontainer);
        $amount = $this->getBaseAmount($lineitems) * $percent / 100;
        $amount = $this->applyMaxDiscount($amount);

        return $this->distribute($amount, $lineitems);
    }
}
