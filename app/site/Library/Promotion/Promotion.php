<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Promotion;

use Svenbluege\Component\Eventgallery\Site\Library\Common\Money;
use Svenbluege\Component\Eventgallery\Site\Library\LineitemContainer;
use Svenbluege\Component\Eventgallery\Site\Library\Methods\AbstractMethod;
use Svenbluege\Component\Eventgallery\Site\Library\Promotion\Condition\ConditionGroup;
use Svenbluege\Component\Eventgallery\Site\Library\Promotion\Discount\DiscountInterface;
use Svenbluege\Component\Eventgallery\Site\Library\ServiceLineitem;

defined('ABSPATH') || exit;

/**
 * A promotion reduces the price of a cart, either automatically or after the
 * customer entered a promotion code.
 *
 * It is modelled as a method - like shipping, payment and surcharge - so it ends
 * up as a service line item with a negative price. That way the discount is
 * copied into the order, shows up in the order mails and is part of the tax
 * calculation without any special casing.
 *
 * Whether a promotion applies is decided by its condition rules, how much it
 * reduces by its discount rules. Both are stored as JSON.
 */
class Promotion extends AbstractMethod
{
    protected $_methodtable = 'Promotion';

    /**
     * @var ConditionGroup
     */
    protected $_conditions = null;

    /**
     * @var DiscountInterface[]
     */
    protected $_discounts = null;

    /**
     * The discount that is actually charged. The PromotionManager sets this
     * because only it knows about stacking and about the cap that keeps the
     * cart total from going negative.
     *
     * @var DiscountResult|null
     */
    protected $_calculatedDiscount = null;

    /**
     * The codes which unlock this promotion. An empty list marks a promotion
     * which applies automatically.
     *
     * @var PromotionCode[]
     */
    protected $_codes = array();

    /**
     * The code the customer entered to unlock this promotion. Kept for the
     * redemption log and for the per code limits.
     *
     * @var PromotionCode|null
     */
    protected $_redeemedCode = null;

    public function getTypeCode()
    {
        return ServiceLineitem::TYPE_PROMOTION;
    }

    static public function getClassName()
    {
        return "Promotion";
    }

    /**
     * The codes which unlock this promotion. Filled by the factory.
     *
     * @param PromotionCode[] $codes
     */
    public function setCodes($codes)
    {
        $this->_codes = $codes == null ? array() : $codes;
    }

    /**
     * All codes of this promotion, including the unpublished ones.
     *
     * @return PromotionCode[]
     */
    public function getCodes()
    {
        return $this->_codes;
    }

    /**
     * Looks up one of the codes of this promotion. The comparison is case
     * insensitive so a customer typing SUMMER25 finds the code stored as
     * summer25.
     *
     * @param string $code
     *
     * @return PromotionCode|null
     */
    public function findCode($code)
    {
        $code = trim((string)$code);

        if ($code === '') {
            return null;
        }

        foreach ($this->_codes as $promotionCode) {
            if (strcasecmp($promotionCode->getCode(), $code) == 0) {
                return $promotionCode;
            }
        }

        return null;
    }

    /**
     * True if this promotion applies without the customer entering a code.
     *
     * @return bool
     */
    public function isAutomatic()
    {
        return count($this->_codes) == 0;
    }

    /**
     * Promotions are applied in this order and a promotion with a higher
     * priority wins when an exclusive one is in play.
     *
     * @return int
     */
    public function getPriority()
    {
        return (int)$this->_object->priority;
    }

    /**
     * An exclusive promotion does not stack. If it applies, no other promotion
     * is used.
     *
     * @return bool
     */
    public function isExclusive()
    {
        return $this->_object->exclusive == 1;
    }

    /**
     * @return string|null
     */
    public function getValidFrom()
    {
        return $this->_object->validfrom;
    }

    /**
     * @return string|null
     */
    public function getValidTo()
    {
        return $this->_object->validto;
    }

    /**
     * Checks the validity period. An empty date means the period is open ended
     * in that direction.
     *
     * @param int|null $timestamp the moment to check, defaults to now
     *
     * @return bool
     */
    public function isWithinValidityPeriod($timestamp = null)
    {
        if ($timestamp === null) {
            $timestamp = time();
        }

        $from = $this->getValidFrom();
        if ($from != null && $from != '0000-00-00 00:00:00') {
            $fromTimestamp = strtotime($from);
            if ($fromTimestamp !== false && $timestamp < $fromTimestamp) {
                return false;
            }
        }

        $to = $this->getValidTo();
        if ($to != null && $to != '0000-00-00 00:00:00') {
            $toTimestamp = strtotime($to);
            if ($toTimestamp !== false && $timestamp > $toTimestamp) {
                return false;
            }
        }

        return true;
    }

    /**
     * The overall cap across every code of this promotion. Zero means unlimited.
     *
     * The per code limits live on the PromotionCode. This one is the budget of
     * the whole campaign and the only limit an automatic promotion can have.
     *
     * @return int
     */
    public function getMaxRedemptions()
    {
        return (int)$this->_object->maxredemptions;
    }

    /**
     * The overall cap per customer across every code of this promotion. Zero
     * means unlimited.
     *
     * @return int
     */
    public function getMaxRedemptionsPerUser()
    {
        return (int)$this->_object->maxredemptionsperuser;
    }

    /**
     * @return int
     */
    public function getRedemptionCount()
    {
        return (int)$this->_object->redemptioncount;
    }

    /**
     * @return bool
     */
    public function hasRedemptionsLeft()
    {
        if ($this->getMaxRedemptions() <= 0) {
            return true;
        }

        return $this->getRedemptionCount() < $this->getMaxRedemptions();
    }

    /**
     * The parsed condition tree of this promotion.
     *
     * @return ConditionGroup
     */
    public function getConditions()
    {
        if ($this->_conditions == null) {
            $operator = $this->_object->conditionoperator;
            if (trim((string)$operator) === '') {
                $operator = ConditionGroup::OPERATOR_AND;
            }

            $this->_conditions = ConditionFactory::createFromJson($this->_object->conditions, $operator);
        }

        return $this->_conditions;
    }

    /**
     * The parsed discount rules of this promotion.
     *
     * @return DiscountInterface[]
     */
    public function getDiscounts()
    {
        if ($this->_discounts == null) {
            $this->_discounts = DiscountFactory::createFromJson($this->_object->discounts);
        }

        return $this->_discounts;
    }

    /**
     * Returns if the condition rules of this promotion are fulfilled by the
     * given cart. This deliberately covers the conditions only. Publishing
     * state, validity period, redemption limits and the promotion code are
     * checked by the PromotionManager because those are not properties of the
     * cart.
     *
     * @param LineitemContainer $cart
     *
     * @return bool
     */
    public function isEligible($cart)
    {
        if ($cart == null) {
            return false;
        }

        return $this->getConditions()->matches($cart);
    }

    /**
     * Runs all discount rules of this promotion and sums them up. The result is
     * the uncapped discount, so it may well be larger than the cart total.
     *
     * @param LineitemContainer $lineitemcontainer
     *
     * @return DiscountResult
     */
    public function calculateDiscount($lineitemcontainer)
    {
        $result = new DiscountResult();

        foreach ($this->getDiscounts() as $discount) {
            $result->add($discount->calculate($lineitemcontainer));
        }

        return $result;
    }

    /**
     * Records the discount that is actually charged for this promotion.
     *
     * @param DiscountResult $result
     */
    public function setCalculatedDiscount($result)
    {
        $this->_calculatedDiscount = $result;
    }

    /**
     * @return DiscountResult|null
     */
    public function getCalculatedDiscount()
    {
        return $this->_calculatedDiscount;
    }

    /**
     * The code the customer used to unlock this promotion.
     *
     * @param PromotionCode|null $code
     */
    public function setRedeemedCode($code)
    {
        $this->_redeemedCode = $code;
    }

    /**
     * The code the customer used to unlock this promotion, or null for an
     * automatic promotion.
     *
     * @return PromotionCode|null
     */
    public function getRedeemedCode()
    {
        return $this->_redeemedCode;
    }

    /**
     * The plain code the customer used, for display and for the redemption log.
     *
     * @return string|null
     */
    public function getRedeemedCodeString()
    {
        return $this->_redeemedCode === null ? null : $this->_redeemedCode->getCode();
    }

    /**
     * The price of a promotion is the discount as a negative amount, which is
     * what makes it reduce the total of the cart.
     *
     * When the PromotionManager already calculated this promotion its capped
     * result is used, otherwise the rules are evaluated on the spot.
     *
     * @param LineitemContainer $lineitemcontainer
     *
     * @return Money
     */
    public function getPrice($lineitemcontainer = null)
    {
        $result = $this->_calculatedDiscount;

        if ($result == null && $lineitemcontainer != null) {
            $result = $this->calculateDiscount($lineitemcontainer);
            $this->_calculatedDiscount = $result;
        }

        if ($result == null) {
            return new Money(0, $this->_object->currency);
        }

        return new Money(-1 * $result->getAmount(), $this->_object->currency);
    }

    /**
     * The tax rate of a promotion is never configured. It is always derived from
     * the discounted line items so a discount spread over items with different
     * tax rates still reduces the VAT correctly.
     *
     * The value is available once the discount has been calculated. Both
     * ServiceLineitemFactory::createLineitem() and ServiceLineitem::recalculate()
     * ask for the price before they ask for the tax rate, so the derived rate is
     * in place when the service line item is written.
     *
     * @return float
     */
    public function getTaxrate()
    {
        if ($this->_calculatedDiscount != null) {
            return $this->_calculatedDiscount->getTaxrate();
        }

        // No discount was calculated, so there is nothing to derive a rate from
        // and nothing to tax either.
        return 0.0;
    }
}
