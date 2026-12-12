<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Form;

use Svenbluege\Component\Eventgallery\Site\Library\Container;

defined('ABSPATH') || exit;

/**
 * Joomla's password (type password): the layout joomla.form.field.password - an input group with
 * the input of the type password and the button which shows the password (the script of the
 * platform toggles it: Joomla's field.passwordview, the host of the backend on WordPress). The
 * strength meter, the rules under it and the lock are left out: no form of ours names them.
 *
 * The input carries the minimum length of a password as data-min-length, as Joomla's does: 12,
 * Joomla's default for its users, which only the strength meter reads. The words of the button
 * are escaped, where Joomla's layout prints them as they are: the same bytes for the words of a
 * language file, and no markup of a language file reaches the control. A secret (SecretField) is
 * this password which never shows its value.
 */
class PasswordField extends Field
{
    protected $type = 'Password';

    /** The value the input shows. */
    protected function shownValue(): string
    {
        return is_scalar($this->value) ? (string) $this->value : '';
    }

    /** Joomla's default of the minimum length of a password (com_users, minimum_length). */
    private const MIN_LENGTH = 12;

    protected function control(): string
    {
        $maxLength = (string) $this->element['maxlength'] !== '' ? (int) (string) $this->element['maxlength'] : 99;
        $hint = $this->translatedHint();
        $describedBy = $this->translatedDescription() !== '' ? ($this->id ?: $this->name) . '-desc' : '';

        $attributes = [
            strlen($hint) ? 'placeholder="' . self::escape($hint) . '"' : '',
            !empty($this->autocomplete) ? 'autocomplete="' . $this->autocomplete . '"' : '',
            !empty($this->class) ? 'class="form-control ' . $this->class . '"' : 'class="form-control"',
            $describedBy !== '' ? 'aria-describedby="' . $describedBy . '"' : '',
            $this->readonly ? 'readonly' : '',
            $this->disabled ? 'disabled' : '',
            !empty($this->size) ? 'size="' . $this->size . '"' : '',
            !empty($maxLength) ? 'maxlength="' . $maxLength . '"' : '',
            $this->required ? 'required' : '',
            $this->autofocus ? 'autofocus' : '',
            'data-min-length="' . self::MIN_LENGTH . '"',
            '',
            '',
            '',
            '',
            '',
            $this->renderDataAttributes(),
        ];

        return "\n<div class=\"password-group\">\n"
            . "    <div class=\"input-group\">\n"
            . "        <input\n"
            . "            type=\"password\"\n"
            . '            name="' . $this->name . "\"\n"
            . '            id="' . $this->id . "\"\n"
            . '            value="' . self::escape($this->shownValue()) . "\"\n"
            . '            ' . implode(' ', $attributes) . ">\n"
            . "                <button type=\"button\" class=\"btn btn-secondary input-password-toggle\">\n"
            . "            <span class=\"icon-eye icon-fw\" aria-hidden=\"true\"></span>\n"
            . '            <span class="visually-hidden">' . self::escape(Container::translator()->t('JSHOWPASSWORD')) . "</span>\n"
            . "        </button>\n"
            . "            </div>\n"
            . '</div>';
    }
}
