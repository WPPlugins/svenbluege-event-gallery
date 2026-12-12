<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Form;

use Svenbluege\Eventgallery\Vendor\Joomla\Registry\Registry;
use Svenbluege\Component\Eventgallery\Site\Library\Common\Quoted;

defined('ABSPATH') || exit;

/**
 * A form read from its XML (site/forms, admin/forms), for a platform which has no form of its
 * own: the small engine of the WordPress edition. Joomla keeps its own Form, so that plugins
 * which change a form there (onContentPrepareForm) and overrides keep working; a parity test
 * holds the two to the same errors and the same controls (architecture/form-engine.md).
 *
 * The methods are the ones of Joomla's Form the application calls, with Joomla's answers: the
 * XML stays the definition, a field is made from it whenever it is asked for, so a removed
 * field or a changed attribute counts from then on. A field lives in a group when a
 * `<fields name>` element holds it (the group path joins the names with dots), and the form
 * control (option `control`) puts every name below one array of the request. A field of the
 * type captcha is the platform's and not a field of this form.
 */
class Form
{
    /** @var string */
    private $name;

    /** @var string the form control; '' for none */
    private $control;

    /** @var \SimpleXMLElement|null */
    private $xml = null;

    /** @var Registry the bound values, by the group path and the name of the field */
    private $data;

    /** @var \Exception[] what the last validate() refused */
    private $errors = [];

    /**
     * @param array{control?: string|false} $options `control`: the array of the request every
     *                                               name of the form goes below (Joomla's `jform`)
     */
    public function __construct(string $name, array $options = [])
    {
        $this->name = $name;
        $this->control = (string) ($options['control'] ?? '');
        $this->data = new Registry();
    }

    public function getName(): string
    {
        return $this->name;
    }

    /** The form control: '' for none, as Joomla answers for false. */
    public function getFormControl(): string
    {
        return $this->control;
    }

    /**
     * The XML of the form: a `<form>`, or the `<config>` of the options of a component, whose
     * children are the form - what Joomla's com_config loads with the path `/config`.
     *
     * @param string|\SimpleXMLElement $xml     the form XML
     * @param bool                     $replace Joomla's flag: a field loaded again replaces the old one; the engine loads one XML
     * @param string|null              $xpath   Joomla's path of the elements to load: '/config' for the options, else none
     */
    public function load($xml, bool $replace = true, ?string $xpath = null): bool
    {
        if (!$xml instanceof \SimpleXMLElement) {
            $previous = libxml_use_internal_errors(true);
            $xml = simplexml_load_string((string) $xml);
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
        if (!$xml instanceof \SimpleXMLElement || !in_array($xml->getName(), ['form', 'config'], true)
            || ($xpath !== null && $xpath !== '/' . $xml->getName())) {
            return false;
        }
        $this->xml = $xml->getName() === 'config' ? self::formOf($xml) : $xml;

        return true;
    }

    /**
     * @param bool        $replace as load()
     * @param string|null $xpath   as load()
     */
    public function loadFile(string $file, bool $replace = true, ?string $xpath = null): bool
    {
        if (!is_file($file)) {
            return false;
        }

        return $this->load((string) file_get_contents($file), $replace, $xpath);
    }

    /** A `<form>` with the children of the `<config>` of the options of a component. */
    private static function formOf(\SimpleXMLElement $config): \SimpleXMLElement
    {
        $document = new \DOMDocument();
        $form = $document->appendChild($document->createElement('form'));
        foreach (dom_import_simplexml($config)->childNodes as $child) {
            $form->appendChild($document->importNode($child, true));
        }

        return simplexml_import_dom($document);
    }

    /**
     * Takes the values of the fields the data names, level by level: a value for no field of
     * its level which is itself a list of names is read as the values of the group of that
     * name. A value for no field is left out. Nothing is filtered here, as on Joomla.
     *
     * @param array|object $data
     */
    public function bind($data): bool
    {
        if (!is_array($data) && !is_object($data)) {
            return false;
        }
        $this->bindLevel(null, $data);

        return true;
    }

    /** Forgets the bound values. */
    public function reset(): bool
    {
        $this->data = new Registry();

        return true;
    }

    /**
     * @return mixed the bound value; the default for none, an empty text or null (Joomla's
     *               Registry answers the same)
     */
    public function getValue(string $name, $group = null, $default = null)
    {
        return $this->data->get($group ? $group . '.' . $name : $name, $default);
    }

    public function setValue(string $name, $group = null, $value = null): bool
    {
        if ($this->findField($name, $group) === null) {
            return false;
        }
        $this->data->set($group ? $group . '.' . $name : $name, $value);

        return true;
    }

    /**
     * @return Field|false
     */
    public function getField(string $name, $group = null, $value = null)
    {
        $element = $this->findField($name, $group);

        return $element === null ? false : $this->loadField($element, $group, $value);
    }

    /**
     * @param string|null $set the name of a fieldset; null for every field of the form
     *
     * @return array<string, Field> by the id of the field, in the order of the XML
     */
    public function getFieldset($set = null): array
    {
        $fields = [];
        foreach ($this->elements($set) as $element) {
            $field = $this->loadField($element, self::groupOf($element));
            $fields[$field->id] = $field;
        }

        return $fields;
    }

    /**
     * The fieldsets as Joomla answers them: an object per fieldset with `name`, `label`,
     * `description` and every other attribute of the element; a fieldset which only the
     * `fieldset` attribute of a field names reads what an element of that name says, or has
     * its name alone. A fieldset with `hidden="true"` is left out.
     *
     * @param string|null $group the group path whose fieldsets are wanted; null for the form
     *
     * @return array<string, object> by the name of the fieldset, in the order of the XML
     */
    public function getFieldsets($group = null): array
    {
        if ($this->xml === null) {
            return [];
        }
        $sets = [];
        if ($group) {
            foreach ($this->findGroup((string) $group) as $element) {
                $sets = array_merge($sets, self::query($element, 'descendant::fieldset[@name] | descendant::field[@fieldset]/@fieldset'));
            }
        } else {
            $sets = self::query($this->xml, '//fieldset[@name and not(ancestor::field/form/*)] | //field[@fieldset and not(ancestor::field/form/*)]/@fieldset');
        }

        $fieldsets = [];
        foreach ($sets as $set) {
            if ((string) $set['hidden'] === 'true') {
                continue;
            }
            $isElement = (string) $set['name'] !== '';
            $name = $isElement ? (string) $set['name'] : (string) $set;
            if (!empty($fieldsets[$name])) {
                continue;
            }
            $source = $isElement ? $set : (self::named($this->xml, '//fieldset[@name]', $name)[0] ?? null);
            $fieldset = (object) ['name' => $source === null ? $name : '', 'label' => '', 'description' => ''];
            if ($source !== null) {
                foreach ($source->attributes() as $attribute => $value) {
                    $fieldset->$attribute = (string) $value;
                }
            }
            $fieldsets[$fieldset->name] = $fieldset;
        }

        return $fieldsets;
    }

    /**
     * A field with its label and its help (Field::renderField()); '' for no such field.
     *
     * @param mixed $default the value of the field, as getField() takes it
     */
    public function renderField(string $name, $group = null, $default = null, array $options = []): string
    {
        $field = $this->getField($name, $group, $default);

        return $field === false ? '' : $field->renderField($options);
    }

    /** Every field of a fieldset with its label and its help, one after the other. */
    public function renderFieldset(string $name, array $options = []): string
    {
        $html = '';
        foreach ($this->getFieldset($name) as $field) {
            $html .= $field->renderField($options);
        }

        return $html;
    }

    public function getFieldAttribute(string $name, string $attribute, $default = null, $group = null)
    {
        $element = $this->findField($name, $group);

        return $element !== null && strlen((string) $element[$attribute]) ? (string) $element[$attribute] : $default;
    }

    public function setFieldAttribute(string $name, string $attribute, $value, $group = null): bool
    {
        $element = $this->findField($name, $group);
        if ($element === null) {
            return false;
        }
        if (isset($element[$attribute])) {
            $element[$attribute] = (string) $value;
        } else {
            $element->addAttribute($attribute, (string) $value);
        }

        return true;
    }

    /**
     * Joomla's Form::setField(): adds a field, or a whole fieldset, to the XML of the form - what a
     * provider of a method does with the fields of its fields.xml (onPrepareAdminForm()). With
     * $replace a field of the same name in the group goes first, and the new one goes into the
     * fieldset of the old one; without it an existing field stays and nothing is added. The
     * element goes into the fieldset named $fieldset (in the group, where one is named), else into
     * the `<fields>` of the group, else to the root of the form - a `<fieldset>` handed in becomes
     * a fieldset of the form there. The XML comes from the files of a provider, never from a
     * request.
     *
     * @param string|null $group    the group path of the field
     * @param string      $fieldset the name of the fieldset the element goes into
     *
     * @throws \UnexpectedValueException when no form is loaded, as Joomla does
     */
    public function setField(\SimpleXMLElement $element, $group = null, bool $replace = true, string $fieldset = 'default'): bool
    {
        if ($this->xml === null) {
            throw new \UnexpectedValueException('The form ' . json_encode($this->name, Quoted::FLAGS) . ' has no XML to add a field to.');
        }

        $old = $this->findField((string) $element['name'], $group);
        if ($old !== null && !$replace) {
            return true;
        }
        if ($old !== null) {
            $node = dom_import_simplexml($old);
            $parent = $node->parentNode;
            // Joomla takes the fieldset of the field it replaces
            $fieldset = $parent instanceof \DOMElement ? $parent->getAttribute('name') : $fieldset;
            $parent->removeChild($node);
        }

        $target = $this->fieldsetFor($fieldset, $group);
        if ($target === null && $group) {
            $target = $this->findGroup((string) $group)[0] ?? null;
            if ($target === null) {
                // Joomla adds nothing for a group the form does not have
                return true;
            }
        }
        self::addNode($target ?? $this->xml, $element);

        return true;
    }

    /**
     * The fieldset Joomla's setField() looks for: `//fieldset[@name]` of the name, or for a group
     * `//fields[@name=<group>]/fieldset[@name]`, with the whole group path as the name of the
     * group, as Joomla writes it into its XPath.
     */
    private function fieldsetFor(string $name, $group): ?\SimpleXMLElement
    {
        if (!$group) {
            return self::named($this->xml, '//fieldset[@name]', $name)[0] ?? null;
        }
        foreach (self::named($this->xml, '//fields[@name]', (string) $group) as $fields) {
            $sets = self::named($fields, 'fieldset[@name]', $name);
            if ($sets !== []) {
                return $sets[0];
            }
        }

        return null;
    }

    /**
     * Joomla's Form::addNode(): a copy of the element below the parent - its text trimmed, its
     * attributes and its children.
     */
    private static function addNode(\SimpleXMLElement $parent, \SimpleXMLElement $element): void
    {
        $node = $parent->addChild($element->getName(), htmlspecialchars(trim((string) $element)));
        foreach ($element->attributes() as $name => $value) {
            $node->addAttribute($name, (string) $value);
        }
        foreach ($element->children() as $child) {
            self::addNode($node, $child);
        }
    }

    public function removeField(string $name, $group = null): bool
    {
        $element = $this->findField($name, $group);
        if ($element === null) {
            return false;
        }
        $node = dom_import_simplexml($element);
        $node->parentNode->removeChild($node);

        return true;
    }

    /**
     * The values of the fields the data names, each through the filter of its field and kept
     * below its group path.
     *
     * @param string|null $group only the fields of this group path
     *
     * @return array<string, mixed>
     */
    public function filter(array $data, $group = null): array
    {
        $input = new Registry($data);
        $output = new Registry();
        foreach ($this->fieldsOfGroup($group) as $element) {
            $key = self::pathOf($element);
            if ($input->exists($key)) {
                $output->set($key, $this->loadField($element, $group)->filter($input->get($key, (string) $element['default']), $group, $input));
            }
        }

        return $output->toArray();
    }

    /**
     * Checks every field against the data; what is refused is kept for getErrors().
     *
     * @throws \UnexpectedValueException for a rule the engine does not know, as Joomla does
     */
    public function validate(array $data, $group = null): bool
    {
        $input = new Registry($data);
        $valid = true;
        foreach ($this->fieldsOfGroup($group) as $element) {
            $fieldGroup = self::groupOf($element);
            $result = $this->loadField($element, $fieldGroup)->validate($input->get(self::pathOf($element)), $fieldGroup, $input);
            if ($result instanceof \Exception) {
                $this->errors[] = $result;
                $valid = false;
            }
        }

        return $valid;
    }

    /** @return \Exception[] */
    public function getErrors(): array
    {
        return $this->errors;
    }

    public function getXml(): ?\SimpleXMLElement
    {
        return $this->xml;
    }

    /**
     * Joomla's Form::bindLevel(): the value of a field of the level is taken, a list of names
     * (an object, or an array with a key which is not its index) is read as the next level.
     *
     * @param array|object $data
     */
    private function bindLevel(?string $group, $data): void
    {
        if ($data instanceof Registry) {
            $data = $data->toArray();
        }
        foreach ($data as $key => $value) {
            $level = $group ? $group . '.' . $key : (string) $key;
            if ($this->findField((string) $key, $group) !== null) {
                $this->data->set($level, $value);
            } elseif (is_object($value) || self::isAssociative($value)) {
                $this->bindLevel($level, $value);
            }
        }
    }

    /** Joomla's ArrayHelper::isAssociative(): an array with a key which is not its index. */
    private static function isAssociative($value): bool
    {
        if (!is_array($value)) {
            return false;
        }
        foreach (array_keys($value) as $index => $key) {
            if ($index !== $key) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return \SimpleXMLElement[] the field elements of a fieldset, or of the whole form, without
     *                             the captcha
     */
    private function elements($set): array
    {
        if ($this->xml === null) {
            return [];
        }
        if (!$set) {
            return self::withoutCaptcha(self::query($this->xml, '//field[not(ancestor::field/form/*)]'));
        }
        $set = (string) $set;
        $elements = [];
        foreach (self::query($this->xml, '//field[not(ancestor::field)]') as $element) {
            if ((string) $element['fieldset'] === $set
                || in_array($set, array_map('strval', self::query($element, 'ancestor::fieldset[@name]/@name')), true)) {
                $elements[] = $element;
            }
        }

        return self::withoutCaptcha($elements);
    }

    /**
     * Joomla's Form::findFieldsByGroup() without nested groups: every field for no group, the
     * fields directly in the group path for one.
     *
     * @return \SimpleXMLElement[]
     */
    private function fieldsOfGroup($group): array
    {
        if (!$group) {
            return $this->elements(null);
        }
        $fields = [];
        foreach ($this->findGroup((string) $group) as $element) {
            foreach (self::query($element, 'descendant::field') as $field) {
                if (self::groupOf($field) === (string) $group) {
                    $fields[] = $field;
                }
            }
        }

        return self::withoutCaptcha($fields);
    }

    /**
     * @param \SimpleXMLElement[] $elements
     *
     * @return \SimpleXMLElement[]
     */
    private static function withoutCaptcha(array $elements): array
    {
        return array_values(array_filter(
            $elements,
            static fn (\SimpleXMLElement $element): bool => strtolower((string) $element['type']) !== 'captcha'
        ));
    }

    /**
     * Joomla's Form::findField(): the field of the name in exactly the group path, or outside
     * every group for none.
     */
    private function findField(string $name, $group = null): ?\SimpleXMLElement
    {
        $candidates = [];
        if ($group) {
            foreach ($this->findGroup((string) $group) as $element) {
                $candidates = array_merge($candidates, self::named($element, 'descendant::field[@name and not(ancestor::field/form/*)]', $name));
            }
        } elseif ($this->xml !== null) {
            $candidates = self::named($this->xml, '//field[@name and not(ancestor::field/form/*)]', $name);
        }

        foreach (self::withoutCaptcha($candidates) as $element) {
            if (self::groupOf($element) === (string) $group) {
                return $element;
            }
        }

        return null;
    }

    /**
     * Joomla's Form::findGroup(): the `<fields>` elements of a group path.
     *
     * @return \SimpleXMLElement[]
     */
    private function findGroup(string $group): array
    {
        if ($this->xml === null) {
            return [];
        }
        $names = explode('.', $group);
        $found = [];
        foreach (self::named($this->xml, '//fields[@name and not(ancestor::field/form/*)]', $names[0]) as $element) {
            if (!$element->xpath('ancestor::fields[@name]')) {
                $found[] = $element;
            }
        }
        for ($i = 1, $n = count($names); $i < $n; $i++) {
            $valid = array_slice($names, 0, $i + 1);
            $current = $found;
            $found = [];
            foreach ($current as $element) {
                foreach (self::named($element, 'descendant::fields[@name]', $names[$i]) as $fields) {
                    if (array_map('strval', self::query($fields, 'ancestor-or-self::fields[@name]/@name')) === $valid) {
                        $found[] = $fields;
                    }
                }
            }
        }

        return $found;
    }

    /** The group path of a field element: the names of the `<fields>` around it, joined by dots. */
    private static function groupOf(\SimpleXMLElement $element): string
    {
        return implode('.', array_map('strval', self::query($element, 'ancestor::fields[@name]/@name')));
    }

    /**
     * The nodes of a fixed XPath; an empty list where SimpleXML answers false. Names from the
     * data or the caller never go into a path: named() compares them in PHP, so a quote in a
     * posted key cannot break the query.
     *
     * @return \SimpleXMLElement[]
     */
    private static function query(\SimpleXMLElement $context, string $path): array
    {
        $nodes = $context->xpath($path);

        return is_array($nodes) ? $nodes : [];
    }

    /**
     * The elements of a fixed XPath whose `name` attribute is exactly the name.
     *
     * @return \SimpleXMLElement[]
     */
    private static function named(\SimpleXMLElement $context, string $path, string $name): array
    {
        return array_values(array_filter(
            self::query($context, $path),
            static fn (\SimpleXMLElement $element): bool => (string) $element['name'] === $name
        ));
    }

    /** Where the value of a field element stands in the data: its group path and its name. */
    private static function pathOf(\SimpleXMLElement $element): string
    {
        $group = self::groupOf($element);

        return ($group !== '' ? $group . '.' : '') . (string) $element['name'];
    }

    private function loadField(\SimpleXMLElement $element, $group = null, $value = null): Field
    {
        if ($value === null) {
            $value = $this->getValue((string) $element['name'], $group, (string) ($element['default'] ?: $element->default));
        }

        return Field::of($element, $value, $group ? (string) $group : null, $this->control, $this);
    }
}
