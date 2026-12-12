<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Form;

defined('ABSPATH') || exit;

/**
 * A text per site language (type localizabletext; inputtype="text", the default, or
 * inputtype="textarea"), stored as the JSON of a Localizablestring: one input per language with
 * its own label, shown one at a time with the language switcher (LanguageSwitcherMarkup), and the
 * hidden input with the JSON, which media/backend/js/LocalizableText.js writes. The Joomla field
 * of the component is a shell over markup(), so both platforms print the same bytes.
 *
 * Where the XML names a filter - on Joomla LocalizedTextFilter, which the engine cannot call -, the
 * field keeps its value through LocalizedText::filter(): each text through the text filter of the
 * platform for a text an editor wrote. Without one each language is a text without markup, as on Joomla.
 */
final class LocalizableTextField extends Field
{
    protected $type = 'localizabletext';

    protected function control(): string
    {
        return self::markup($this->name, $this->id, $this->value, self::flagsOf($this->element, (bool) $this->required, (string) $this->title, (string) $this->description));
    }

    public function filter($value, $group = null, $input = null)
    {
        if ((string) $this->element['filter'] === '') {
            // each language on its own: the filter of the JSON text would keep the "<b>" of an entry
            $texts = is_string($value) ? json_decode($value) : null;

            return is_object($texts) ? LocalizedText::filter($value, false) : parent::filter($value, $group, $input);
        }

        return $this->isEmptyForItsFilter($value) ? '' : LocalizedText::filter($value);
    }

    /**
     * What a field reads of its XML for markup().
     *
     * @return array{inputtype: string, class: string, rows: int, required: bool, title: string, describedBy: bool}
     */
    public static function flagsOf(\SimpleXMLElement $element, bool $required, string $title, string $description): array
    {
        return [
            'inputtype' => (string) $element['inputtype'],
            'class' => (string) $element['class'],
            'rows' => (string) $element['rows'] !== '' ? (int) (string) $element['rows'] : 4,
            'required' => $required,
            'title' => $title,
            'describedBy' => $description !== '',
        ];
    }

    /**
     * The control of a localizable text from what a field read of its XML.
     *
     * @param mixed $value the stored value, the JSON of a Localizablestring
     * @param array{inputtype?: string, class?: string, rows?: int, required?: bool, title?: string, describedBy?: bool} $flags
     *        a text area or a text input, the classes and the rows of the XML, whether the field is
     *        required, its label, and whether a help names the inputs (`<id>-desc`)
     */
    public static function markup(string $name, string $id, $value, array $flags): string
    {
        $class = 'form-control lc_' . $id . (($flags['class'] ?? '') !== '' ? ' ' . $flags['class'] : '');
        $rows = (int) ($flags['rows'] ?? 4);
        $required = !empty($flags['required']);
        $title = (string) ($flags['title'] ?? '');
        $describedBy = !empty($flags['describedBy']) ? ' aria-describedby="' . $id . '-desc"' : '';

        $tags = LanguageSwitcherMarkup::languages();
        $default = LanguageSwitcherMarkup::defaultLanguage();
        $texts = LanguageSwitcherMarkup::values($value, $tags);
        $single = count($tags) < 2;

        $languageRows = [];
        foreach ($tags as $index => $tag) {
            $inputId = $id . '_' . LanguageSwitcherMarkup::suffix($tag);
            $text = htmlspecialchars($texts[$tag], ENT_COMPAT, 'UTF-8');

            $attributes = ' id="' . $inputId . '" data-tag="' . $tag . '" class="' . htmlspecialchars($class, ENT_COMPAT, 'UTF-8') . '"' . $describedBy;
            // only the selected language - the first one - is in the tab order; the script keeps it so
            if ($index > 0) {
                $attributes .= ' tabindex="-1"';
            }
            // the star says "required": only the default language of a required field needs a value
            if ($tag === $default && $required) {
                $attributes .= ' aria-required="true"';
            }
            if (!$single && $tag !== $default) {
                $attributes .= ' placeholder="' . htmlspecialchars(LanguageSwitcherMarkup::fallbackPlaceholder($default), ENT_COMPAT, 'UTF-8') . '"';
            }

            $input = ($flags['inputtype'] ?? '') === 'textarea'
                ? '<textarea rows="' . $rows . '"' . $attributes . '>' . $text . '</textarea>'
                : '<input type="text" value="' . $text . '"' . $attributes . '>';

            $languageRows[$tag] = [
                'html' => LanguageSwitcherMarkup::label($inputId, $title, $tag, $single) . $input,
                'filled' => trim($texts[$tag]) !== '',
            ];
        }

        $hidden = '<input type="hidden" data-localizabletext="true" name="' . $name . '" id="' . $id . '"'
            . ' value="' . htmlspecialchars(is_scalar($value) ? (string) $value : '', ENT_COMPAT, 'UTF-8') . '"'
            . ($required ? ' required="required" aria-required="true"' : '') . '/>';

        return LanguageSwitcherMarkup::render([
            'id' => $id,
            'title' => $title,
            'default' => $default,
            'required' => $required,
            'rows' => $languageRows,
            'after' => $hidden,
            'class' => 'localizabletext',
        ]);
    }
}
