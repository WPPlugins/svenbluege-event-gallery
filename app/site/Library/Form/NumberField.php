<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Form;

defined('ABSPATH') || exit;

/**
 * Joomla's number (type number): the layout joomla.form.field.number. `min`, `max` and `step` of
 * the XML are numbers (a step of 1 where the XML names none); a value which is a number is shown
 * as a number ("2.50" as 2.5), any other value as nothing - or as `min` for a required field.
 * The value the global options of a Joomla component hold (`useglobal`) is left out: no form of
 * ours names it.
 */
final class NumberField extends Field
{
    protected $type = 'Number';

    protected function control(): string
    {
        $max = isset($this->element['max']) ? (float) (string) $this->element['max'] : null;
        $min = isset($this->element['min']) ? (float) (string) $this->element['min'] : null;
        $step = isset($this->element['step']) ? (float) (string) $this->element['step'] : 1.0;
        $description = $this->translatedDescription();
        $hint = $this->translatedHint();

        $attributes = [
            !empty($this->class) ? 'class="form-control ' . $this->class . '"' : 'class="form-control"',
            !empty($description) ? 'aria-describedby="' . ($this->id ?: $this->name) . '-desc"' : '',
            $this->disabled ? 'disabled' : '',
            $this->readonly ? 'readonly' : '',
            strlen($hint) ? 'placeholder="' . self::escape($hint) . '"' : '',
            !empty($this->onchange) ? 'onchange="' . $this->onchange . '"' : '',
            isset($max) ? 'max="' . $max . '"' : '',
            !empty($step) ? 'step="' . $step . '"' : '',
            isset($min) ? 'min="' . $min . '"' : '',
            $this->required ? 'required' : '',
            !empty($this->autocomplete) ? 'autocomplete="' . $this->autocomplete . '"' : '',
            $this->autofocus ? 'autofocus' : '',
            $this->renderDataAttributes(),
        ];

        if (is_numeric($this->value)) {
            $value = (float) $this->value;
        } else {
            $value = ($this->required && isset($min)) ? $min : '';
        }

        return "<input\n"
            . "    type=\"number\"\n"
            . "    inputmode=\"numeric\"\n"
            . '    name="' . $this->name . "\"\n"
            . '    id="' . $this->id . "\"\n"
            . '    value="' . self::escape($value) . "\"\n"
            . '    ' . implode(' ', $attributes) . '>';
    }
}
