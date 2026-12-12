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
 * Joomla's checkbox (type checkbox): the layout joomla.form.field.checkbox. It sends the value of
 * its `default`, else 1, and is checked by `checked` or by a value.
 */
final class CheckboxField extends Field
{
    protected $type = 'Checkbox';

    /** @var bool */
    private $checked = false;

    protected function setup(): void
    {
        $checked = (string) $this->element['checked'];
        $this->checked = ($checked === 'true' || $checked === 'checked' || $checked === '1');
        if (!empty($this->value)) {
            $this->checked = true;
        }
    }

    protected function control(): string
    {
        $value = $this->default !== '' ? $this->default : '1';
        $class = $this->class ? ' ' . $this->class : '';
        $checked = ($this->checked || $this->value) ? ' checked' : '';

        return "<div class=\"form-check form-check-inline\">\n"
            . "    <input\n"
            . "        type=\"checkbox\"\n"
            . '        name="' . $this->name . "\"\n"
            . '        id="' . $this->id . "\"\n"
            . '        class="form-check-input' . $class . "\"\n"
            . '        value="' . self::escape($value, ENT_QUOTES) . "\"\n"
            . '        ' . $checked . ($this->disabled ? ' disabled' : '')
            . ($this->onclick ? ' onclick="' . $this->onclick . '"' : '')
            . ($this->onchange ? ' onchange="' . $this->onchange . '"' : '')
            . ($this->required ? ' required' : '') . ($this->autofocus ? ' autofocus' : '')
            . $this->renderDataAttributes()
            . "    >\n</div>\n";
    }
}
