<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Database;

use Svenbluege\Component\Eventgallery\Site\Library\Container;

defined('ABSPATH') || exit;
/**
 * Class Localizablestring handles a string which contains multiple languages.
 * As of now this string has to be json encoded and contains key value pairs where the key is the
 * language tag like en-GB or de-DE
 *
 * Two questions, which are not the same:
 *
 *  - get(): the text a page shows. A text which has no entry for the language of the request is
 *    looked for along a chain (below), so a visitor reads the text in another language rather
 *    than nothing.
 *  - exact(): the text of one language and of no other, for who edits it. A form shows what is
 *    stored for a language, never what a page would show in its place: saved again, the fallback
 *    would become a text of that language. The forms of the Joomla backend read the stored JSON
 *    themselves (Administrator\Field\LanguageSwitcher::values()), which answers the same.
 *
 * And who writes a text of one language without a form (a command) calls replace() and stores
 * stored().
 */

class Localizablestring
{

    var $_entries = NULL;
    var $_jsonstring = NULL;

    function __construct($jsonstring)
    {
        $this->_jsonstring = $jsonstring != null? $jsonstring: "";
        $this->_entries = json_decode($this->_jsonstring);

    }

    /**
     * @return string returns the encoded entries so you can store them into a database.
     */
    public function getEncodedString()
    {
        return json_encode($this->_entries);
    }

    /**
     * The text as a page shows it. The first of these which is not empty:
     *
     *  1. the entry of the language tag which is asked for;
     *  2. the entry of the same tag written another way (en_US, EN-us for en-US);
     *  3. the entry of the same language of another country (en-GB for en-US), the first as
     *     the entries are stored;
     *  4. the entry of the language of the site, found by the steps 1 to 3;
     *  5. the first entry which is not empty.
     *
     * Until Event Gallery 7.0 the chain was 1 and the exact entry of the language of the site;
     * a text which was stored under other tags only was not shown
     * (documentation_internal/decisions/wordpress-plugin-build.md).
     * An entry is empty as PHP's empty() says it of its trimmed text, as before.
     *
     * A text which is no JSON object is no localized text: plain text is itself in every
     * language, as it always was.
     *
     * @param string $langTag the language tag you want to get the value for. If the tag is null,
     * the current lang is used.
     *
     * @return string the value for the given language.
     */
    public function get($langTag = NULL)
    {

        if ($langTag == NULL) {
            $langTag = Container::translator()->tag();
        }

        $defaultLanguageTag = Container::translator()->defaultTag();

        if (is_object($this->_entries)) {
            $entries = get_object_vars($this->_entries);

            foreach ([(string) $langTag, (string) $defaultLanguageTag] as $tag) {
                $found = self::entryFor($entries, $tag);
                if ($found !== null) {
                    return $entries[$found];
                }
            }

            foreach ($entries as $value) {
                if (self::isText($value)) {
                    return $value;
                }
            }

            // no entry holds a text: what the language of the site holds, as it stands
            if (isset($entries[$defaultLanguageTag]) && is_scalar($entries[$defaultLanguageTag])) {
                return $entries[$defaultLanguageTag];
            }
        }

        // if we have languages, but nothing for the requested language,
        // we return an empty string instead of the original json string
        if (isset($this->_entries) && count((array)$this->_entries)>0) {
            return "";
        }

        return $this->_jsonstring;
    }

    /**
     * The text which is stored for one language, and for no other: no fallback. Plain text,
     * which has no languages, is the text of every language - as the forms of the backend
     * show it.
     *
     * @param string $langTag the language tag, as it is stored
     *
     * @return string the text; empty when the language has none
     */
    public function exact($langTag)
    {
        if (is_object($this->_entries)) {
            $entries = get_object_vars($this->_entries);

            return isset($entries[$langTag]) && is_scalar($entries[$langTag]) ? (string) $entries[$langTag] : '';
        }

        return $this->isPlainText() ? (string) $this->_jsonstring : '';
    }

    /**
     * The language tags which have an entry, as they are stored.
     *
     * @return string[]
     */
    public function tags()
    {
        return is_object($this->_entries) ? array_map('strval', array_keys(get_object_vars($this->_entries))) : [];
    }

    /**
     * Replaces the text of one language, and leaves the texts of the others as they are. An
     * empty text takes the entry of the language away.
     *
     * Plain text, which has no languages, becomes the text of the language of the site first:
     * it stays what a page shows in every language which gets no text of its own.
     *
     * @param string $langTag the language tag like en-GB or de-DE
     * @param string $value   the text of that language
     */
    public function replace($langTag, $value)
    {
        $langTag = (string) $langTag;
        if ($langTag === '') {
            return;
        }

        $entries = [];
        if (is_object($this->_entries)) {
            $entries = get_object_vars($this->_entries);
        } elseif ($this->isPlainText()) {
            $entries[(string) Container::translator()->defaultTag()] = (string) $this->_jsonstring;
        }

        if ((string) $value === '') {
            unset($entries[$langTag]);
        } else {
            $entries[$langTag] = (string) $value;
        }

        $this->_entries = (object) $entries;
        $this->_jsonstring = $this->stored();
    }

    /**
     * The entries as a row keeps them: the JSON the forms of the backend write - letters and
     * slashes as they are, so a search of the database finds a name with an umlaut -, and the
     * empty text when no language has a text. A text which was never JSON is itself.
     *
     * @return string
     * @throws \JsonException for a text which is no UTF-8
     */
    public function stored()
    {
        if (!is_object($this->_entries)) {
            return (string) $this->_jsonstring;
        }

        $entries = get_object_vars($this->_entries);

        return $entries === [] ? '' : json_encode($entries, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    /**
     * @param string $langTag the language tag like en_US or de_DE
     * @param string $value   the value for the specified language
     */
    public function set($langTag, $value)
    {
        if ($value == NULL || $langTag == NULL) {
            return;
        }

        $this->_entries->$langTag = $value;
    }

    /**
     * The key of the entry which answers for a language tag: the tag itself, the same tag
     * written another way, the same language of another country - the first of them which holds
     * a text.
     *
     * @param array<string|int, mixed> $entries the entries by their tags, as they are stored
     *
     * @return string|int|null the key; null when no entry of the language holds a text
     */
    private static function entryFor(array $entries, string $tag)
    {
        if ($tag === '') {
            return null;
        }

        if (isset($entries[$tag]) && self::isText($entries[$tag])) {
            return $tag;
        }

        $wanted = self::normalised($tag);
        foreach ($entries as $key => $value) {
            if (self::normalised((string) $key) === $wanted && self::isText($value)) {
                return $key;
            }
        }

        $language = self::languageOf($wanted);
        if ($language === '') {
            return null;
        }
        foreach ($entries as $key => $value) {
            if (self::languageOf(self::normalised((string) $key)) === $language && self::isText($value)) {
                return $key;
            }
        }

        return null;
    }

    /**
     * Whether an entry holds a text: a value which is one, and not empty once trimmed - as
     * PHP's empty() says it, which is how an entry always counted.
     */
    private static function isText($value): bool
    {
        return is_scalar($value) && !empty(trim((string) $value));
    }

    /** A language tag as it is compared: en_US, EN-us and en-US are one tag. */
    private static function normalised(string $tag): string
    {
        return strtolower(str_replace('_', '-', trim($tag)));
    }

    /** The language of a normalised tag: en of en-us. */
    private static function languageOf(string $tag): string
    {
        return explode('-', $tag, 2)[0];
    }

    /** Whether the text was stored without languages: not empty, and no JSON. */
    private function isPlainText(): bool
    {
        if ((string) $this->_jsonstring === '') {
            return false;
        }
        json_decode((string) $this->_jsonstring);

        return json_last_error() !== JSON_ERROR_NONE;
    }

}
