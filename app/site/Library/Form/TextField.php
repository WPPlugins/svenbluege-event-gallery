<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Form;

use Svenbluege\Component\Eventgallery\Site\Library\Container;

defined('ABSPATH') || exit;

/**
 * Joomla's text field (type text, and every type the engine does not know, tel among them, as
 * Joomla falls back to it): the layout joomla.form.field.text with its line breaks and the
 * Bootstrap class form-control. The engine prints the attributes the forms of the site can
 * name; a list of suggestions, add-ons and the character counter are left out.
 */
class TextField extends Field
{
    protected $type = 'Text';

    /** @var int */
    protected $maxLength = 0;

    /** @var string */
    protected $inputmode = '';

    protected function setup(): void
    {
        $this->maxLength = (int) (string) $this->element['maxlength'];
        $inputmode = explode(' ', (string) preg_replace('/\s+/', ' ', trim((string) $this->element['inputmode'])));
        $default = in_array('default', $inputmode, true) ? Container::translator()->t('JLIB_FORM_INPUTMODE') . ' ' : '';
        $this->inputmode = $default . implode(' ', array_diff($inputmode, ['default']));
    }

    protected function control(): string
    {
        $description = $this->translatedDescription();
        $hint = $this->translatedHint();
        $pattern = (string) $this->element['pattern'];
        $validationtext = (string) $this->element['validationtext'];

        $attributes = [
            !empty($this->class) ? 'class="form-control ' . $this->class . '"' : 'class="form-control"',
            !empty($this->size) ? 'size="' . $this->size . '"' : '',
            !empty($description) ? 'aria-describedby="' . ($this->id ?: $this->name) . '-desc"' : '',
            $this->disabled ? 'disabled' : '',
            $this->readonly ? 'readonly' : '',
            $this->renderDataAttributes(),
            '',
            strlen($hint) ? 'placeholder="' . self::escape($hint) . '"' : '',
            $this->onchange ? 'onchange="' . $this->onchange . '"' : '',
            !empty($this->maxLength) ? ' maxlength="' . $this->maxLength . '"' : '',
            $this->required ? 'required' : '',
            !empty($this->autocomplete) ? 'autocomplete="' . $this->autocomplete . '"' : '',
            $this->autofocus ? 'autofocus' : '',
            $this->spellcheck ? '' : 'spellcheck="false"',
            !empty($this->inputmode) ? ' inputmode="' . $this->inputmode . '"' : '',
            '',
            !empty($pattern) ? 'pattern="' . $pattern . '"' : '',
            !empty($validationtext) ? 'data-validation-text="' . self::escape(Container::translator()->t($validationtext)) . '"' : '',
        ];

        return "\n\n    \n    <input\n"
            . "        type=\"text\"\n"
            . '        name="' . $this->name . "\"\n"
            . '        id="' . $this->id . "\"\n"
            . '        value="' . self::escape($this->value) . "\"\n"
            . '                ' . implode(' ', $attributes) . ">\n"
            . "\n    \n\n";
    }
}
