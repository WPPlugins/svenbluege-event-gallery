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
 * Joomla's text area (type textarea): the layout joomla.form.field.textarea with its attributes
 * in Joomla's order, the empty ones joined as well - cols, rows, the classes with form-control,
 * the help, the hint, the flags, maxlength and the data attributes. The character counter is
 * left out: no form of ours names it.
 */
final class TextareaField extends Field
{
    protected $type = 'Textarea';

    protected function control(): string
    {
        $rows = isset($this->element['rows']) ? (int) (string) $this->element['rows'] : 0;
        $columns = isset($this->element['cols']) ? (int) (string) $this->element['cols'] : 0;
        $maxlength = isset($this->element['maxlength']) ? (int) (string) $this->element['maxlength'] : 0;
        $description = $this->translatedDescription();
        $hint = $this->translatedHint();

        $attributes = [
            $columns ? ' cols="' . $columns . '"' : '',
            $rows ? ' rows="' . $rows . '"' : '',
            !empty($this->class) ? 'class="form-control ' . $this->class . '"' : 'class="form-control"',
            !empty($description) ? 'aria-describedby="' . ($this->id ?: $this->name) . '-desc"' : '',
            strlen($hint) ? 'placeholder="' . self::escape($hint) . '"' : '',
            $this->disabled ? 'disabled' : '',
            $this->readonly ? 'readonly' : '',
            $this->onchange ? 'onchange="' . $this->onchange . '"' : '',
            $this->onclick ? 'onclick="' . $this->onclick . '"' : '',
            $this->required ? 'required' : '',
            !empty($this->autocomplete) ? 'autocomplete="' . $this->autocomplete . '"' : '',
            $this->autofocus ? 'autofocus' : '',
            $this->spellcheck ? '' : 'spellcheck="false"',
            $maxlength ? ' maxlength="' . $maxlength . '"' : '',
            '',
            $this->renderDataAttributes(),
        ];

        return '<textarea name="' . $this->name . '" id="' . $this->id . '" ' . implode(' ', $attributes) . ' >'
            . self::escape(is_scalar($this->value) ? $this->value : '') . '</textarea>';
    }
}
