<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Platform;

use Svenbluege\Component\Eventgallery\Site\Library\Form\Field;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\FieldMarkup;
use Svenbluege\Component\Eventgallery\Site\Library\Port\FormControlsInterface;

defined('ABSPATH') || exit;

/**
 * The control of a form field, on WordPress (Port\FormControlsInterface): only a field of the
 * form engine of the Library (Form\Field), which wrote the control from the XML of the form and
 * escaped its value, its options and its hint itself.
 *
 * It is printed through wp_kses() with what the engine writes (ALLOWED): the escape the
 * directory of WordPress.org reads where the control is printed, and a second fence - an
 * element or an attribute the engine does not write, an event handler among them, does not
 * reach the page. wp_kses_post(), the context of a text an editor wrote, would drop the input
 * itself. The list is no context: a template cannot hand it a string, only a field.
 */
final class WordPressFormControls implements FormControlsInterface
{
    /** The attributes every control of the engine may carry. */
    private const COMMON = [
        'id' => true, 'name' => true, 'class' => true, 'required' => true, 'disabled' => true, 'readonly' => true,
        'autofocus' => true, 'autocomplete' => true, 'aria-required' => true, 'aria-describedby' => true,
        'aria-invalid' => true, 'data-*' => true,
    ];

    /**
     * The elements and attributes of the controls of the engine (Form\*Field, Form\SelectMarkup):
     * the inputs, the text area, the selects of the country and the state, and the box around a
     * checkbox.
     */
    private const ALLOWED = [
        'input' => self::COMMON + [
            'type' => true, 'value' => true, 'placeholder' => true, 'size' => true, 'maxlength' => true, 'pattern' => true,
            'inputmode' => true, 'spellcheck' => true, 'checked' => true, 'multiple' => true,
        ],
        'textarea' => self::COMMON + ['placeholder' => true, 'rows' => true, 'cols' => true, 'maxlength' => true],
        'select' => self::COMMON + ['size' => true, 'multiple' => true],
        'optgroup' => ['id' => true, 'label' => true],
        'option' => ['value' => true, 'selected' => true],
        'div' => ['class' => true],
    ];

    public function show(object $field, ?string $errorId = null): void
    {
        if (!$field instanceof Field) {
            throw new \InvalidArgumentException('A control is printed for a field of the form engine, not for ' . esc_html(\get_class($field)) . '.');
        }

        $control = (string) $field->input;
        echo wp_kses($errorId === null ? $control : FieldMarkup::withError($control, $errorId), self::ALLOWED);
    }
}
