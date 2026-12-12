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
 * Combines a list of conditions with AND or OR. Groups can be nested which is
 * what makes rules like "5 images of type A and 1 image of type B, or a cart
 * value above 100" possible.
 */
class ConditionGroup implements ConditionInterface
{
    const OPERATOR_AND = 'AND';
    const OPERATOR_OR = 'OR';

    /**
     * @var string
     */
    protected $_operator;

    /**
     * @var ConditionInterface[]
     */
    protected $_children;

    /**
     * @param ConditionInterface[] $children
     * @param string               $operator
     */
    public function __construct($children = array(), $operator = self::OPERATOR_AND)
    {
        $this->_children = $children;
        $this->_operator = strtoupper($operator) === self::OPERATOR_OR ? self::OPERATOR_OR : self::OPERATOR_AND;
    }

    /**
     * @param ConditionInterface $condition
     */
    public function add($condition)
    {
        $this->_children[] = $condition;
    }

    /**
     * @return ConditionInterface[]
     */
    public function getChildren()
    {
        return $this->_children;
    }

    /**
     * @return string
     */
    public function getOperator()
    {
        return $this->_operator;
    }

    /**
     * An empty group matches. A promotion without any condition is always
     * active, which is what an admin expects when they leave the section empty.
     *
     * @param \Svenbluege\Component\Eventgallery\Site\Library\LineitemContainer $lineitemcontainer
     *
     * @return bool
     */
    public function matches($lineitemcontainer)
    {
        if (count($this->_children) == 0) {
            return true;
        }

        if ($this->_operator == self::OPERATOR_OR) {
            foreach ($this->_children as $child) {
                if ($child->matches($lineitemcontainer)) {
                    return true;
                }
            }

            return false;
        }

        foreach ($this->_children as $child) {
            if (!$child->matches($lineitemcontainer)) {
                return false;
            }
        }

        return true;
    }
}
