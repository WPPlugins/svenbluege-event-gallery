<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Design;

defined('ABSPATH') || exit;

/**
 * Whether a value may stand in the style of a theme as the value of a token of a kind.
 *
 * The value ends up between "--eg-name:" and ";" in a style element of every page, so it must
 * not be able to end its declaration or its rule, open a comment, load anything or carry markup.
 * The check is a list of what is allowed, not of what is not: a few characters, the functions
 * of colours and lengths, var() of our own tokens only, and per kind the shape of the value.
 * The browser of the editor checks the same as a convenience; this check is the one which
 * counts, on the server, for a save and for an import alike (concepts/design-editor.md,
 * "Checks").
 */
final class ValueCheck
{
    public const MAX_LENGTH = 200;

    private const FUNCTIONS = ['var', 'calc', 'clamp', 'min', 'max', 'rgb', 'rgba', 'hsl', 'hsla', 'oklch', 'oklab', 'lab', 'lch', 'color-mix'];

    /**
     * The problem with a value of a kind, as the key of a language string, or null for none.
     */
    public static function problem(string $kind, string $value): ?string
    {
        if ($value === '' || strlen($value) > self::MAX_LENGTH) {
            return 'COM_EVENTGALLERY_DESIGN_PROBLEM_SIZE';
        }

        // letters, digits and the few signs values need; no ; { } < > \ @ and no line break
        if (preg_match('/^[A-Za-z0-9#.,%()\/+*"\' _-]+$/', $value) !== 1 || str_contains($value, '/*')) {
            return 'COM_EVENTGALLERY_DESIGN_PROBLEM_CHARACTERS';
        }

        if (!self::balanced($value)) {
            return 'COM_EVENTGALLERY_DESIGN_PROBLEM_CHARACTERS';
        }

        preg_match_all('/([A-Za-z-]+)\(/', $value, $calls);
        foreach ($calls[1] as $function) {
            if (!in_array(strtolower($function), self::FUNCTIONS, true)) {
                return 'COM_EVENTGALLERY_DESIGN_PROBLEM_FUNCTION';
            }
        }

        preg_match_all('/var\(([^)]*)\)/i', $value, $vars);
        foreach ($vars[1] as $name) {
            if (preg_match('/^--eg-[a-z0-9-]+$/', trim($name)) !== 1) {
                return 'COM_EVENTGALLERY_DESIGN_PROBLEM_FUNCTION';
            }
        }

        return self::shapeOf($kind, $value) ? null : 'COM_EVENTGALLERY_DESIGN_PROBLEM_' . strtoupper($kind);
    }

    private static function balanced(string $value): bool
    {
        $depth = 0;
        foreach (str_split($value) as $char) {
            $depth += $char === '(' ? 1 : ($char === ')' ? -1 : 0);
            if ($depth < 0) {
                return false;
            }
        }

        return $depth === 0 && substr_count($value, '"') % 2 === 0 && substr_count($value, "'") % 2 === 0;
    }

    private static function shapeOf(string $kind, string $value): bool
    {
        $function = '(?:' . implode('|', self::FUNCTIONS) . ')\(.*\)';
        $quote = '/["\']/';

        switch ($kind) {
            case Tokens::PAIR:
            case Tokens::COLOUR:
            case Tokens::DERIVED:
                return preg_match('/^(?:#(?:[0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})|[a-z]+|' . $function . ')$/i', $value) === 1
                    && preg_match($quote, $value) !== 1;
            case Tokens::LENGTH:
                return preg_match('/^(?:0|-?\d*\.?\d+(?:px|rem|em|%|vw|vh|vmin|vmax|cqi|ch)|(?:calc|clamp|min|max|var)\(.*\))$/i', $value) === 1
                    && preg_match($quote, $value) !== 1;
            case Tokens::NUMBER:
                return preg_match('/^(?:\d*\.?\d+|var\(.*\))$/', $value) === 1;
            case Tokens::DURATION:
                return preg_match('/^(?:\d*\.?\d+(?:ms|s)|var\(.*\))$/', $value) === 1;
            case Tokens::SHADOW:
                return preg_match($quote, $value) !== 1;
            case Tokens::FONT:
                // a name of a vendor, as -apple-system, starts with a hyphen
                $name = '(?:"[A-Za-z0-9 -]+"|\'[A-Za-z0-9 -]+\'|-?[A-Za-z][A-Za-z0-9 -]*)';

                return preg_match('/^' . $name . '(?:\s*,\s*' . $name . ')*$/', $value) === 1;
        }

        return false;
    }
}
