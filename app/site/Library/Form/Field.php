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
use Svenbluege\Component\Eventgallery\Site\Library\Format\ScalePricesRule;

defined('ABSPATH') || exit;

/**
 * One field of a form of the engine, made from its XML element and its value.
 *
 * It reads like a field of Joomla to a template: `input` (the control), `id`, `fieldname`,
 * `name`, `type`, `required`, `hidden`, `description`, `value`, `class`, `group`,
 * `formControl` and `getAttribute()`, with Joomla's answers - `class` carries `required` for a
 * required field, `required` follows the attribute as it is when the field is made, `name` and
 * `id` carry the form control and the groups (`jform[params][x]`, `jform_params_x`). A template
 * of the site and an override of one print a field this way, so the engine answers with the
 * same words.
 *
 * The control is the markup the field class of the component prints for the type
 * (site/src/Field), or Joomla's layout for one of Joomla's own types, byte for byte - a page of
 * WordPress and of Joomla print the same form, and the parity test compares the two. A type
 * the engine does not know is drawn as a text field, as Joomla draws one.
 */
abstract class Field
{
    /** the types of the engine by the name of the XML, in lower case */
    private const TYPES = [
        'html5text' => Html5TextField::class,
        'egtextarea' => EgTextareaField::class,
        'countries' => CountriesField::class,
        'states' => StatesField::class,
        'text' => TextField::class,
        'email' => EmailField::class,
        'checkbox' => CheckboxField::class,
        'hidden' => HiddenField::class,
        'list' => ListField::class,
        'radio' => RadioField::class,
        'media' => MediaField::class,
        'amount' => AmountField::class,
        'textarea' => TextareaField::class,
        'number' => NumberField::class,
        'integer' => IntegerField::class,
        'password' => PasswordField::class,
        'note' => NoteField::class,
        'spacer' => SpacerField::class,
        'color' => ColorField::class,
        'usergrouplist' => UsergrouplistField::class,
        'calendar' => CalendarField::class,
        'localizabletext' => LocalizableTextField::class,
        'localizableeditor' => LocalizableEditorField::class,
        'watermark' => WatermarkField::class,
        'imagetypeset' => ImagetypesetField::class,
        'foldertypelist' => FoldertypelistField::class,
        'foldertype' => FoldertypeField::class,
        'flickrauthtoken' => FlickrauthtokenField::class,
        'formvalidationdummy' => FormValidationDummyField::class,
        'breakpointeditor' => BreakpointEditorField::class,
        'layoutpreview' => LayoutPreviewField::class,
        'componentlayout' => ComponentlayoutField::class,
        'eventsfilter' => EventsfilterField::class,
        'category' => CategoryField::class,
        'categoryedit' => CategoryeditField::class,
        'tag' => TagField::class,
        'imagetypegroups' => ImagetypegroupsField::class,
        'imagetypes' => ImagetypesField::class,
        'imagetypesdefault' => ImagetypesdefaultField::class,
        'scalepriceeditor' => ScalepriceeditorField::class,
        'orderstatustypes' => OrderstatustypesField::class,
        'paymentstatustypes' => OrderstatustypesField::class,
        'shippingstatustypes' => OrderstatustypesField::class,
        'orderstatusfilter' => OrderstatusfilterField::class,
        'emailtemplatekeys' => EmailtemplatekeysField::class,
        'language' => LanguageField::class,
        'downloadlogfilter' => DownloadlogfilterField::class,
        'secret' => SecretField::class,
        's3provider' => S3providerField::class,
        'methodsclass' => MethodsclassField::class,
        'sql' => SqlField::class,
        'subform' => SubformField::class,
    ];

    /** @var string the type as Joomla's field class names itself */
    protected $type = 'Text';

    /** @var \SimpleXMLElement */
    protected $element;

    protected $value;
    protected $fieldname = '';
    protected $name = '';
    protected $id = '';
    /** @var string|null the group path of the field, null outside every group */
    protected $group = null;
    /** @var string the form control; '' for none */
    protected $formControl = '';
    protected $multiple = false;
    protected $showon = '';
    protected $labelclass = '';
    protected $parentclass = '';
    protected $pattern = '';
    protected $validationtext = '';
    protected $class = '';
    protected $description = '';
    protected $hint = '';
    protected $autocomplete = '';
    protected $onchange = '';
    protected $onclick = '';
    protected $validate = '';
    protected $default = '';
    protected $required = false;
    protected $disabled = false;
    protected $readonly = false;
    protected $autofocus = false;
    protected $hidden = false;
    protected $spellcheck = true;
    protected $translateLabel = true;
    protected $translateDescription = true;
    protected $translateHint = true;
    protected $size = 0;
    /** @var bool the label only for a screen reader, unless the XML or the options say */
    protected $hiddenLabel = false;
    /** @var bool no help under the control, unless the XML or the options say */
    protected $hiddenDescription = false;

    /** @var array<string, string> the data-* attributes of the XML */
    protected $dataAttributes = [];

    /** @var string|null the control, made on the first ask */
    private $input = null;

    /** @var Form|null the form the field belongs to, as Joomla's field knows its form; null for a field alone */
    protected $form = null;

    /**
     * @param string|null $group   the group path of the field (`<fields name>` around it, joined by dots)
     * @param string      $control the form control; '' for none
     * @param Form|null   $form    the form the field belongs to: a field which shows other values of the form reads them there
     */
    public static function of(\SimpleXMLElement $element, $value, ?string $group = null, string $control = '', ?Form $form = null): self
    {
        $class = self::TYPES[strtolower((string) $element['type'])] ?? TextField::class;

        $field = new $class($element, $value, $group, $control);
        $field->form = $form;

        return $field;
    }

    /**
     * What FormField::setup() reads from the element, in its order.
     */
    final protected function __construct(\SimpleXMLElement $element, $value, ?string $group, string $control)
    {
        $this->element = $element;
        $this->group = $group;
        $this->formControl = $control;
        $this->default = isset($element['value']) ? (string) $element['value'] : $this->default;
        $value = $this->valueOf($value);

        $multiple = (string) $element['multiple'];
        $this->multiple = ($multiple === 'true' || $multiple === 'multiple' || $multiple === '1');
        // a list of values stored as JSON, as Joomla reads it for a field of several values
        $this->value = $multiple !== '' && is_string($value) && is_array(json_decode($value, true)) ? (array) json_decode($value) : $value;

        foreach ($element->attributes() as $key => $attribute) {
            if (strpos($key, 'data-') === 0) {
                $this->dataAttributes[$key] = (string) $attribute;
            }
        }

        $this->fieldname = (string) $element['name'];
        $this->name = $this->nameOf($this->fieldname);
        $this->id = $this->idOf((string) $element['id'], $this->fieldname);
        $this->hint = (string) $element['hint'];
        $this->class = (string) preg_replace('/\s+/', ' ', trim((string) $element['class']));
        $this->description = (string) $element['description'];
        $this->onchange = (string) $element['onchange'];
        $this->onclick = (string) $element['onclick'];
        $this->validate = (string) $element['validate'];
        $this->default = (string) $element['default'];
        foreach (['required', 'disabled', 'readonly', 'autofocus', 'hidden'] as $flag) {
            $set = (string) $element[$flag];
            $this->$flag = ($set === 'true' || $set === $flag || $set === '1');
        }
        $this->autocomplete = (string) $element['autocomplete'];
        foreach (['spellcheck', 'translateHint', 'translateLabel', 'translateDescription'] as $flag) {
            $set = (string) $element[$flag];
            $this->$flag = !($set === 'false' || $set === 'off' || $set === '0');
        }
        foreach (['translate_label' => 'translateLabel', 'translate_description' => 'translateDescription'] as $attribute => $flag) {
            $set = (string) $element[$attribute];
            $this->$flag = $this->$flag && !($set === 'false' || $set === 'off' || $set === '0');
        }
        $this->size = (int) (string) $element['size'];
        $this->labelclass = (string) $element['labelclass'];
        $this->pattern = (string) $element['pattern'];
        $this->validationtext = (string) $element['validationtext'];
        $this->showon = (string) $element['showon'];
        $this->parentclass = (string) $element['parentclass'];

        $this->hidden = $this->hidden || strtolower((string) $element['type']) === 'hidden';
        if ($this->required) {
            $this->class = trim($this->class . ' required');
        }

        $this->setup();
    }

    /** What a type reads from the element besides. */
    protected function setup(): void
    {
    }

    /**
     * The value as the type takes it, before a list stored as JSON is read: Joomla's field
     * classes change it in their setup() before FormField::setup() does.
     *
     * @param mixed $value
     *
     * @return mixed
     */
    protected function valueOf($value)
    {
        return $value;
    }

    /**
     * FormField::getName(): the name below the form control and the groups
     * (`jform[params][name]`), `[]` at the end for a field of several values whose type does
     * not take them in one text.
     */
    private function nameOf(string $fieldname): string
    {
        $name = $this->formControl;
        if ($this->group) {
            $groups = explode('.', $this->group);
            if ($name === '') {
                $name = (string) array_shift($groups);
            }
            foreach ($groups as $group) {
                $name .= '[' . $group . ']';
            }
        }
        $name = $name !== '' ? $name . '[' . $fieldname . ']' : $fieldname;

        // a subform names its rows below its name without [] (SubformField::getName())
        $oneText = ['text', 'textarea', 'email', 'password', 'radio', 'calendar', 'editor', 'hidden', 'subform'];
        if ($this->multiple && !in_array(strtolower((string) $this->element['type']), $oneText, true)) {
            $name .= '[]';
        }

        return $name;
    }

    /**
     * FormField::getId(): the form control, the groups and the id of the XML or else the name,
     * joined by underscores; every character which is no word character becomes an underscore.
     */
    private function idOf(string $fieldId, string $fieldname): string
    {
        $id = $this->formControl;
        if ($this->group) {
            $id .= ($id !== '' ? '_' : '') . str_replace('.', '_', $this->group);
        }
        $id .= ($id !== '' ? '_' : '') . ($fieldId ?: $fieldname);

        return (string) preg_replace('#\W#', '_', $id);
    }

    public function __get($name)
    {
        switch ($name) {
            case 'input':
                if ($this->input === null || $this->input === '') {
                    $this->input = $this->control();
                }

                return $this->input;
            case 'label':
                return $this->labelMarkup();
            case 'title':
                $title = (string) $this->element['label'] !== '' ? (string) $this->element['label'] : (string) $this->element['name'];

                return $this->hidden ? '' : ($this->translateLabel ? Container::translator()->t($title) : $title);
            case 'description':
            case 'hint':
            case 'hidden':
            case 'id':
            case 'name':
            case 'required':
            case 'type':
            case 'validate':
            case 'value':
            case 'class':
            case 'size':
            case 'onchange':
            case 'onclick':
            case 'fieldname':
            case 'disabled':
            case 'readonly':
            case 'autofocus':
            case 'autocomplete':
            case 'spellcheck':
            case 'group':
            case 'formControl':
            case 'multiple':
            case 'labelclass':
            case 'showon':
            case 'parentclass':
            case 'pattern':
            case 'validationtext':
                return $this->$name;
        }

        return array_key_exists((string) $name, $this->dataAttributes) ? $this->dataAttributes[$name] : null;
    }

    /**
     * The field with its label and its help, as FormField::renderField() prints it through the
     * layouts joomla.form.renderfield and joomla.form.renderlabel: the control group with the
     * `class` of the options and the `parentclass` of the XML, the conditions of showon as
     * `data-showon`, the label (only for a screen reader with `hiddenLabel`), the control and
     * the help (left out with `hiddenDescription`). A hidden field is its control alone. The
     * label and the help are the translated texts of the XML, printed as they are, as Joomla
     * prints them.
     *
     * @param array{class?: string, hiddenLabel?: bool, hiddenDescription?: bool, descClass?: string} $options
     */
    public function renderField(array $options = []): string
    {
        if ($this->hidden) {
            return $this->control();
        }

        $options['class'] = $options['class'] ?? '';
        $options['rel'] = '';
        foreach (['hiddenLabel', 'hiddenDescription'] as $option) {
            if (empty($options[$option])) {
                $attribute = $this->getAttribute($option);
                $options[$option] = $attribute ? $attribute == 'true' : $this->$option;
            }
        }

        $optionShowOn = false;
        foreach ($this->element->xpath('option') ?: [] as $option) {
            if ((string) $option['showon']) {
                $optionShowOn = true;
                break;
            }
        }
        if ($this->showon || $optionShowOn) {
            $options['rel'] = ' data-showon=\'' . json_encode(self::showOnConditions($this->showon, $this->formControl, $this->group)) . '\'';
        }

        $class = empty($options['class']) ? '' : ' ' . $options['class'];
        $class .= !empty($this->parentclass) ? ' ' . $this->parentclass : '';
        $rel = empty($options['rel']) ? '' : ' ' . $options['rel'];
        $description = $this->translatedDescription();
        $descClass = (string) ($options['descClass'] ?? '');

        $html = '<div class="control-group' . $class . '"' . $rel . ">\n"
            . '            <div class="' . (!empty($options['hiddenLabel']) ? 'visually-hidden' : 'control-label') . '">' . $this->labelMarkup() . "</div>\n"
            . "        <div class=\"controls\">\n"
            . '        ' . $this->control()
            . '        ';
        if (empty($options['hiddenDescription']) && !empty($description)) {
            $html .= '            <div id="' . $this->id . '-desc" class="' . $descClass . "\">\n"
                . "                <small class=\"form-text\">\n"
                . '                    ' . $description
                . "                </small>\n"
                . "            </div>\n"
                . '        ';
        }

        return $html . "    </div>\n</div>\n";
    }

    /**
     * FormHelper::parseShowOnConditions(): the conditions of a showon attribute for the script
     * of the platform - the field each one looks at, by its name below the form control and
     * the groups (`.name` from the top of the form, `group.name` below the control), the values,
     * `=` or `!=` (for `!:`), and the `AND` or `OR` which joins it to the one before.
     *
     * @return array<int, array{field: string, values: string[], sign: string, op: string}>
     */
    public static function showOnConditions(string $showOn, string $formControl = '', ?string $group = null): array
    {
        if ($showOn === '') {
            return [];
        }

        $formPath = $formControl;
        if ($group) {
            $groups = explode('.', $group);
            if ($formPath === '') {
                $formPath = (string) array_shift($groups);
            }
            foreach ($groups as $name) {
                $formPath .= '[' . $name . ']';
            }
        }

        $conditions = [];
        $op = '';
        foreach (preg_split('#(\[AND\]|\[OR\])#', $showOn, -1, PREG_SPLIT_DELIM_CAPTURE) as $part) {
            if ($part === '[AND]' || $part === '[OR]') {
                $op = trim($part, '[]');
                continue;
            }

            $equal = strpos($part, '!:') === false;
            $blocks = explode($equal ? ':' : '!:', $part, 2);
            $dot = strpos($blocks[0], '.');
            if ($dot === false) {
                $field = $formPath !== '' ? $formPath . '[' . $blocks[0] . ']' : $blocks[0];
            } elseif ($dot === 0) {
                $name = substr($blocks[0], 1);
                $field = $formControl !== '' ? $formControl . '[' . $name . ']' : $name;
            } elseif ($formControl !== '') {
                $field = $formControl . '[' . str_replace('.', '][', $blocks[0]) . ']';
            } else {
                $parts = explode('.', $blocks[0]);
                $field = array_shift($parts) . '[' . implode('][', $parts) . ']';
            }

            $conditions[] = ['field' => $field, 'values' => explode(',', $blocks[1] ?? ''), 'sign' => $equal ? '=' : '!=', 'op' => $op];
            $op = '';
        }

        return $conditions;
    }

    /**
     * The label as the layout joomla.form.renderlabel prints it: the id `<id>-lbl`, the classes
     * of `labelclass` and `required`, the star of a required field; nothing for a hidden field.
     * A radio group (also a switcher) is a fieldset, which a label cannot name: its caption is a
     * span without `for`, as from Joomla 6.2.1 on.
     */
    protected function labelMarkup(): string
    {
        if ($this->hidden) {
            return '';
        }

        $classes = array_filter(explode(' ', $this->labelclass));
        if ($this->required) {
            $classes[] = 'required';
        }
        $tag = $this instanceof RadioField ? 'span' : 'label';

        return '<' . $tag . ' id="' . $this->id . '-lbl"' . ($tag === 'label' ? ' for="' . $this->id . '"' : '')
            . (!empty($classes) ? ' class="' . implode(' ', $classes) . '"' : '') . ">\n"
            . '    ' . $this->translatedLabel()
            . ($this->required ? '<span class="star" aria-hidden="true">&#160;*</span>' : '')
            . '</' . $tag . ">\n";
    }

    /** The label of the XML, translated where the field says so; '' for none. */
    protected function translatedLabel(): string
    {
        $label = (string) $this->element['label'];
        if ($label === '') {
            return '';
        }

        return $this->translateLabel ? Container::translator()->t($label) : $label;
    }

    public function getAttribute($name, $default = null)
    {
        $attributes = $this->element->attributes();

        return $attributes->$name !== null ? (string) $attributes->$name : $default;
    }

    /**
     * @return array<string, string> the data-* attributes of the field
     */
    public function getDataAttributes(): array
    {
        return $this->dataAttributes;
    }

    /** The data attributes as Joomla's layouts print them: each with a space in front. */
    public function renderDataAttributes(): string
    {
        $html = '';
        foreach ($this->dataAttributes as $key => $value) {
            $html .= ' ' . $key . '="' . htmlspecialchars($value, ENT_COMPAT, 'UTF-8') . '"';
        }

        return $html;
    }

    /** The filter of a text an editor saves, as the XML names it (with or without the leading backslash). */
    private const FILTER_TEXT = 'joomla\cms\component\componenthelper::filtertext';

    /**
     * The value as the form keeps it, as Joomla's filters keep it: `raw` as it came, `int` and
     * `integer` the first whole number in the text with its sign (0 for none), `unset` nothing
     * (null), `ComponentHelper::filterText` the text filter of the platform for a text an editor
     * saves (stored(): on Joomla that very method, on WordPress the filter of the content of a
     * post), every other filter and none at all without markup (the text filter of the
     * platform). With a filter named, an empty value of a field which is not required is an
     * empty text.
     */
    public function filter($value, $group = null, $input = null)
    {
        $filter = strtolower((string) $this->element['filter']);
        if ($this->isEmptyForItsFilter($value)) {
            return '';
        }

        switch ($filter) {
            case 'raw':
                return $value;
            case 'unset':
                return null;
            case 'int':
            case 'integer':
                return self::integer($value);
            case self::FILTER_TEXT:
            case '\\' . self::FILTER_TEXT:
                return self::stored($value);
            default:
                if (is_array($value)) {
                    return array_map(fn ($item) => $this->filter($item), $value);
                }

                return is_string($value) && $value !== '' ? Container::textFilter()->plain($value) : $value;
        }
    }

    /**
     * A text through the filter of a stored text of the platform; each value of a list on its own,
     * anything which is no text as it came.
     *
     * @return mixed
     */
    private static function stored($value)
    {
        if (is_array($value)) {
            return array_map([self::class, 'stored'], $value);
        }

        return is_string($value) ? Container::textFilter()->stored($value) : $value;
    }

    /**
     * Joomla's first rule of a filter: where the XML names one, an empty value of a field which is
     * not required stays an empty text, whatever the filter does.
     */
    protected function isEmptyForItsFilter($value): bool
    {
        if ((string) $this->element['filter'] === '' || ($value !== '' && $value !== null)) {
            return false;
        }

        return !((string) $this->element['required'] === 'true' || (string) $this->element['required'] === 'required');
    }

    /**
     * The rules of the field, as FormField::validate() runs them: a required field may not be
     * empty, then the rule of `validate`. The engine knows the rules `email`, `number`, `options`
     * and `scaleprices` (the quantity prices of a format, Format\ScalePricesRule); a rule it does
     * not know is an exception, as on Joomla, where FormErrors leaves such a field alone.
     *
     * @param string|null $group the group path the field was asked for, as Joomla's rules get it
     *
     * @return bool|\Exception true, or what is wrong
     */
    public function validate($value, $group = null, $input = null)
    {
        $required = ((string) $this->element['required'] === 'true' || (string) $this->element['required'] === 'required');
        $label = $this->element['label'] ? (string) $this->element['label'] : (string) $this->element['name'];
        $translate = (string) $this->element['translateLabel'];
        if (!($translate === 'false' || $translate === 'off' || $translate === '0')) {
            $label = Container::translator()->t($label);
        }

        if ($required && ($value === '' || $value === null)) {
            return new \RuntimeException(Container::translator()->t('COM_EVENTGALLERY_CHECKOUT_FIELD_REQUIRED', $label));
        }

        $rule = (string) $this->element['validate'];
        if ($rule === '') {
            return true;
        }

        switch ($rule) {
            case 'email':
                $valid = (!$required && empty($value)) || EmailAddress::isValid((string) $value);
                break;
            case 'number':
                $valid = $this->isNumberInRange($value, $required);
                break;
            case 'options':
                $valid = $this->isAnOption($value, $required, $group);
                break;
            case 'scaleprices':
                $valid = ScalePricesRule::isValid($value);
                break;
            default:
                throw new \UnexpectedValueException('The field ' . json_encode($this->fieldname, Quoted::FLAGS) . ' names the rule ' . json_encode($rule, Quoted::FLAGS) . ', which the form engine does not know.');
        }

        if ($valid) {
            return true;
        }

        $message = (string) $this->element['message'];

        return new \UnexpectedValueException($message !== ''
            ? Container::translator()->t($message)
            : Container::translator()->t('COM_EVENTGALLERY_CHECKOUT_FIELD_INVALID', $label));
    }

    /**
     * Joomla's rule `number`: an empty value passes unless the field is required; else the value
     * as a number (a text which is none counts as 0) lies within `min` and `max` of the XML.
     */
    private function isNumberInRange($value, bool $required): bool
    {
        if (($value === '' || $value === null) && !$required) {
            return true;
        }
        $number = is_scalar($value) ? (float) $value : 0.0;
        if (isset($this->element['min']) && (float) (string) $this->element['min'] > $number) {
            return false;
        }

        return !(isset($this->element['max']) && (float) (string) $this->element['max'] < $number);
    }

    /**
     * Joomla's rule `options`: an empty value passes unless the field is required; else the
     * value, or each value of a list, is the value of an option. The options are the ones the
     * field offers when it was asked for in its own group - a list with options from the site
     * offers those -, else the ones of the XML, as Joomla's rule gets the field from the form.
     *
     * @param string|null $group
     */
    private function isAnOption($value, bool $required, $group): bool
    {
        $blank = empty($value) && $value !== '0' && $value !== 0 && $value !== 0.0;
        if (!$required && $blank) {
            return true;
        }

        $options = (string) $group === (string) $this->group ? $this->optionValues() : null;
        if ($options === null) {
            $options = [];
            foreach ($this->element->xpath('option | group/option') ?: [] as $option) {
                $options[] = (string) $option['value'];
            }
        }

        if (is_array($value)) {
            return array_diff($value, $options) === [];
        }

        return in_array(is_scalar($value) ? (string) $value : '', $options);
    }

    /**
     * @return array<int, string>|null the values of the options the field offers; null for a
     *                                 field without options
     */
    protected function optionValues(): ?array
    {
        return null;
    }

    /**
     * The hint as Joomla's layouts get it: translated where the field says so, with the key of
     * the field where the language has one (Text::alt()).
     */
    protected function translatedHint(): string
    {
        if (!$this->translateHint || $this->hint === '') {
            return $this->hint;
        }
        $translator = Container::translator();
        $alternative = $this->hint . '_' . preg_replace('/[^a-zA-Z0-9_\-]/', '_', $this->fieldname);

        return $translator->t($translator->has($alternative) ? $alternative : $this->hint);
    }

    /**
     * InputFilter's whole number: the first run of digits with the sign in front of it, 0 for a
     * text without one ("12px" is 12, "-3x" is -3, "abc" is 0); each value of a list on its own.
     *
     * @return int|array
     */
    private static function integer($value)
    {
        if (is_array($value)) {
            return array_map([self::class, 'integer'], $value);
        }

        return preg_match('/[-+]?[0-9]+/', is_scalar($value) ? (string) $value : '', $matches) ? (int) $matches[0] : 0;
    }

    /** The markup of the control. */
    abstract protected function control(): string;

    /** The help of the field, translated; '' for none. */
    protected function translatedDescription(): string
    {
        if ($this->description === '') {
            return '';
        }

        return $this->translateDescription ? Container::translator()->t($this->description) : $this->description;
    }

    protected static function escape($value, int $flags = ENT_COMPAT): string
    {
        return htmlspecialchars((string) $value, $flags, 'UTF-8');
    }
}
