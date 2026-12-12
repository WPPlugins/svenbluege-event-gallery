<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Form;

use Svenbluege\Component\Eventgallery\Site\Library\Common\Quoted;
use Svenbluege\Component\Eventgallery\Site\Library\Container;

defined('ABSPATH') || exit;

/**
 * Joomla's list (type list): the layout joomla.form.field.list over select.genericlist, the
 * Bootstrap class form-select. A read-only list is a disabled select without a name and a
 * hidden input which sends the value; a disabled one sends nothing.
 *
 * The options are the ones of the XML as ListField::getOptions() makes them: a `header` first,
 * the text translated with Joomla's alternative key `<TEXT>_<FIELDNAME>` where the language has
 * it, `disabled`, `class`, `onclick` and the showon of an option. `requires` (a feature of a
 * Joomla site) and `useglobal` (the options of a Joomla component) are left out: no form of ours
 * names them.
 *
 * The layout joomla.form.field.list-fancy-select is Joomla's web component, which wraps the select
 * with a search over the options; that control is the platform's, and the engine prints the select
 * of the list layout for it. A list with the layout of the switcher of a radio is that switcher,
 * as Joomla draws it.
 */
class ListField extends Field
{
    protected $type = 'List';

    /** The layouts of the XML which the engine draws as a select; another one is an exception. */
    private const LAYOUTS = ['joomla.form.field.list', 'joomla.form.field.list-fancy-select'];

    /** The layout of the yes/no switch of the backend. */
    protected const SWITCHER = 'joomla.form.field.radio.switcher';

    /** @var string the text of the empty first option; '' for none */
    protected $header = '';

    protected function setup(): void
    {
        $this->header = (string) $this->element['header'];
    }

    protected function control(): string
    {
        $layout = (string) $this->element['layout'];
        if ($layout === self::SWITCHER) {
            return $this->switcher();
        }
        if ($layout !== '' && !in_array($layout, self::LAYOUTS, true)) {
            throw new \UnexpectedValueException('The field ' . json_encode($this->fieldname, Quoted::FLAGS) . ' names the layout '
                . json_encode($layout, Quoted::FLAGS) . ', which the form engine does not draw.');
        }

        $description = $this->translatedDescription();
        $attr = !empty($this->class) ? ' class="form-select ' . $this->class . '"' : ' class="form-select"';
        $attr .= !empty($this->size) ? ' size="' . $this->size . '"' : '';
        $attr .= $this->multiple ? ' multiple' : '';
        $attr .= $this->required ? ' required' : '';
        $attr .= $this->autofocus ? ' autofocus' : '';
        $attr .= $this->onchange ? ' onchange="' . $this->onchange . '"' : '';
        $attr .= !empty($description) ? ' aria-describedby="' . ($this->id ?: $this->name) . '-desc"' : '';
        $attr .= $this->renderDataAttributes();
        // a read-only list is a disabled one, so nobody wonders why it does not change
        if ($this->readonly || $this->disabled) {
            $attr .= ' disabled="disabled"';
        }

        $options = $this->options();
        if (!$this->readonly) {
            return SelectMarkup::list($this->name, $this->id, trim($attr), $options, $this->value);
        }

        // without a name, the attributes of the options as select.genericlist writes them when
        // called without its options array
        $html = SelectMarkup::list('', $this->id, trim($attr), array_map(static function (array $option): array {
            unset($option['attr']);

            return $option;
        }, $options), $this->value);
        if ($this->multiple && is_array($this->value)) {
            foreach ($this->value === [] ? [''] : $this->value as $value) {
                $html .= '<input type="hidden" name="' . $this->name . '" value="' . self::escape($value) . '">';
            }

            return $html;
        }

        return $html . '<input type="hidden" id="' . $this->id . '-value" name="' . $this->name . '" value="' . self::escape($this->value) . '">';
    }

    /**
     * The layout joomla.form.field.radio.switcher: a fieldset with the label for a screen reader,
     * one radio and its label per option, the radio of the value checked - an empty value checks
     * the option "0", as the layout does -, and the two spans of the toggle. Read-only or
     * disabled, the switcher is marked disabled. The texts of the options are printed as they
     * are, as there, since they come from the files of the package.
     */
    protected function switcher(): string
    {
        $options = $this->options();
        if ($options === []) {
            return '';
        }

        $value = is_scalar($this->value) ? (string) $this->value : '';
        $attr = 'id="' . $this->id . '"'
            . ($this->onchange ? ' onchange="' . $this->onchange . '"' : '')
            . $this->renderDataAttributes();

        $html = '<fieldset ' . $attr . ">\n"
            . "    <legend class=\"visually-hidden\">\n"
            . '        ' . $this->translatedLabel()
            . "    </legend>\n"
            . '    <div class="switcher' . ($this->readonly || $this->disabled ? ' disabled' : '') . "\">\n"
            . '    ';
        foreach ($options as $i => $option) {
            if (empty($value) && $option[0] == '0') {
                $value = '0';
            }
            $optionValue = (string) $option[0];
            $optionId = $this->id . $i;
            $attributes = $optionValue == $value ? 'checked class="active ' . $this->class . '"' : ($this->class ? 'class="' . $this->class . '"' : '');
            $attributes .= ($optionValue != $value && $this->readonly) || $this->disabled ? ' disabled' : '';

            $html .= '                <input type="radio" id="' . $optionId . '" name="' . $this->name . '" value="'
                . self::escape($optionValue, ENT_QUOTES) . '" ' . $attributes . '>'
                . '        <label for="' . $optionId . '">' . $option[1] . '</label>'
                . '    ';
        }

        return $html . "    <span class=\"toggle-outside\"><span class=\"toggle-inside\"></span></span>\n"
            . "    </div>\n"
            . "</fieldset>\n";
    }

    /**
     * Options as SelectMarkup takes them, from values and texts which a list adds from the site:
     * none of them is disabled, as HTMLHelper's select.option makes them.
     *
     * @param array<int, array{0: string, 1: string}> $choices
     *
     * @return array<int, array{0: string, 1: string, disable: bool, class: string, onclick: string}>
     */
    protected static function asOptions(array $choices): array
    {
        return array_map(static fn (array $choice): array => [$choice[0], $choice[1], 'disable' => false, 'class' => '', 'onclick' => ''], $choices);
    }

    protected function optionValues(): ?array
    {
        return array_map(static fn (array $option): string => (string) $option[0], $this->options());
    }

    /**
     * ListField::getOptions(): the options of the XML, each as SelectMarkup takes it.
     *
     * @return array<int, array{0: string, 1: string, attr?: string, disable: bool, class: string, onclick: string}>
     */
    protected function options(): array
    {
        $translator = Container::translator();
        $fieldname = (string) preg_replace('/[^a-zA-Z0-9_\-]/', '_', $this->fieldname);

        $options = [];
        if (!empty($this->header)) {
            $text = $translator->t($this->header);
            $options[] = ['', trim($text) !== '' ? $text : '', 'disable' => false, 'class' => '', 'onclick' => ''];
        }

        foreach ($this->element->xpath('option') ?: [] as $option) {
            $value = (string) $option['value'];
            $text = trim((string) $option) != '' ? trim((string) $option) : $value;
            // Text::alt(): the key of this field where the language has one
            $key = $translator->has($text . '_' . $fieldname) ? $text . '_' . $fieldname : $text;

            $disabled = (string) $option['disabled'];
            $disabled = ($disabled === 'true' || $disabled === 'disabled' || $disabled === '1');
            $entry = [
                $value,
                $translator->t($key),
                'disable' => $disabled || ($this->readonly && $value != $this->value),
                'class' => (string) $option['class'],
                'onclick' => (string) $option['onclick'],
                'onchange' => (string) $option['onchange'],
            ];
            if ((string) $option['showon'] !== '') {
                $entry['attr'] = " data-showon='" . json_encode(self::showOnConditions((string) $option['showon'], $this->formControl, $this->group)) . "'";
            }
            $options[] = $entry;
        }

        return $options;
    }
}
