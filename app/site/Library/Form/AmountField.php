<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Form;

use Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main;
use Svenbluege\Component\Eventgallery\Site\Library\Container;

defined('ABSPATH') || exit;

/**
 * A number with a unit after it (type amount): a price with the currency of the shop, a tax rate
 * with "%", a margin in "px".
 *
 *   <field name="price" type="amount" min="0" step="0.01" currency="true" ... />
 *   <field name="taxrate" type="amount" min="0" max="99.99" step="0.01" suffix="%" ... />
 *
 * Joomla's number field casts the value to a float ("2.00" becomes "2"), asks phones for a keypad
 * without a decimal separator and has no unit. This one keeps as many decimals as the step has,
 * asks for the decimal keypad when the step has decimals and puts the unit in an input group:
 * `currency="true"` shows the currency symbol of the checkout options, `suffix` a text or a
 * language key. A value which is no number is shown as it was typed, so a failed save shows the
 * input again. The Joomla field of the component is a shell over markup(), so both platforms
 * print the same bytes (concepts/format-screens.md, "The format page").
 */
final class AmountField extends Field
{
    protected $type = 'amount';

    protected function control(): string
    {
        return self::markup($this->name, $this->id, $this->value, [
            'class' => $this->class,
            'step' => (string) $this->element['step'],
            'min' => (string) $this->element['min'],
            'max' => (string) $this->element['max'],
            'describedBy' => !empty($this->description),
            'readonly' => $this->readonly,
            'required' => $this->required,
            'currency' => (string) $this->element['currency'] === 'true',
            'suffix' => (string) $this->element['suffix'],
        ]);
    }

    /**
     * The control of an amount from what a field read of its XML.
     *
     * @param mixed $value the value of the field
     * @param array{class?: string, step?: string, min?: string, max?: string, describedBy?: bool,
     *              readonly?: bool, required?: bool, currency?: bool, suffix?: string} $flags
     *        the classes of the field (with `required`), step, min and max of the XML, whether
     *        a help names the control (`<id>-desc`), read-only, required, and the unit: the
     *        currency of the shop or the suffix, a text or a language key
     */
    public static function markup(string $name, string $id, $value, array $flags): string
    {
        $step = trim((string) ($flags['step'] ?? ''));
        $min = trim((string) ($flags['min'] ?? ''));
        $max = trim((string) ($flags['max'] ?? ''));
        $decimals = self::decimalsOf($step);

        $attributes = [
            'type' => 'number',
            'inputmode' => $decimals > 0 ? 'decimal' : 'numeric',
            'name' => $name,
            'id' => $id,
            'value' => self::valueText($value, $decimals),
            'class' => trim('form-control ' . (string) ($flags['class'] ?? '')),
        ];
        if ($step !== '') {
            $attributes['step'] = $step;
        }
        if ($min !== '') {
            $attributes['min'] = $min;
        }
        if ($max !== '') {
            $attributes['max'] = $max;
        }
        if (!empty($flags['describedBy'])) {
            $attributes['aria-describedby'] = $id . '-desc';
        }
        if (!empty($flags['readonly'])) {
            $attributes['readonly'] = 'readonly';
        }

        $html = '<input';
        foreach ($attributes as $attribute => $text) {
            $html .= ' ' . $attribute . '="' . self::escape($text, ENT_QUOTES) . '"';
        }
        $html .= !empty($flags['required']) ? ' required' : '';
        $html .= '>';

        $unit = self::unit(!empty($flags['currency']), (string) ($flags['suffix'] ?? ''));
        if ($unit === '') {
            return $html;
        }

        return '<div class="input-group eg-form-amount">' . $html
            . '<span class="input-group-text">' . self::escape($unit, ENT_QUOTES) . '</span></div>';
    }

    /**
     * How many decimals a step allows: "0.01" -> 2, "1" -> 0, "" -> 0.
     */
    public static function decimalsOf(string $step): int
    {
        $point = strpos($step, '.');

        return $point === false ? 0 : strlen(rtrim(substr($step, $point + 1), '0'));
    }

    /**
     * The value as the field shows it: with the decimals of the step (2.5 -> "2.50"); a value
     * which is no number stays as it was typed.
     *
     * @param mixed $value
     */
    public static function valueText($value, int $decimals): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        if (!is_numeric($value)) {
            return is_scalar($value) ? (string) $value : '';
        }

        return number_format((float) $value, $decimals, '.', '');
    }

    /** The unit after the number: the currency symbol of the shop, else the suffix, translated. */
    private static function unit(bool $currency, string $suffix): string
    {
        if ($currency) {
            return (string) Main::getInstance()->getCheckout()->getCurrencySymbol();
        }

        return $suffix === '' ? '' : Container::translator()->t($suffix);
    }
}
