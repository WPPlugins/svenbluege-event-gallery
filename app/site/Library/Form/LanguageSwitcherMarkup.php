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
use Svenbluege\Component\Eventgallery\Site\Library\Database\Localizablestring;

defined('ABSPATH') || exit;

/**
 * The language switcher of the localizable fields (LocalizableTextField, LocalizableEditorField),
 * shared by the platforms: the Joomla fields of the component are shells over it.
 *
 * A localizable field holds one text per site language (Database\Localizablestring). It shows the
 * input of one language at a time with a row of language pills above it (role="tablist"), the
 * default site language first and selected, and a line under it ("2 of 3 languages"). Every
 * language keeps its own input with its own label ("Display Name (de-DE)") in the page: an input
 * of a language which is not selected is only visually hidden, an editor is hidden. A pill says in
 * words whether its language has a text ("fr-FR – not translated"), with a check or an empty
 * circle. With one site language there are no pills, and the field looks like a normal field.
 *
 * The languages and the words come from the translator of the platform (TranslatorInterface):
 * languages() and defaultTag(). The markup renders the final state; media/backend/js/
 * LanguageSwitcher.js switches, keeps the pills and the count up to date and, for the editors,
 * writes the JSON of the texts into the hidden input when the form is sent.
 * See documentation_internal/concepts/backend-design.md, "Texts per language".
 */
final class LanguageSwitcherMarkup
{
    private const GLYPH_FILLED = '<svg class="eg-langswitch__glyph" data-eg-lang-glyph="filled" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"%s><path d="M5 12l5 5L20 7"/></svg>';

    private const GLYPH_EMPTY = '<svg class="eg-langswitch__glyph" data-eg-lang-glyph="empty" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" aria-hidden="true" focusable="false"%s><circle cx="12" cy="12" r="8"/></svg>';

    /**
     * @return string the default language of the site, the one an empty language falls back to
     */
    public static function defaultLanguage(): string
    {
        return Container::translator()->defaultTag() ?: 'en-GB';
    }

    /**
     * @return string[] the tags of the languages of the site, the default first, the others by
     *                  their tag
     */
    public static function languages(): array
    {
        return Container::translator()->languages();
    }

    /**
     * The order of the languages in a field: the default site language first, the others by their
     * tag. Joomla lists the languages in the order the file system hands out their folders
     * (glob() with GLOB_NOSORT), which differs from one server to the next - the same site showed
     * "en-GB, de-DE, fr-FR" on one disk and "en-GB, fr-FR, de-DE" on another.
     *
     * @param string[] $tags    the tags of the known languages, in any order
     * @param string   $default the default language of the site
     * @return string[]
     */
    public static function order(array $tags, string $default): array
    {
        $tags = array_values(array_unique($tags));
        sort($tags, SORT_STRING);

        if (in_array($default, $tags, true)) {
            $tags = array_merge([$default], array_values(array_diff($tags, [$default])));
        }

        return $tags;
    }

    /**
     * The text per language of a stored value. A value which is no JSON comes from a version
     * without languages and counts for every language, as it always did. A text stored under a
     * language the site does not have - en-GB on a WordPress site in en-US - is no lost text: when
     * the first tag (the default language) has none, it shows that text, of its own language
     * first, as the site shows it (Localizablestring::get()). LocalizableText.js keeps the stored
     * language when the form is sent.
     *
     * @param mixed    $value the stored value, the JSON of a Localizablestring
     * @param string[] $tags
     *
     * @return array<string, string> tag => text
     */
    public static function values($value, array $tags): array
    {
        $value = is_scalar($value) ? (string) $value : '';
        $decoded = json_decode($value);
        $isJson = json_last_error() === JSON_ERROR_NONE;
        $texts = [];

        foreach ($tags as $tag) {
            if ($decoded instanceof \stdClass) {
                $texts[$tag] = isset($decoded->$tag) && is_scalar($decoded->$tag) ? (string) $decoded->$tag : '';
            } elseif ($value !== '' && !$isJson) {
                $texts[$tag] = $value;
            } else {
                $texts[$tag] = '';
            }
        }

        $first = $tags[0] ?? null;
        if ($first !== null && $decoded instanceof \stdClass && trim($texts[$first]) === '') {
            $others = array_diff_key(get_object_vars($decoded), array_flip($tags));
            if ($others !== []) {
                $fallback = (new Localizablestring((string) json_encode($others)))->get($first);
                $texts[$first] = is_scalar($fallback) ? (string) $fallback : '';
            }
        }

        return $texts;
    }

    /**
     * @return string the language tag as a part of an id: "de-DE" becomes "de_DE"
     */
    public static function suffix(string $tag): string
    {
        return str_replace('-', '_', $tag);
    }

    /**
     * The visually hidden label of the input of one language: "Display Name (de-DE)", only the
     * label of the field when the site has one language.
     */
    public static function label(string $for, string $title, string $tag, bool $single): string
    {
        $text = $single ? $title : $title . ' (' . $tag . ')';

        return '<label for="' . self::escape($for) . '" class="visually-hidden">' . self::escape($text) . '</label>';
    }

    /**
     * The placeholder of the input of a language which is not the default one: the site shows the
     * text of the default language instead of an empty one.
     */
    public static function fallbackPlaceholder(string $default): string
    {
        return Container::translator()->t('COM_EVENTGALLERY_LANGUAGESWITCHER_FALLBACK_PLACEHOLDER', $default);
    }

    /**
     * The whole field: the pills, the inputs of all languages, the count and the hidden input(s).
     *
     * @param array $options
     *   - id        string  the id of the field (of its hidden input)
     *   - title     string  the label of the field
     *   - default   string  the default site language
     *   - required  bool    the field is required: the pill of the default language gets the star
     *   - rows      array   tag => ['html' => the label and the input of the language,
     *                                'filled' => bool, 'editor' => the id of the editor, if it is one]
     *   - after     string  HTML after the inputs: the hidden input with the JSON
     *   - class     string  classes of the wrapper (LocalizableText.js finds the text field by
     *                       "localizabletext")
     *   - editors   bool    the rows are editors: the wrapper names the hidden input
     *                       (data-eg-localizable-editor) which LanguageSwitcher.js fills with the
     *                       JSON of their texts when the form is sent, with one language as well
     */
    public static function render(array $options): string
    {
        $translator = Container::translator();
        $id = (string) $options['id'];
        $title = (string) $options['title'];
        $default = (string) $options['default'];
        $required = (bool) ($options['required'] ?? false);
        $rows = (array) $options['rows'];
        $after = (string) ($options['after'] ?? '');
        $class = trim((string) ($options['class'] ?? ''));
        $editors = !empty($options['editors']) ? ' data-eg-localizable-editor="' . self::escape($id) . '"' : '';
        $tags = array_keys($rows);

        if (count($tags) < 2) {
            $html = '';
            foreach ($rows as $tag => $row) {
                $html .= '<div class="eg-langswitch__row"'
                    . (!empty($row['editor']) ? ' data-eg-lang-row="' . self::escape((string) $tag) . '" data-eg-lang-editor="' . self::escape((string) $row['editor']) . '"' : '')
                    . '>' . $row['html'] . '</div>';
            }

            return '<div class="' . self::escape($class) . '"' . $editors . '>' . $html . $after . '</div>';
        }

        $selected = (string) $tags[0];
        $panelId = $id . '-langpanel';
        $filledCount = count(array_filter($rows, static fn ($row) => !empty($row['filled'])));

        $tabs = '';
        $panel = '';

        foreach ($rows as $tag => $row) {
            $tag = (string) $tag;
            $isSelected = $tag === $selected;
            $filled = !empty($row['filled']);
            $tabId = $id . '-langtab-' . self::suffix($tag);
            $missingText = $tag === $default
                ? $translator->t('COM_EVENTGALLERY_LANGUAGESWITCHER_EMPTY')
                : $translator->t('COM_EVENTGALLERY_LANGUAGESWITCHER_NOT_TRANSLATED');

            $tabs .= '<button type="button" role="tab" class="eg-langswitch__tab"'
                . ' id="' . self::escape($tabId) . '"'
                . ' aria-selected="' . ($isSelected ? 'true' : 'false') . '"'
                . ' aria-controls="' . self::escape($panelId) . '"'
                . ' tabindex="' . ($isSelected ? '0' : '-1') . '"'
                . ' data-eg-lang-tab="' . self::escape($tag) . '"'
                . ' data-eg-lang-filled="' . ($filled ? 'true' : 'false') . '">'
                . sprintf(self::GLYPH_FILLED, $filled ? '' : ' hidden')
                . sprintf(self::GLYPH_EMPTY, $filled ? ' hidden' : '')
                . '<span class="eg-langswitch__tag">' . self::escape($tag) . '</span>';

            if ($required && $tag === $default) {
                $tabs .= '<span class="eg-langswitch__star" aria-hidden="true">*</span>'
                    . '<span class="visually-hidden"> ' . self::escape($translator->t('COM_EVENTGALLERY_LANGUAGESWITCHER_REQUIRED')) . '</span>';
            }

            $tabs .= '<span class="eg-langswitch__missing" data-eg-lang-missing' . ($filled ? ' hidden' : '') . '> – '
                . self::escape($missingText) . '</span>'
                . '</button>';

            $isEditor = !empty($row['editor']);
            $rowClass = 'eg-langswitch__row' . (!$isSelected && !$isEditor ? ' visually-hidden' : '');
            $panel .= '<div class="' . $rowClass . '" data-eg-lang-row="' . self::escape($tag) . '"'
                . ($isEditor ? ' data-eg-lang-editor="' . self::escape((string) $row['editor']) . '"' : '')
                . ($isEditor && !$isSelected ? ' hidden' : '')
                . '>' . $row['html'] . '</div>';
        }

        return '<div class="' . self::escape(trim('eg-langswitch ' . $class)) . '" data-eg-langswitch'
            . ' data-eg-langswitch-default="' . self::escape($default) . '"'
            . ' data-eg-langswitch-count="' . self::escape($translator->t('COM_EVENTGALLERY_LANGUAGESWITCHER_COUNT')) . '"'
            . $editors . '>'
            . '<div class="eg-langswitch__tabs" role="tablist" aria-label="'
            . self::escape($translator->t('COM_EVENTGALLERY_LANGUAGESWITCHER_TABLIST', $title)) . '">'
            . $tabs
            . '</div>'
            . '<div class="eg-langswitch__panel" role="tabpanel" id="' . self::escape($panelId) . '"'
            . ' aria-labelledby="' . self::escape($id . '-langtab-' . self::suffix($selected)) . '">'
            . $panel
            . '</div>'
            . '<p class="eg-langswitch__count" data-eg-lang-count>'
            . self::escape($translator->t('COM_EVENTGALLERY_LANGUAGESWITCHER_COUNT', $filledCount, count($tags)))
            . '</p>'
            . $after
            . '</div>';
    }

    private static function escape(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }
}
