<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Form;

use Svenbluege\Component\Eventgallery\Site\Library\Common\Quoted;

defined('ABSPATH') || exit;

/**
 * Joomla's radio (type radio) with its two layouts:
 *
 * - joomla.form.field.radio.switcher, the yes/no switch of the backend, which ListField draws
 *   (switcher());
 * - joomla.form.field.radio.buttons, Joomla's default: a fieldset with its label for a screen
 *   reader and a radio and its label per option - Bootstrap's button group where the classes of
 *   the field name `btn-group` (red and green for 0 and 1 in a `btn-group-yesno`), else a
 *   form-check per option. The radio whose value is the value as a text is checked. A
 *   read-only or disabled group is marked so and takes no pointer, as there.
 *
 * Any other layout is an exception which names the layout, never a field drawn otherwise.
 */
final class RadioField extends ListField
{
    protected $type = 'Radio';

    private const BUTTONS = 'joomla.form.field.radio.buttons';

    protected function control(): string
    {
        $layout = (string) $this->element['layout'] !== '' ? (string) $this->element['layout'] : self::BUTTONS;
        if ($layout === self::SWITCHER) {
            return $this->switcher();
        }
        if ($layout !== self::BUTTONS) {
            throw new \UnexpectedValueException('The field ' . json_encode($this->fieldname, Quoted::FLAGS) . ' names the layout '
                . json_encode($layout, Quoted::FLAGS) . ', which the form engine does not draw.');
        }

        return $this->buttons();
    }

    /** The layout joomla.form.field.radio.buttons, with its white space. */
    private function buttons(): string
    {
        $class = $this->class;
        $isButtonGroup = strpos(trim($class), 'btn-group') !== false;
        $isYesNo = strpos(trim($class), 'btn-group-yesno') !== false;
        $toggleClass = $isButtonGroup ? 'btn-check' : 'form-check-input';
        $buttonClass = $isButtonGroup ? 'btn btn-outline-secondary' : 'form-check-label';
        $blockStart = $isButtonGroup ? '' : '<div class="form-check">';
        $blockEnd = $isButtonGroup ? '' : '</div>';
        $containerClass = trim($class . ' radio' . ($this->readonly || $this->disabled ? ' disabled' : '') . ($this->readonly ? ' readonly' : ''));

        $attributes = ['id="' . $this->id . '"'];
        if ($this->disabled) {
            $attributes[] = 'disabled';
        }
        if ($this->autofocus) {
            $attributes[] = 'autofocus';
        }
        if ($this->required) {
            $attributes[] = 'class="required radio"';
        }
        if ($this->readonly || $this->disabled) {
            $attributes[] = 'style="pointer-events: none"';
        }
        $dataAttributes = $this->renderDataAttributes();
        if ($dataAttributes !== '') {
            $attributes[] = $dataAttributes;
        }

        $html = '<fieldset ' . implode(' ', $attributes) . ">\n"
            . "    <legend class=\"visually-hidden\">\n"
            . '        ' . $this->translatedLabel()
            . "    </legend>\n"
            . '    <div class="' . $containerClass . "\">\n"
            . '        ';
        foreach ($this->options() as $i => $option) {
            $disabled = !empty($option['disable']) ? 'disabled' : '';
            $style = $disabled ? ' style="pointer-events: none"' : '';
            if ($isYesNo) {
                $buttonClass = (string) $option[0] === '0' ? 'btn btn-outline-danger' : ((string) $option[0] === '1' ? 'btn btn-outline-success' : 'btn btn-outline-secondary');
            }
            $optionClass = trim((!empty($option['class']) ? $option['class'] : $buttonClass) . ' ' . $disabled);
            $optionAttributes = array_filter([
                (string) $option[0] === $this->value ? 'checked="checked"' : '',
                $disabled,
                ltrim($style),
                !empty($option['onchange']) ? 'onchange="' . $option['onchange'] . '"' : '',
                !empty($option['onclick']) ? 'onclick="' . $option['onclick'] . '"' : '',
            ]);
            if ($this->required) {
                $optionAttributes[] = 'required';
            }
            $optionId = $this->id . $i;

            $html .= '            ' . $blockStart
                . '                '
                . '                '
                . ($this->required ? str_repeat(' ', 36) : '')
                . '                <input class="' . $toggleClass . '" type="radio" id="' . $optionId . '" name="' . $this->name . '"'
                . ' value="' . self::escape($option[0]) . '" ' . implode(' ', $optionAttributes) . ">\n"
                . '                <label for="' . $optionId . '" class="' . $optionClass . '"' . $style . ">\n"
                . '                    ' . $option[1]
                . "                </label>\n"
                . '            ' . $blockEnd
                . '        ';
        }

        return $html . "    </div>\n</fieldset>\n";
    }
}
