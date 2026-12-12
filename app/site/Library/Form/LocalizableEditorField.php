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
 * A text per site language in the editor of the platform (type localizableeditor), stored as the
 * JSON of a Localizablestring: one editor per language (id <field id><tag with _>), shown one at a
 * time with the language switcher (LanguageSwitcherMarkup), and the hidden input with the JSON
 * after them. The editors of the other languages are hidden, not removed, so they keep their
 * instances.
 *
 * One of the controls which are the platform's: Joomla's editor field prints its editor per
 * language (the Joomla shell hands it in), the engine a text area per language marked
 * `data-eg-editor`, which the host of the backend turns into the editor of the platform. No
 * script is printed: when the form is sent, media/backend/js/LanguageSwitcher.js asks the host
 * of the backend for the text of every editor and writes the JSON into the hidden input, which
 * the wrapper names (data-eg-localizable-editor).
 *
 * Where the XML names a filter, the field keeps its value through LocalizedText::filter(), as the
 * localizable text does.
 */
final class LocalizableEditorField extends Field
{
    protected $type = 'localizableeditor';

    protected function control(): string
    {
        return self::markup($this->name, $this->id, $this->value, (bool) $this->required, (string) $this->title);
    }

    public function filter($value, $group = null, $input = null)
    {
        if ((string) $this->element['filter'] === '') {
            return parent::filter($value, $group, $input);
        }

        return $this->isEmptyForItsFilter($value) ? '' : LocalizedText::filter($value);
    }

    /**
     * The control of a localizable editor.
     *
     * @param mixed         $value    the stored value, the JSON of a Localizablestring
     * @param callable|null $editor   the editor of one language: (id, name, text) => its markup;
     *                                null for a text area which the host of the platform turns into
     *                                its editor
     */
    public static function markup(string $name, string $id, $value, bool $required, string $title, ?callable $editor = null): string
    {
        $editor ??= static fn (string $editorId, string $editorName, string $text): string => '<textarea name="' . $editorName . '" id="' . $editorId . '"'
            . ' class="form-control" rows="10" data-eg-editor>' . htmlspecialchars($text, ENT_COMPAT, 'UTF-8') . '</textarea>';

        $tags = LanguageSwitcherMarkup::languages();
        $texts = LanguageSwitcherMarkup::values($value, $tags);
        $single = count($tags) < 2;

        $languageRows = [];
        foreach ($tags as $tag) {
            $editorId = $id . LanguageSwitcherMarkup::suffix($tag);
            $languageRows[$tag] = [
                'html' => LanguageSwitcherMarkup::label($editorId, $title, $tag, $single)
                    . $editor($editorId, $name . LanguageSwitcherMarkup::suffix($tag), $texts[$tag]),
                'filled' => trim($texts[$tag]) !== '',
                'editor' => $editorId,
            ];
        }

        // after the editors: PHP reads jform[text]en_GB of an editor as jform[text], the last one wins
        $hidden = '<input type="hidden" name="' . $name . '" id="' . $id . '"'
            . ' value="' . htmlspecialchars(is_scalar($value) ? (string) $value : '', ENT_COMPAT, 'UTF-8') . '"/>';

        return LanguageSwitcherMarkup::render([
            'id' => $id,
            'title' => $title,
            'default' => LanguageSwitcherMarkup::defaultLanguage(),
            'required' => $required,
            'rows' => $languageRows,
            'after' => $hidden,
            'class' => 'eg-langswitch--editor',
            'editors' => true,
        ]);
    }
}
