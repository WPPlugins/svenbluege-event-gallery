<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Platform;

defined('ABSPATH') || exit;

/**
 * What a request sent, cleaned while it is read. Every value comes from the body or the query
 * PHP received (filter_input()), so no slash of WordPress is in it, and passes a filter of
 * WordPress on the way: nothing in the plugin reads a raw value, but the password of an event
 * (WordPressApplication::postedPassword()).
 *
 * - **text()** and **texts()**: one line of plain text, sanitize_text_field() - a word of an
 *   address, an id, a key, a search.
 * - **typed()**, **typedList()** and **all()**: the text as it was typed, without what no text
 *   holds (typedText()) - the name of a folder or a file, the fields of a form whose own
 *   filter comes next, a message. sanitize_text_field() is wrong for them: it removes tags,
 *   line breaks, double spaces and `%41`, which a name and a text may hold.
 *
 * The check of a value - a list of known words, a pattern, the filter of a form field - stays
 * with the code which reads it.
 */
final class Input
{
    /** One line of plain text; null when the request does not name it or names a list. */
    public static function text(int $type, string $name): ?string
    {
        $value = filter_input($type, $name, FILTER_CALLBACK, ['options' => 'sanitize_text_field']);

        return \is_string($value) ? $value : null;
    }

    /**
     * A list of lines of plain text, nested as it was sent; [] when the request does not name it
     * or names one value.
     *
     * @return array<int|string, mixed>
     */
    public static function texts(int $type, string $name): array
    {
        $value = filter_input($type, $name, FILTER_CALLBACK, ['options' => 'sanitize_text_field']);

        return \is_array($value) ? $value : [];
    }

    /** A text as it was typed; null when the request does not name it or names a list. */
    public static function typed(int $type, string $name): ?string
    {
        $value = filter_input($type, $name, FILTER_CALLBACK, ['options' => [self::class, 'typedText']]);

        return \is_string($value) ? $value : null;
    }

    /**
     * A list of texts as they were typed, nested as it was sent; [] when the request does not
     * name it or names one value.
     *
     * @return array<int|string, mixed>
     */
    public static function typedList(int $type, string $name): array
    {
        $value = filter_input($type, $name, FILTER_CALLBACK, ['options' => [self::class, 'typedText']]);

        return \is_array($value) ? $value : [];
    }

    /**
     * Every value of the body or the query, as it was typed.
     *
     * @return array<int|string, mixed>
     */
    public static function all(int $type): array
    {
        // The names of the values, read with a filter which keeps no text: each value itself is
        // read through typedText() below.
        $names = array_keys((array) filter_input_array($type, FILTER_VALIDATE_BOOLEAN));
        if ($names === []) {
            return [];
        }
        $values = filter_input_array($type, array_fill_keys($names, ['filter' => FILTER_CALLBACK, 'options' => [self::class, 'typedText']]), false);

        return \is_array($values) ? $values : [];
    }

    /**
     * A text without what no text holds: '' for bytes which are no UTF-8, and no control
     * character but the tab and the line break.
     */
    public static function typedText(string $value): string
    {
        return (string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', wp_check_invalid_utf8($value));
    }
}
