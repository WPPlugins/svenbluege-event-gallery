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
 * Shared accessors for the raw rule definitions of conditions and discounts.
 * Both come from the same admin form and the same JSON structure, so they read
 * their values the same way.
 */
trait RuleDefinitionTrait
{
    /**
     * The raw rule definition.
     *
     * @var \stdClass
     */
    protected $_rule;

    /**
     * @param \stdClass|array $rule
     */
    public function __construct($rule)
    {
        $this->_rule = (object)$rule;
    }

    /**
     * @return \stdClass
     */
    public function getRule()
    {
        return $this->_rule;
    }

    /**
     * Reads a value from the rule definition.
     *
     * @param string $key
     * @param mixed  $default
     *
     * @return mixed
     */
    protected function get($key, $default = null)
    {
        if (!isset($this->_rule->$key)) {
            return $default;
        }

        return $this->_rule->$key;
    }

    /**
     * Normalizes a rule value which may hold a single value or a list into an
     * array of trimmed strings. A comma separated string is accepted as well
     * since that is a lot easier to type by hand than a repeatable field.
     *
     * @param mixed $value
     *
     * @return array
     */
    protected function toArray($value)
    {
        if ($value === null || $value === '') {
            return array();
        }

        if (!is_array($value)) {
            $value = explode(',', (string)$value);
        }

        $result = array();
        foreach ($value as $item) {
            $item = trim((string)$item);
            if ($item !== '') {
                $result[] = $item;
            }
        }

        return $result;
    }
}
