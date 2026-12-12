<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Format;

defined('ABSPATH') || exit;

/**
 * The rule of the quantity prices of a format (validate="scaleprices"), on every platform: they
 * are stored only as the shop reads them - a JSON list of {"quantity": <whole number from 2>,
 * "price": <digits with one decimal point>}, every quantity once; empty is no quantity price. The
 * quantity price editor posts nothing else; the rule keeps a post which did not come from it, or a
 * price with a decimal comma which the shop would read as a whole number, from being stored.
 * Joomla's form asks it through Administrator\Rule\ScalepricesRule, the form engine through its
 * rule `scaleprices` (Form\Field::validate()). See
 * documentation_internal/concepts/format-screens.md, "The quantity price editor".
 */
final class ScalePricesRule
{
    /**
     * @param mixed $value the posted value of the field
     */
    public static function isValid($value): bool
    {
        if ($value === null || (is_scalar($value) && trim((string) $value) === '')) {
            return true;
        }
        if (!is_string($value)) {
            return false;
        }

        $rows = json_decode($value, true);
        if (!\is_array($rows) || !array_is_list($rows)) {
            return false;
        }

        $seen = [];
        foreach ($rows as $row) {
            if (!\is_array($row) || !\array_key_exists('quantity', $row) || !\array_key_exists('price', $row)) {
                return false;
            }

            $quantity = $row['quantity'];
            if (\is_string($quantity) && preg_match('/^\d+$/', $quantity)) {
                $quantity = (int) $quantity;
            }
            if (!\is_int($quantity) || $quantity < 2 || isset($seen[$quantity])) {
                return false;
            }
            $seen[$quantity] = true;

            $price = $row['price'];
            if (\is_int($price) || \is_float($price)) {
                if (!is_finite((float) $price) || $price < 0) {
                    return false;
                }
            } elseif (!\is_string($price) || !preg_match('/^\d+(\.\d+)?$/', $price)) {
                return false;
            }
        }

        return true;
    }
}
