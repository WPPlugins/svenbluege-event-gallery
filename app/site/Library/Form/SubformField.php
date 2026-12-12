<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Form;

use Svenbluege\Eventgallery\Vendor\Joomla\Registry\Registry;
use Svenbluege\Component\Eventgallery\Site\Library\Common\Quoted;
use Svenbluege\Component\Eventgallery\Site\Library\Container;

defined('ABSPATH') || exit;

/**
 * Joomla's subform (type subform) with several rows and the layout
 * joomla.form.field.subform.repeatable: the rules of a promotion, its codes. The inner form is the
 * `<form>` of the XML of the field.
 *
 * - The control is Joomla's layout byte for byte: the hidden input which posts an empty list, the
 *   web component `joomla-field-subform` with the add button of the header, one
 *   `.subform-repeatable-group` per row - its add and remove buttons and the fields of the inner
 *   form below the control of the row (`jform[codes][codes0][code]`) - and the `<template>` of a
 *   new row (`codesX`), which the host of the platform clones (WordPressBackendHost.js).
 * - A value is the list of the rows; a JSON text is read as its rows, as Joomla reads it.
 * - filter() and validate() run every row through the inner form, as Joomla's SubformField and
 *   its rule `subform` do. A row which is no list is left out: Joomla's form fails on it.
 *
 * Left out, because no form of ours names them: a subform of one row, the moving of a row and
 * the rows grouped by fieldset (an exception which names them), and a form of a file
 * (`formsource`).
 */
final class SubformField extends Field
{
    protected $type = 'Subform';

    /** The one layout the engine draws. */
    private const LAYOUT = 'joomla.form.field.subform.repeatable';

    protected function valueOf($value)
    {
        // SubformField::setup(): a text which is not empty is JSON (the default of the XML), and
        // what is no JSON is null; an empty text stays as it is
        return $value && is_string($value) ? json_decode($value, true) : $value;
    }

    protected function control(): string
    {
        $buttons = $this->buttons();
        $min = (int) (string) $this->element['min'];
        $max = (string) $this->element['max'] !== '' ? max(1, (int) (string) $this->element['max']) : 1000;
        $class = $this->class !== '' ? ' ' . $this->class : '';
        $add = Container::translator()->t('JGLOBAL_FIELD_ADD');

        $html = '<input name="' . $this->name . '" type="hidden" value="">'
            . "\n<div class=\"subform-repeatable-wrapper subform-layout\">\n"
            . '    <joomla-field-subform class="subform-repeatable' . $class . '" name="' . $this->name . "\"\n"
            . "        button-add=\".group-add\" button-remove=\".group-remove\" button-move=\"\"\n"
            . '        repeatable-element=".subform-repeatable-group" minimum="' . $min . '" maximum="' . $max . "\">\n"
            . '        ';
        if (!empty($buttons['add'])) {
            $html .= "        <div class=\"btn-toolbar\">\n"
                . "            <div class=\"btn-group\">\n"
                . '                <button type="button" class="group-add btn btn-sm button btn-success" aria-label="' . $add . "\">\n"
                . "                    <span class=\"icon-plus icon-white\" aria-hidden=\"true\"></span>\n"
                . "                </button>\n"
                . "            </div>\n"
                . "        </div>\n"
                . '        ';
        }
        $html .= '    ';

        $rows = $this->value ? array_values((array) $this->value) : [];
        $count = max($min, min(count($rows), $max));
        for ($i = 0; $i < $count; $i++) {
            $form = $this->subform($this->name . '[' . $this->fieldname . $i . ']');
            if (!empty($rows[$i])) {
                $form->bind($rows[$i]);
            }
            $html .= $this->section($form, $this->fieldname . $i, $buttons);
        }

        return $html . '    '
            . '    <template class="subform-repeatable-template-section hidden">'
            . trim($this->section($this->subform($this->name . '[' . $this->fieldname . 'X]'), $this->fieldname . 'X', $buttons))
            . "</template>\n"
            . '    '
            . "    </joomla-field-subform>\n"
            . "</div>\n";
    }

    /**
     * The values of the rows, each through the filter of the inner form, by the keys of the rows; a
     * field with a filter of its own goes through that one. A JSON text is read as the rows, one
     * which is none is null.
     */
    public function filter($value, $group = null, $input = null)
    {
        if ((string) $this->element['filter'] !== '') {
            return parent::filter($value, $group, $input);
        }
        if ($value && is_string($value)) {
            $value = json_decode($value, true);
            if (!$value) {
                return null;
            }
        }

        $filtered = [];
        foreach (is_array($value) || is_object($value) ? $value : [] as $key => $row) {
            $row = self::listOf($row);
            // a row which is no list is nobody's input
            if ($row !== null) {
                $filtered[$key] = $this->subform()->filter($row);
            }
        }

        return $filtered;
    }

    /**
     * The rules of the field, then every row through the inner form (Joomla's rule `subform`): the
     * first error of the first row which fails.
     */
    public function validate($value, $group = null, $input = null)
    {
        $result = parent::validate($value, $group, $input);
        if ($result !== true || $value === null) {
            return $result;
        }

        foreach (is_array($value) || is_object($value) ? $value : [] as $row) {
            $row = self::listOf($row);
            if ($row === null) {
                continue;
            }
            $form = $this->subform();
            if (!$form->validate($row)) {
                return $form->getErrors()[0] ?? new \UnexpectedValueException(Container::translator()->t('COM_EVENTGALLERY_CHECKOUT_FIELD_INVALID', $this->translatedLabel()));
            }
        }

        return true;
    }

    /**
     * The buttons of the XML (`add,remove`), as SubformField reads them; all three without the
     * attribute. Moving is left out.
     *
     * @return array<string, bool>
     */
    private function buttons(): array
    {
        $layout = (string) $this->element['layout'];
        if (!$this->multiple || $layout !== self::LAYOUT || (string) $this->element['groupByFieldset'] === 'true') {
            throw new \UnexpectedValueException('The field ' . json_encode($this->fieldname, Quoted::FLAGS) . ' is a subform the form engine does not draw: only several rows with the layout joomla.form.field.subform.repeatable.');
        }
        $buttons = ['add' => true, 'remove' => true, 'move' => true];
        $named = (string) $this->element['buttons'];
        if ($named !== '') {
            $buttons = array_merge(['add' => false, 'remove' => false, 'move' => false], array_fill_keys(array_filter(explode(',', $named)), true));
        }
        if ($buttons['move']) {
            throw new \UnexpectedValueException('The field ' . json_encode($this->fieldname, Quoted::FLAGS) . ' moves its rows, which the form engine does not draw.');
        }

        return $buttons;
    }

    /**
     * A row as the layout joomla.form.field.subform.repeatable.section prints it: the group with the
     * name of the field and of the row, its buttons, the fields of the inner form.
     *
     * @param array<string, bool> $buttons
     */
    private function section(Form $form, string $group, array $buttons): string
    {
        $translator = Container::translator();
        $html = "\n" . '<div class="subform-repeatable-group" data-base-name="' . $this->fieldname . '" data-group="' . $group . "\">\n"
            . '    ';
        if ($buttons !== []) {
            $html .= "    <div class=\"btn-toolbar text-end\">\n"
                . "        <div class=\"btn-group\">\n"
                . '            ';
            if (!empty($buttons['add'])) {
                $html .= '<button type="button" class="group-add btn btn-sm btn-success" aria-label="' . $translator->t('JGLOBAL_FIELD_ADD')
                    . '"><span class="icon-plus icon-white" aria-hidden="true"></span> </button>';
            }
            $html .= '            ';
            if (!empty($buttons['remove'])) {
                $html .= '<button type="button" class="group-remove btn btn-sm btn-danger" aria-label="' . $translator->t('JGLOBAL_FIELD_REMOVE')
                    . '"><span class="icon-minus icon-white" aria-hidden="true"></span> </button>';
            }
            $html .= '            '
                . "        </div>\n"
                . "    </div>\n"
                . '    ';
        }
        $html .= "\n";
        foreach ($form->getFieldset() as $field) {
            $html .= '    ' . $field->renderField();
        }

        return $html . "</div>\n";
    }

    /**
     * The inner form, below the control of a row; the one of the template (`codesX`) for a filter
     * and a check, as Joomla's loadSubForm() makes it.
     */
    private function subform(?string $control = null): Form
    {
        $form = new Form('subform.' . $this->fieldname, ['control' => $control ?? $this->name . '[' . $this->fieldname . 'X]']);
        if (!isset($this->element->form) || !$form->load((string) $this->element->form->asXML())) {
            throw new \UnexpectedValueException('The subform ' . json_encode($this->fieldname, Quoted::FLAGS) . ' has no form in its XML.');
        }

        return $form;
    }

    /** @return array<string, mixed>|null a row as a list, null for one which is none */
    private static function listOf($row): ?array
    {
        if (is_array($row)) {
            return $row;
        }

        return is_object($row) ? (new Registry($row))->toArray() : null;
    }
}
