<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Admin;

use Svenbluege\Component\Eventgallery\Site\Library\Form\Form;

defined('ABSPATH') || exit;

/**
 * The fields of a form of the backend as the form engine renders them (Form::renderFieldset(),
 * renderField(): Joomla's markup of a field with its label, its control and its hint), printed
 * through wp_kses() with what the engine writes for them (ALLOWED). It is the escape the directory
 * of WordPress.org reads where a field is printed, and a second fence: an element or an attribute
 * the engine does not write - an event handler, a script - does not reach the page. For what the
 * engine writes it changes nothing but the white space between the attributes of a tag
 * (BackendFormKsesTest holds the forms of a watermark, an event, an image, the options and the
 * shop to it).
 * architecture/wordpress-backend.md, "Forms".
 */
final class FormMarkup
{
    /** The attributes every element of a rendered field may carry. */
    private const COMMON = [
        'id' => true, 'class' => true, 'hidden' => true, 'data-*' => true, 'role' => true, 'tabindex' => true, 'title' => true,
        'aria-describedby' => true, 'aria-hidden' => true, 'aria-label' => true, 'aria-labelledby' => true, 'aria-required' => true,
        'aria-invalid' => true, 'aria-controls' => true, 'aria-selected' => true, 'aria-haspopup' => true, 'aria-live' => true,
    ];

    /** The attributes of a control. */
    private const CONTROL = self::COMMON + [
        'name' => true, 'required' => true, 'disabled' => true, 'readonly' => true, 'autofocus' => true, 'autocomplete' => true,
    ];

    /** The attributes of a shape of the glyphs of the language switcher and the pictures of the layouts. */
    private const SHAPE = [
        'fill' => true, 'stroke' => true, 'stroke-width' => true, 'stroke-linecap' => true, 'stroke-linejoin' => true, 'opacity' => true,
    ];

    /**
     * The elements and attributes of a rendered field of the engine: the control group, its label
     * and its hint, the controls (Form\*Field), the switcher and the buttons of a radio field, the
     * input group of an amount and of a password, the picker of a media field with its preview and
     * its buttons, the rows of a subform with their buttons and the template of a new row, the
 * language switcher of a localizable text (its pills, glyphs and count), the
     * source of an event (its segments, the list of links, the link to the accounts), the note and
     * the spacer between fields, the plain lines of the breakpoint editor and the pictures of the
     * layouts. An address is checked as wp_kses() checks every link.
     */
    public const ALLOWED = [
        'div' => self::COMMON,
        'label' => self::COMMON + ['for' => true],
        'span' => self::COMMON,
        'small' => self::COMMON,
        'strong' => self::COMMON,
        'p' => self::COMMON,
        // the headings of a note: h2 for the sections of the options (Admin\OptionsScreen)
        'h2' => self::COMMON,
        'h3' => self::COMMON,
        'h4' => self::COMMON,
        'hr' => self::COMMON,
        'ul' => self::COMMON,
        'ol' => self::COMMON,
        'li' => self::COMMON,
        // a link of a control: the way to the accounts of a source, "Manage groups" of a format
        'a' => ['href' => true, 'class' => true, 'data-*' => true],
        'fieldset' => self::COMMON,
        'legend' => self::COMMON,
        'input' => self::CONTROL + [
            'type' => true, 'value' => true, 'placeholder' => true, 'size' => true, 'maxlength' => true, 'pattern' => true,
            'inputmode' => true, 'spellcheck' => true, 'checked' => true, 'multiple' => true, 'min' => true, 'max' => true, 'step' => true,
        ],
        'textarea' => self::CONTROL + ['placeholder' => true, 'rows' => true, 'cols' => true, 'maxlength' => true, 'spellcheck' => true],
        'select' => self::CONTROL + ['size' => true, 'multiple' => true],
        'optgroup' => ['id' => true, 'label' => true],
        // data-*: the display name of a format group for "How buyers see it"
        'option' => ['value' => true, 'selected' => true, 'disabled' => true, 'data-*' => true],
        'button' => self::COMMON + ['type' => true, 'disabled' => true, 'aria-pressed' => true],
        // the rows of a subform (the rules and the codes of a promotion): Joomla's web component,
        // which the host of the platform brings to life, and the template of a new row
        'joomla-field-subform' => self::COMMON + [
            'name' => true, 'button-add' => true, 'button-remove' => true, 'button-move' => true, 'repeatable-element' => true,
            'minimum' => true, 'maximum' => true,
        ],
        'template' => self::COMMON,
        'img' => self::COMMON + ['src' => true, 'alt' => true, 'width' => true, 'height' => true, 'loading' => true],
        'svg' => self::COMMON + self::SHAPE + ['width' => true, 'height' => true, 'viewbox' => true, 'focusable' => true],
        'path' => self::SHAPE + ['d' => true],
        'rect' => self::SHAPE + ['x' => true, 'y' => true, 'width' => true, 'height' => true, 'rx' => true],
        'circle' => self::SHAPE + ['cx' => true, 'cy' => true, 'r' => true],
    ];

    /** Only a form of the engine prints its fields here: no string, no object which reads like one. */
    public static function formOfTheEngine(object $form): Form
    {
        if (!$form instanceof Form) {
            throw new \InvalidArgumentException('The fields are printed for a form of the engine, not for ' . esc_html(\get_class($form)) . '.');
        }

        return $form;
    }
}
