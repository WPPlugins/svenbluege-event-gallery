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
use Svenbluege\Component\Eventgallery\Site\Library\Methods\MethodRegistry;

defined('ABSPATH') || exit;

/**
 * The provider of a payment method, shipping method or surcharge (type methodsclass): a working
 * class of the kind of the folder `plugin_folder`.
 *
 *   <field name="classname" type="methodsclass" plugin_folder="eventgallery_pay"
 *          reload_task="paymentmethod.reload" required="true" ... />
 *
 * A new method gets a select of the providers of the kind (MethodRegistry::providersOf()), named
 * as the lists name them; its change reloads the form with the task `reload_task`
 * (media/backend/js/MethodForm.js), so that the provider's fields are on the page before the first
 * save. With one provider only, that one is chosen. A saved method (the field id of its form is
 * above 0) shows its provider read-only and posts the stored class unchanged; a class which is no
 * provider of the kind (its plugin is missing or switched off) is "Provider missing", and the field
 * neither loads nor asks it. The Joomla field of the component is a shell over markup()
 * (concepts/method-screens.md, "The provider first").
 */
final class MethodsclassField extends Field
{
    protected $type = 'methodsclass';

    protected function control(): string
    {
        $id = $this->form !== null ? $this->form->getValue('id') : null;

        return self::markup($this->name, $this->id, $this->value, is_scalar($id) && (int) $id > 0, [
            'describedBy' => !empty($this->description),
            'required' => $this->required,
            'folder' => (string) $this->element['plugin_folder'],
            'reloadTask' => (string) $this->element['reload_task'],
        ]);
    }

    /**
     * @param mixed $value the class of the provider
     * @param bool  $saved the method is saved: its provider is read-only
     * @param array{describedBy?: bool, required?: bool, folder?: string, reloadTask?: string} $flags
     *        whether a help names the control (`<id>-desc`), whether a provider is required, the
     *        folder of the plugins of the kind and the task which reloads the form
     */
    public static function markup(string $name, string $id, $value, bool $saved, array $flags): string
    {
        $translator = Container::translator();
        $describedBy = !empty($flags['describedBy']) ? ' aria-describedby="' . $id . '-desc"' : '';
        $value = is_scalar($value) ? (string) $value : '';
        $classes = Container::get(MethodRegistry::class)->providersOf((string) ($flags['folder'] ?? ''));

        if ($saved) {
            $text = in_array($value, $classes, true) ? MethodRegistry::providerName($value) : $translator->t('COM_EVENTGALLERY_METHOD_PROVIDER_MISSING', $value);

            return '<input type="hidden" name="' . $name . '" value="' . self::escape($value, ENT_QUOTES) . '">'
                . '<input type="text" class="form-control" id="' . $id . '" value="' . self::escape($text, ENT_QUOTES) . '" readonly' . $describedBy . ' data-eg-method-provider-locked>';
        }

        $required = !empty($flags['required']) ? ' required aria-required="true"' : '';

        $options = '';
        if (count($classes) !== 1) {
            $options .= '<option value="">' . $translator->t('COM_EVENTGALLERY_METHOD_PROVIDER_CHOOSE') . '</option>';
        }
        foreach ($classes as $class) {
            $selected = ($class === $value || count($classes) === 1) ? ' selected' : '';
            $options .= '<option value="' . self::escape($class, ENT_QUOTES) . '"' . $selected . '>' . self::escape(MethodRegistry::providerName($class), ENT_QUOTES) . '</option>';
        }

        return '<select class="form-select" name="' . $name . '" id="' . $id . '"' . $required . $describedBy
            . ' data-eg-method-provider data-eg-reload-task="' . self::escape((string) ($flags['reloadTask'] ?? ''), ENT_QUOTES) . '">' . $options . '</select>';
    }
}
