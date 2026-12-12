<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Form;

use Svenbluege\Component\Eventgallery\Site\Library\Common\Quoted;

defined('ABSPATH') || exit;

/**
 * Joomla's colour (type color) with its default control, the layout
 * joomla.form.field.color.advanced: a text input with the colour and the data attributes Joomla's
 * script reads to draw the picker over it. The colour is written as ColorField::getLayoutData()
 * normalises it: in lower case, "none" for no colour, with a "#" in front where the format is
 * hex. The controls `simple` and `slider` are other layouts and an exception which names the
 * control: no form of ours names them. A page which is written from right to left is not asked
 * for; the forms of the backend are written from left to right.
 */
final class ColorField extends Field
{
    protected $type = 'Color';

    protected function control(): string
    {
        $element = $this->element;
        $control = isset($element['control']) ? (string) $element['control'] : 'hue';
        if ($control === 'simple' || $control === 'slider') {
            throw new \UnexpectedValueException('The field ' . json_encode($this->fieldname, Quoted::FLAGS) . ' names the control '
                . json_encode($control, Quoted::FLAGS) . ', which the form engine does not draw.');
        }
        $format = isset($element['format']) ? (string) $element['format'] : 'hex';
        $keywords = (string) $element['keywords'];
        $position = isset($element['position']) ? (string) $element['position'] : 'default';
        $validate = $this->validate;

        $color = strtolower(is_scalar($this->value) ? (string) $this->value : '');
        if ($color === '' || in_array($color, ['none', 'transparent'], true)) {
            $color = 'none';
        } elseif ($color[0] !== '#' && $format === 'hex') {
            $color = '#' . $color;
        }

        if ($validate !== 'color' && in_array($format, ['rgb', 'rgba'], true)) {
            $placeholder = $format === 'rgba' ? 'rgba(0, 0, 0, 0.5)' : 'rgb(0, 0, 0)';
        } else {
            $placeholder = '#rrggbb';
        }
        $hint = $this->translatedHint();
        $inputClass = ($keywords && !in_array($format, ['rgb', 'rgba'], true)) ? ' keywords' : ' ' . $format;

        return '<input type="text" name="' . $this->name . '" id="' . $this->id . '" value="' . self::escape($color, ENT_QUOTES) . '"'
            . (strlen($hint) ? ' placeholder="' . self::escape($hint, ENT_QUOTES) . '"' : ' placeholder="' . $placeholder . '"')
            . ' class="form-control ' . trim('minicolors ' . $this->class) . ($validate === 'color' ? '' : $inputClass) . '"'
            . ' data-position="' . $position . '"'
            . ($control ? ' data-control="' . $control . '"' : '')
            . ($this->readonly ? ' readonly' : '')
            . ($this->disabled ? ' disabled' : '')
            . ($this->required ? ' required' : '')
            . ($this->onchange ? ' onchange="' . $this->onchange . '"' : '')
            . (!empty($this->autocomplete) ? ' autocomplete="' . $this->autocomplete . '"' : '')
            // Joomla's layout echoes the flag itself
            . ($this->autofocus ? '1' : '')
            . ($format ? ' data-format="' . $format . '"' : '')
            . ($keywords ? ' data-keywords="' . $keywords . '"' : '')
            . ($validate ? ' data-validate="' . $validate . '"' : '')
            . $this->renderDataAttributes()
            . '/>';
    }
}
