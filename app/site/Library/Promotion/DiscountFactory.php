<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Promotion;

use Svenbluege\Component\Eventgallery\Site\Library\Promotion\Discount\DiscountInterface;
use Svenbluege\Component\Eventgallery\Site\Library\Promotion\Discount\FixedDiscount;
use Svenbluege\Component\Eventgallery\Site\Library\Promotion\Discount\FreeShippingDiscount;
use Svenbluege\Component\Eventgallery\Site\Library\Promotion\Discount\PercentDiscount;

defined('ABSPATH') || exit;

/**
 * Turns the stored discount definition of a promotion into discount rules.
 *
 * The definition is a list, so a single promotion can combine several rules,
 * for example "10% off and free shipping":
 *
 *   [ {"type": "cart.percent", "percent": 10},
 *     {"type": "shipping.free"} ]
 */
class DiscountFactory
{
    /**
     * @param string $json
     *
     * @return DiscountInterface[]
     */
    public static function createFromJson($json)
    {
        if ($json === null || trim((string)$json) === '') {
            return array();
        }

        $definition = json_decode((string)$json);

        if ($definition === null) {
            throw new \InvalidArgumentException('The discount definition of this promotion is not valid JSON.');
        }

        return self::createFromDefinition($definition);
    }

    /**
     * @param mixed $definition
     *
     * @return DiscountInterface[]
     */
    public static function createFromDefinition($definition)
    {
        if (is_object($definition)) {
            $definition = array($definition);
        }

        if (!is_array($definition)) {
            return array();
        }

        $discounts = array();

        foreach ($definition as $item) {
            $discount = self::createDiscount($item);
            if ($discount != null) {
                $discounts[] = $discount;
            }
        }

        return $discounts;
    }

    /**
     * Creates a single discount rule. Unknown types are skipped so an outdated
     * definition does not break the whole checkout.
     *
     * @param \stdClass|array $definition
     *
     * @return DiscountInterface|null
     */
    public static function createDiscount($definition)
    {
        $definition = (object)$definition;

        if (!isset($definition->type) || trim((string)$definition->type) === '') {
            return null;
        }

        switch ($definition->type) {
            case PercentDiscount::TYPE:
            case PercentDiscount::TYPE_IMAGETYPE:
                return new PercentDiscount($definition);

            case FixedDiscount::TYPE:
            case FixedDiscount::TYPE_IMAGETYPE:
                return new FixedDiscount($definition);

            case FreeShippingDiscount::TYPE:
                return new FreeShippingDiscount($definition);
        }

        return null;
    }

    /**
     * The discount types this build knows about. Used by the admin form to
     * render the type dropdown.
     *
     * @return array a map of type => language key
     */
    public static function getAvailableTypes()
    {
        return array(
            PercentDiscount::TYPE => 'COM_EVENTGALLERY_PROMOTION_DISCOUNT_CART_PERCENT',
            FixedDiscount::TYPE => 'COM_EVENTGALLERY_PROMOTION_DISCOUNT_CART_FIXED',
            PercentDiscount::TYPE_IMAGETYPE => 'COM_EVENTGALLERY_PROMOTION_DISCOUNT_IMAGETYPE_PERCENT',
            FixedDiscount::TYPE_IMAGETYPE => 'COM_EVENTGALLERY_PROMOTION_DISCOUNT_IMAGETYPE_FIXED',
            FreeShippingDiscount::TYPE => 'COM_EVENTGALLERY_PROMOTION_DISCOUNT_FREE_SHIPPING',
        );
    }

    /**
     * Returns true if the given discount definition contains a rule which needs
     * the shipping costs to be known. Those promotions have to be calculated
     * after the shipping method.
     *
     * @param DiscountInterface[] $discounts
     *
     * @return bool
     */
    public static function needsShipping($discounts)
    {
        foreach ($discounts as $discount) {
            if ($discount instanceof FreeShippingDiscount) {
                return true;
            }
        }

        return false;
    }
}
