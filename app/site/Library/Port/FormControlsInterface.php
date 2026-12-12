<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Port;

defined('ABSPATH') || exit;

/**
 * The control of a form field - its input, select or text area - printed where a template
 * stands. A template hands the field over with $this->showControl() of the view context, never
 * the markup: the control is markup a form engine made from the XML of the form and escaped
 * itself (the value, the options, the hint), and no text a template could hand in as a string
 * (documentation_internal/concepts/output-contract.md, "The control of a form field").
 *
 * - Joomla prints the control as the field renders it, byte for byte: the fields of Joomla's
 *   Form, and those of the engine of the Library (Platform\Joomla\JoomlaFormControls).
 * - WordPress takes only a field of the engine (Form\Field) and prints its control through
 *   wp_kses() with the elements and attributes the engine writes (the adapter of the plugin).
 *
 * Anything else - a string, a stand-in which reads like a field - is refused: the context
 * cannot become a way to print markup nobody escaped.
 */
interface FormControlsInterface
{
    /**
     * Prints the control of a field.
     *
     * @param object      $field   a field of a form of the platform: $field->input is its control
     * @param string|null $errorId the id of the error printed below the control: the control
     *                             says it is invalid and names the error (Helper\FieldMarkup)
     *
     * @throws \InvalidArgumentException for anything which is no field of a form of the platform
     */
    public function show(object $field, ?string $errorId = null): void;
}
