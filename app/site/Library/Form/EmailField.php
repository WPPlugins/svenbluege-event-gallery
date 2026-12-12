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
 * Joomla's email field (type email): the layout joomla.form.field.email, one line, the address
 * of an international domain shown in its letters.
 */
final class EmailField extends TextField
{
    protected $type = 'Email';

    protected function control(): string
    {
        $description = $this->translatedDescription();
        $hint = $this->translatedHint();
        $multiple = (string) $this->element['multiple'];

        $attributes = [
            'type="email"',
            'inputmode="email"',
            'name="' . $this->name . '"',
            'class="form-control validate-email' . (!empty($this->class) ? ' ' . $this->class : '') . '"',
            'id="' . $this->id . '"',
            'value="' . self::escape(EmailAddress::toUtf8((string) $this->value)) . '"',
            $this->spellcheck ? '' : 'spellcheck="false"',
            !empty($this->size) ? 'size="' . $this->size . '"' : '',
            !empty($description) ? 'aria-describedby="' . ($this->id ?: $this->name) . '-desc"' : '',
            $this->disabled ? 'disabled' : '',
            $this->readonly ? 'readonly' : '',
            $this->onchange ? 'onchange="' . $this->onchange . '"' : '',
            !empty($this->autocomplete) ? 'autocomplete="' . $this->autocomplete . '"' : '',
            ($multiple === 'true' || $multiple === 'multiple' || $multiple === '1') ? 'multiple' : '',
            !empty($this->maxLength) ? 'maxlength="' . $this->maxLength . '"' : '',
            strlen($hint) ? 'placeholder="' . self::escape($hint) . '"' : '',
            $this->required ? 'required' : '',
            $this->autofocus ? 'autofocus' : '',
            $this->renderDataAttributes(),
        ];

        return '<input ' . implode(' ', array_values(array_filter($attributes))) . '>';
    }
}
