<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Administrator\Library\Method;

defined('ABSPATH') || exit;

/**
 * What the form of a payment method, a shipping method or a surcharge shows beside its fields, on
 * both platforms: whether the provider is known, the cards of the provider, the fields of
 * Availability and the stored settings as the technical details. The form is the one of the
 * platform (Joomla's Form or the form engine), with the fieldsets the provider added
 * (onPrepareAdminForm()). See documentation_internal/concepts/method-screens.md, "The form".
 */
final class MethodFormData
{
    /** The fieldsets of the form of the component; every other fieldset is the provider's. */
    private const OWN = ['basics', 'pricing', 'availability', 'publishing'];

    /**
     * The properties of the form view, and the hint of the provider field set on the form: a
     * surcharge says how it decides, a saved method that its provider is fixed.
     *
     * @param object $form the form with the fields of the provider and the data of the record
     * @param string $kind payment, shipping or surcharge
     * @param object $item the stored record; id 0 for a new one
     *
     * @return array{isNew: bool, hasProvider: bool, providerFieldsets: string[], availabilityFields: string[], technical: string}
     */
    public static function of(object $form, string $kind, object $item): array
    {
        $isNew = (int)($item->id ?? 0) < 1;
        $availability = self::fieldNames($form, 'availability');
        $provider = [];

        foreach (array_keys($form->getFieldsets()) as $name) {
            if (in_array($name, self::OWN, true)) {
                continue;
            }
            $fields = self::fieldNames($form, (string)$name);
            // the Mixed shipping plugin names the carts it fits: they answer the question of Availability
            $carts = array_filter($fields, static fn($field) => str_starts_with($field, 'supportedBasketTypes_'));
            if ($fields !== [] && count($carts) === count($fields)) {
                $availability = array_merge($availability, $fields);
                continue;
            }
            $provider[] = (string)$name;
        }

        if ($kind === 'surcharge') {
            $form->setFieldAttribute('classname', 'description', 'COM_EVENTGALLERY_SURCHARGE_CLASSNAME_DESCRIPTION');
        }
        if (!$isNew) {
            $form->setFieldAttribute('classname', 'description', 'COM_EVENTGALLERY_METHOD_CLASSNAME_LOCKED');
        }

        return [
            'isNew' => $isNew,
            // a saved method always knows its provider, a new one once it is chosen
            'hasProvider' => !$isNew || (string)$form->getValue('classname') !== '',
            'providerFieldsets' => $provider,
            'availabilityFields' => $availability,
            'technical' => $isNew ? '' : MethodListData::maskedData((string)($item->data ?? '')),
        ];
    }

    /**
     * @return string[] the names of the fields of a fieldset, in their order
     */
    private static function fieldNames(object $form, string $fieldset): array
    {
        return array_map(static fn($field) => (string)$field->fieldname, array_values($form->getFieldset($fieldset)));
    }
}
