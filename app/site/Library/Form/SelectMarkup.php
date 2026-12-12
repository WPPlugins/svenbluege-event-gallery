<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Form;

defined('ABSPATH') || exit;

/**
 * A select as Joomla's HTMLHelper writes one (select.genericlist and select.groupedlist), which
 * the fields of the countries, the states and the lists call: one option per line, indented with
 * tabs, a text with its entities, a text which ends in " - " without that end, the attributes of
 * an option as select.options writes them, the option of the selected value - of one of the
 * selected values, compared loosely, for a list of several - marked.
 */
final class SelectMarkup
{
    /**
     * @param string                                   $attributes the attributes of the select, without a space in front
     * @param array<int, array{0: string, 1: string, attr?: string, disable?: bool, class?: string, onclick?: string}> $options
     *        value and text of each option, and what select.options writes besides: `attr` as it
     *        is, `disable`, `class` and `onclick`
     * @param mixed                                    $selected   the value, or the values of a list of several
     */
    public static function list(string $name, string $id, string $attributes, array $options, $selected): string
    {
        return self::open($name, $id, $attributes)
            . self::options($options, $selected, "\t")
            . "</select>\n";
    }

    /**
     * @param array<int, array{id: string, label: string, options: array<int, array{0: string, 1: string}>}> $groups
     */
    public static function groupedList(string $name, string $id, string $attributes, array $groups, $selected): string
    {
        $html = self::open($name, $id, $attributes);
        foreach ($groups as $group) {
            $html .= "\t<optgroup"
                . ($group['id'] === '' ? '' : ' id="' . $group['id'] . '"')
                . ' label="' . htmlspecialchars($group['label'], ENT_COMPAT, 'UTF-8') . '"'
                . ">\n"
                . self::options($group['options'], $selected, "\t\t")
                . "\t</optgroup>\n";
        }

        return $html . "</select>\n";
    }

    /**
     * Joomla's ArrayHelper::toString(): key="value" pairs, separated by a space, not escaped.
     *
     * @param array<string, string> $attributes
     */
    public static function attributes(array $attributes): string
    {
        $pairs = [];
        foreach ($attributes as $key => $value) {
            $pairs[] = $key . '="' . $value . '"';
        }

        return implode(' ', $pairs);
    }

    private static function open(string $name, string $id, string $attributes): string
    {
        $id = str_replace(['[', ']', ' '], '', $id);

        return '<select' . ($id !== '' ? ' id="' . $id . '"' : '') . ' name="' . $name . '"'
            . ($attributes !== '' ? ' ' . $attributes : '') . ">\n";
    }

    /**
     * @param array<int, array{0: string, 1: string}> $options
     */
    private static function options(array $options, $selected, string $indent): string
    {
        $html = '';
        foreach ($options as $option) {
            $value = (string) $option[0];
            $split = explode(' - ', (string) $option[1], 2);
            $text = $split[0];
            if (isset($split[1]) && $split[1] !== '' && !preg_match('/^[\s]+$/', $split[1])) {
                $text .= ' - ' . $split[1];
            }
            $attr = trim((string) ($option['attr'] ?? ''));
            $extra = ($attr !== '' ? ' ' . $attr : '')
                . (!empty($option['disable']) ? ' disabled="disabled"' : '')
                . (!empty($option['class']) ? ' class="' . $option['class'] . '"' : '')
                . (!empty($option['onclick']) ? ' onclick="' . $option['onclick'] . '"' : '');
            $html .= $indent . '<option value="' . htmlspecialchars($value, ENT_COMPAT, 'UTF-8') . '"'
                . $extra . (self::isSelected($value, $selected) ? ' selected="selected"' : '') . '>'
                . htmlentities(html_entity_decode($text, ENT_COMPAT, 'UTF-8'), ENT_COMPAT, 'UTF-8')
                . "</option>\n";
        }

        return $html;
    }

    /** select.options: one of a list of values, compared loosely, or the one value as a text. */
    private static function isSelected(string $value, $selected): bool
    {
        if (!is_array($selected)) {
            return $value === (string) $selected;
        }
        foreach ($selected as $one) {
            if ($value == $one) {
                return true;
            }
        }

        return false;
    }
}
