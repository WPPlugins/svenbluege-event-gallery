<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Promotion;

use Svenbluege\Component\Eventgallery\Site\Library\Promotion\Condition\BasketTypeCondition;
use Svenbluege\Component\Eventgallery\Site\Library\Promotion\Condition\CartItemCountCondition;
use Svenbluege\Component\Eventgallery\Site\Library\Promotion\Condition\CartLineItemCountCondition;
use Svenbluege\Component\Eventgallery\Site\Library\Promotion\Condition\CartSubtotalCondition;
use Svenbluege\Component\Eventgallery\Site\Library\Promotion\Condition\ConditionGroup;
use Svenbluege\Component\Eventgallery\Site\Library\Promotion\Condition\ConditionInterface;
use Svenbluege\Component\Eventgallery\Site\Library\Promotion\Condition\FolderCondition;
use Svenbluege\Component\Eventgallery\Site\Library\Promotion\Condition\ImageTypeGroupQuantityCondition;
use Svenbluege\Component\Eventgallery\Site\Library\Promotion\Condition\ImageTypeQuantityCondition;
use Svenbluege\Component\Eventgallery\Site\Library\Promotion\Condition\ImageTypeSubtotalCondition;
use Svenbluege\Component\Eventgallery\Site\Library\Promotion\Condition\UserGroupCondition;

defined('ABSPATH') || exit;

/**
 * Turns the stored condition definition of a promotion into an evaluable
 * condition tree.
 *
 * Two notations are supported. The admin form writes a flat list of rules which
 * gets combined with the operator of the promotion:
 *
 *   [ {"type": "cart.subtotal", "operator": ">=", "value": 50} ]
 *
 * The advanced raw field allows arbitrarily nested groups:
 *
 *   { "operator": "AND", "children": [
 *       {"type": "cart.imagetype.quantity", "imagetypeid": 3, "operator": ">=", "value": 5},
 *       {"type": "cart.imagetype.quantity", "imagetypeid": 7, "operator": ">=", "value": 1}
 *   ]}
 */
class ConditionFactory
{
    /**
     * Alias for "the cart contains at least one item of this image type".
     */
    const TYPE_CONTAINS_IMAGETYPE = 'cart.containsimagetype';

    /**
     * Builds the condition tree from the value stored in the database.
     *
     * @param string $json
     * @param string $defaultOperator the operator used to combine a flat list
     *
     * @return ConditionGroup
     */
    public static function createFromJson($json, $defaultOperator = ConditionGroup::OPERATOR_AND)
    {
        if ($json === null || trim((string)$json) === '') {
            return new ConditionGroup(array(), $defaultOperator);
        }

        $definition = json_decode((string)$json);

        if ($definition === null) {
            // A broken definition must never hand out a discount. Returning a
            // group with an impossible condition would be harder to debug, so
            // we let the caller know by throwing.
            throw new \InvalidArgumentException('The condition definition of this promotion is not valid JSON.');
        }

        return self::createFromDefinition($definition, $defaultOperator);
    }

    /**
     * @param mixed  $definition
     * @param string $defaultOperator
     *
     * @return ConditionGroup
     */
    public static function createFromDefinition($definition, $defaultOperator = ConditionGroup::OPERATOR_AND)
    {
        // a flat list of rules as written by the admin form
        if (is_array($definition)) {
            return new ConditionGroup(self::createChildren($definition), $defaultOperator);
        }

        if (!is_object($definition)) {
            return new ConditionGroup(array(), $defaultOperator);
        }

        // a single group
        if (isset($definition->children)) {
            $operator = isset($definition->operator) ? $definition->operator : $defaultOperator;

            return new ConditionGroup(self::createChildren($definition->children), $operator);
        }

        // a single leaf condition
        $condition = self::createCondition($definition);

        return new ConditionGroup($condition == null ? array() : array($condition), $defaultOperator);
    }

    /**
     * @param array $definitions
     *
     * @return ConditionInterface[]
     */
    protected static function createChildren($definitions)
    {
        $children = array();

        foreach ($definitions as $definition) {
            if (is_object($definition) && isset($definition->children)) {
                $operator = isset($definition->operator) ? $definition->operator : ConditionGroup::OPERATOR_AND;
                $children[] = new ConditionGroup(self::createChildren($definition->children), $operator);
                continue;
            }

            $condition = self::createCondition($definition);
            if ($condition != null) {
                $children[] = $condition;
            }
        }

        return $children;
    }

    /**
     * Creates a single leaf condition. Rules without a known type are skipped
     * so an outdated definition does not break the whole checkout.
     *
     * @param \stdClass|array $definition
     *
     * @return ConditionInterface|null
     */
    public static function createCondition($definition)
    {
        $definition = (object)$definition;

        if (!isset($definition->type) || trim((string)$definition->type) === '') {
            return null;
        }

        switch ($definition->type) {
            case CartSubtotalCondition::TYPE:
                return new CartSubtotalCondition($definition);

            case CartItemCountCondition::TYPE:
                return new CartItemCountCondition($definition);

            case CartLineItemCountCondition::TYPE:
                return new CartLineItemCountCondition($definition);

            case self::TYPE_CONTAINS_IMAGETYPE:
                // syntactic sugar for "at least one item of this image type"
                $definition->operator = '>=';
                if (!isset($definition->value) || (float)$definition->value < 1) {
                    $definition->value = 1;
                }

                return new ImageTypeQuantityCondition($definition);

            case ImageTypeQuantityCondition::TYPE:
                return new ImageTypeQuantityCondition($definition);

            case ImageTypeSubtotalCondition::TYPE:
                return new ImageTypeSubtotalCondition($definition);

            case ImageTypeGroupQuantityCondition::TYPE:
                return new ImageTypeGroupQuantityCondition($definition);

            case BasketTypeCondition::TYPE:
                return new BasketTypeCondition($definition);

            case FolderCondition::TYPE:
                return new FolderCondition($definition);

            case UserGroupCondition::TYPE:
                return new UserGroupCondition($definition);
        }

        return null;
    }

    /**
     * The condition types this build knows about. Used by the admin form to
     * render the type dropdown.
     *
     * @return array a map of type => language key
     */
    public static function getAvailableTypes()
    {
        return array(
            CartSubtotalCondition::TYPE => 'COM_EVENTGALLERY_PROMOTION_CONDITION_CART_SUBTOTAL',
            CartItemCountCondition::TYPE => 'COM_EVENTGALLERY_PROMOTION_CONDITION_CART_ITEMCOUNT',
            CartLineItemCountCondition::TYPE => 'COM_EVENTGALLERY_PROMOTION_CONDITION_CART_LINEITEMCOUNT',
            self::TYPE_CONTAINS_IMAGETYPE => 'COM_EVENTGALLERY_PROMOTION_CONDITION_CONTAINS_IMAGETYPE',
            ImageTypeQuantityCondition::TYPE => 'COM_EVENTGALLERY_PROMOTION_CONDITION_IMAGETYPE_QUANTITY',
            ImageTypeSubtotalCondition::TYPE => 'COM_EVENTGALLERY_PROMOTION_CONDITION_IMAGETYPE_SUBTOTAL',
            ImageTypeGroupQuantityCondition::TYPE => 'COM_EVENTGALLERY_PROMOTION_CONDITION_IMAGETYPEGROUP_QUANTITY',
            BasketTypeCondition::TYPE => 'COM_EVENTGALLERY_PROMOTION_CONDITION_BASKETTYPE',
            FolderCondition::TYPE => 'COM_EVENTGALLERY_PROMOTION_CONDITION_FOLDER',
            UserGroupCondition::TYPE => 'COM_EVENTGALLERY_PROMOTION_CONDITION_USERGROUP',
        );
    }
}
