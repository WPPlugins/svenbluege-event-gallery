<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Promotion\Discount;

use Svenbluege\Component\Eventgallery\Site\Library\ImageLineitem;
use Svenbluege\Component\Eventgallery\Site\Library\LineitemContainer;
use Svenbluege\Component\Eventgallery\Site\Library\Promotion\DiscountResult;
use Svenbluege\Component\Eventgallery\Site\Library\Promotion\RuleDefinitionTrait;

defined('ABSPATH') || exit;

/**
 * Base class for the discount rules working on image line items.
 *
 * A discount always has a base: the line items it is allowed to reduce. Without
 * an image type filter the base is the whole cart, with a filter it is only the
 * matching line items. That is what makes "20% off everything" and "20% off all
 * downloads" the same piece of code.
 */
abstract class AbstractDiscount implements DiscountInterface
{
    use RuleDefinitionTrait;

    /**
     * Returns the line items this discount may reduce.
     *
     * @param LineitemContainer $lineitemcontainer
     *
     * @return ImageLineitem[]
     */
    protected function getBaseLineitems($lineitemcontainer)
    {
        $imagetypeids = $this->toArray($this->get('imagetypeid', $this->get('imagetypeids')));
        $groupids = $this->toArray($this->get('imagetypegroupid', $this->get('imagetypegroupids')));

        // no filter at all means the discount applies to the whole cart.
        if (count($imagetypeids) == 0 && count($groupids) == 0) {
            return $lineitemcontainer->getLineItems();
        }

        $result = array();

        /** @var ImageLineitem $lineitem */
        foreach ($lineitemcontainer->getLineItems() as $lineitem) {
            $imagetype = $lineitem->getImageType();
            if ($imagetype == null) {
                continue;
            }

            if (count($imagetypeids) > 0 && in_array((string)$imagetype->getId(), $imagetypeids)) {
                $result[] = $lineitem;
                continue;
            }

            if (count($groupids) > 0) {
                $group = $imagetype->getImageTypeGroup();
                if ($group != null && in_array((string)$group->getId(), $groupids)) {
                    $result[] = $lineitem;
                }
            }
        }

        return $result;
    }

    /**
     * The summed up price of the discountable line items.
     *
     * @param ImageLineitem[] $lineitems
     *
     * @return float
     */
    protected function getBaseAmount($lineitems)
    {
        $amount = 0.0;

        foreach ($lineitems as $lineitem) {
            $amount += $lineitem->getPrice()->getAmount();
        }

        return $amount;
    }

    /**
     * Spreads a discount over the given line items proportionally to their
     * price and tracks the tax share of every single portion. This keeps the
     * VAT of the order correct even when the discounted items use different
     * tax rates.
     *
     * @param float           $amount the magnitude of the discount
     * @param ImageLineitem[] $lineitems
     *
     * @return DiscountResult
     */
    protected function distribute($amount, $lineitems)
    {
        $amount = (float)$amount;
        $baseAmount = $this->getBaseAmount($lineitems);

        // never discount more than the items are worth. The overall cart total
        // is capped separately by the PromotionManager.
        if ($amount > $baseAmount) {
            $amount = $baseAmount;
        }

        if ($amount <= 0 || $baseAmount <= 0) {
            return new DiscountResult();
        }

        $result = new DiscountResult();

        foreach ($lineitems as $lineitem) {
            $price = $lineitem->getPrice()->getAmount();
            if ($price <= 0) {
                continue;
            }

            $share = $amount * ($price / $baseAmount);
            $result->add(DiscountResult::fromTaxrate($share, $lineitem->getTaxrate()));
        }

        return $result;
    }

    /**
     * Applies the optional maximum discount of this rule.
     *
     * @param float $amount
     *
     * @return float
     */
    protected function applyMaxDiscount($amount)
    {
        $max = (float)$this->get('maxdiscount', 0);

        if ($max > 0 && $amount > $max) {
            return $max;
        }

        return $amount;
    }
}
