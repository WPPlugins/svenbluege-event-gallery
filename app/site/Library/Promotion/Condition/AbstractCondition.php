<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Promotion\Condition;

use Svenbluege\Component\Eventgallery\Site\Library\Promotion\RuleDefinitionTrait;

defined('ABSPATH') || exit;

/**
 * Base class for all leaf conditions. It takes the raw rule definition as it
 * was stored by the admin form and provides the comparison helpers.
 */
abstract class AbstractCondition implements ConditionInterface
{
    use RuleDefinitionTrait;

    /**
     * The comparison operator of this rule. Defaults to greater than or equal
     * because that is what nearly every promotion condition needs.
     *
     * @return string
     */
    protected function getOperator()
    {
        return (string)$this->get('operator', $this->get('op', '>='));
    }

    /**
     * The value this condition compares against.
     *
     * @return float
     */
    protected function getValue()
    {
        return (float)$this->get('value', 0);
    }

    /**
     * Compares two numbers using the operator of this rule. Both the symbolic
     * (>=) and the textual (gte) notation are accepted so the rules stay
     * readable no matter whether they were written by the admin form or by hand.
     *
     * @param float  $actual
     * @param float  $expected
     * @param string $operator
     *
     * @return bool
     */
    protected function compare($actual, $expected, $operator = null)
    {
        if ($operator === null) {
            $operator = $this->getOperator();
        }

        // compare with a small epsilon since we are dealing with money and
        // floats, where 49.999999 should still count as 50.
        $epsilon = 0.0001;

        switch ($operator) {
            case '>':
            case 'gt':
                return $actual > $expected + $epsilon;
            case '<':
            case 'lt':
                return $actual < $expected - $epsilon;
            case '<=':
            case 'lte':
                return $actual <= $expected + $epsilon;
            case '==':
            case '=':
            case 'eq':
                return abs($actual - $expected) < $epsilon;
            case '!=':
            case '<>':
            case 'neq':
                return abs($actual - $expected) >= $epsilon;
            case '>=':
            case 'gte':
            default:
                return $actual >= $expected - $epsilon;
        }
    }
}
