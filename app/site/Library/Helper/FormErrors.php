<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Helper;

use Svenbluege\Eventgallery\Vendor\Joomla\Registry\Registry;
use Svenbluege\Component\Eventgallery\Site\Library\Container;

defined('ABSPATH') || exit;

/**
 * The errors of a form of the frontend field by field, in words a buyer understands.
 *
 * Joomla's Form::validate() keeps a list of exceptions which say "Field required: First Name" or
 * "Invalid field: Email" and do not say which field they belong to, so the page could only print
 * them as a list at the top and mark no field. This names the field of every error: a required
 * field left empty says "Please fill in ..." (a list "Please choose ..."), a field with a rule
 * says the `message` of its form XML, any other refusal "Please check ...". The change page of
 * the checkout shows the messages at the top and below their fields
 * (snippets/form/field.php, FieldMarkup::withError()).
 *
 * The sentences take a list of the fields which failed, so they are the same for a form of
 * Joomla and for one of the engine of the WordPress edition (Form\Form); of() finds that list in
 * a form of either.
 */
class FormErrors
{
    /** the fields which are a choice, not a text */
    const CHOICE_TYPES = ['countries', 'states', 'list', 'radio', 'checkboxes'];

    /**
     * Validates every field of the form on its own with its rules (the field's validate(), which
     * Joomla's FormField and Form\Field have alike) and names the ones which are not valid.
     *
     * @param object $form Joomla's Form or a Form\Form, bound or not
     * @param array  $data the data to check, as the request sent it
     *
     * @return FieldError[] one per field which is not valid, in the order of the form
     */
    public static function of(object $form, array $data): array
    {
        $input = new Registry($data);
        $failing = [];

        foreach ($form->getFieldset() as $field) {
            $value = $input->get($field->fieldname);

            try {
                $result = $field->validate($value, null, $input);
            } catch (\UnexpectedValueException $e) {
                // a rule which does not exist: not the buyer's mistake, the form reports it
                continue;
            }

            if ($result instanceof \Exception) {
                $failing[] = [$field, $value];
            }
        }

        return self::ofFields($failing);
    }

    /**
     * @param array<int, array{0: object, 1: mixed}> $failing each field which is not valid (a
     *        field of either form: `fieldname`, `required`, `type`, getAttribute()) with the value
     *        it was given
     *
     * @return FieldError[] in the order of the list
     */
    public static function ofFields(array $failing): array
    {
        $errors = [];
        foreach ($failing as [$field, $value]) {
            $errors[] = new FieldError($field->fieldname, self::message($field, $value));
        }

        return $errors;
    }

    private static function message(object $field, $value): string
    {
        $label = Container::translator()->t((string) $field->getAttribute('label', $field->fieldname));

        if ($field->required && ($value === null || $value === '')) {
            $key = in_array(strtolower((string) $field->type), self::CHOICE_TYPES, true)
                ? 'COM_EVENTGALLERY_CHECKOUT_FIELD_REQUIRED_CHOICE'
                : 'COM_EVENTGALLERY_CHECKOUT_FIELD_REQUIRED';

            return Container::translator()->t($key, $label);
        }

        // the sentence of the form XML; a rule like Joomla's email rule throws a text of its own
        if ((string) $field->getAttribute('message', '') !== '') {
            return Container::translator()->t((string) $field->getAttribute('message'));
        }

        return Container::translator()->t('COM_EVENTGALLERY_CHECKOUT_FIELD_INVALID', $label);
    }
}
