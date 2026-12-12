<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Promotion;

defined('ABSPATH') || exit;

/**
 * The outcome of one or more discount rules.
 *
 * A discount reduces line items which may carry different tax rates, so the
 * tax share of the discount is tracked alongside the amount. From those two
 * numbers a single blended tax rate can be derived, which is what the service
 * line item of the promotion needs in order to keep the VAT of the order
 * correct.
 *
 * The amount is kept as a positive magnitude. Turning it into a negative price
 * is the job of the caller which writes the service line item.
 */
class DiscountResult
{
    /**
     * The magnitude of the discount, always positive.
     *
     * @var float
     */
    protected $_amount = 0.0;

    /**
     * The tax share contained in the discounted amount.
     *
     * @var float
     */
    protected $_tax = 0.0;

    /**
     * @param float $amount
     * @param float $tax
     */
    public function __construct($amount = 0.0, $tax = 0.0)
    {
        $this->_amount = (float)$amount;
        $this->_tax = (float)$tax;
    }

    /**
     * Builds a result from an amount and the tax rate that applies to all of it.
     *
     * @param float $amount
     * @param float $taxrate
     *
     * @return DiscountResult
     */
    public static function fromTaxrate($amount, $taxrate)
    {
        $amount = (float)$amount;
        $taxrate = (float)$taxrate;

        // Prices in Event Gallery include tax, so the tax share of an amount is
        // amount / (100 + rate) * rate. This mirrors Lineitem::getTax().
        $tax = 0.0;
        if ($taxrate != 0 && (100 + $taxrate) != 0) {
            $tax = $amount / (100 + $taxrate) * $taxrate;
        }

        return new DiscountResult($amount, $tax);
    }

    /**
     * @return float
     */
    public function getAmount()
    {
        return $this->_amount;
    }

    /**
     * @return float
     */
    public function getTax()
    {
        return $this->_tax;
    }

    /**
     * The single tax rate that reproduces the tracked tax share for the tracked
     * amount. Derived from tax = amount / (100 + rate) * rate, solved for rate.
     *
     * @return float
     */
    public function getTaxrate()
    {
        if ($this->_amount == 0.0 || $this->_tax == 0.0) {
            return 0.0;
        }

        $denominator = $this->_amount - $this->_tax;

        if ($denominator == 0.0) {
            return 0.0;
        }

        return 100 * $this->_tax / $denominator;
    }

    /**
     * @return bool
     */
    public function isEmpty()
    {
        return $this->_amount == 0.0;
    }

    /**
     * Merges another result into this one. Used to sum up the individual
     * discount rules of a single promotion.
     *
     * @param DiscountResult $other
     *
     * @return DiscountResult this instance
     */
    public function add($other)
    {
        if ($other == null) {
            return $this;
        }

        $this->_amount += $other->getAmount();
        $this->_tax += $other->getTax();

        return $this;
    }

    /**
     * Returns a copy scaled by the given factor. Needed when the discount has
     * to be capped, for example because it would exceed the cart total. The
     * tax share is scaled along so the blended rate stays the same.
     *
     * @param float $factor
     *
     * @return DiscountResult
     */
    public function scale($factor)
    {
        $factor = (float)$factor;

        return new DiscountResult($this->_amount * $factor, $this->_tax * $factor);
    }
}
