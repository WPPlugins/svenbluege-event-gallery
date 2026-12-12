<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Mail\Template;

use Svenbluege\Component\Eventgallery\Site\Library\Common\Quoted;

defined('ABSPATH') || exit;

/**
 * The modifiers of the mail templates: what stands behind a | in a tag and changes the value in
 * front of it, {$data->order->message|escape|nl2br}.
 *
 * Each does what the modifier of the same name did in Smarty, which the templates were written
 * for; ModifiersTest holds the answers Smarty gave. The list is short on purpose - what a mail
 * needs, not what a template engine can have.
 */
final class Modifiers
{
    public const NAMES = [
        'escape', 'default', 'nl2br', 'date_format', 'replace', 'upper', 'lower', 'capitalize',
        'truncate', 'cat', 'strip_tags', 'string_format', 'number_format', 'count',
    ];

    /** How escape can write a value; html is what a mail needs nearly always. */
    public const ESCAPE_TYPES = ['html', 'htmlall', 'url', 'quotes', 'javascript', 'mail'];

    /** The letters of strftime() a date format may hold, in the letters of DateTime::format(). */
    private const DATE_LETTERS = [
        '%a' => 'D', '%A' => 'l', '%d' => 'd', '%u' => 'N', '%w' => 'w', '%V' => 'W', '%G' => 'o',
        '%b' => 'M', '%B' => 'F', '%h' => 'M', '%m' => 'm', '%y' => 'y', '%Y' => 'Y',
        '%H' => 'H', '%I' => 'h', '%M' => 'i', '%p' => 'A', '%P' => 'a', '%S' => 's',
        '%r' => 'h:i:s A', '%R' => 'H:i', '%T' => 'H:i:s', '%X' => 'H:i:s', '%z' => 'O', '%Z' => 'T',
        '%c' => 'D M j H:i:s Y', '%D' => 'm/d/y', '%F' => 'Y-m-d', '%x' => 'm/d/y', '%s' => 'U',
    ];

    /**
     * @param string  $name      one of NAMES
     * @param mixed   $value     the value in front of the |
     * @param mixed[] $arguments what follows the name, each behind a colon
     * @param \Closure(string): \Throwable $problem makes the exception for what is wrong from the
     *        words for it; the engine, which knows the template and the line, hands it in
     * @return mixed
     * @throws \Throwable what $problem made
     */
    public static function apply(string $name, $value, array $arguments, \Closure $problem)
    {
        switch ($name) {
            case 'default':
                return $value === null || $value === '' ? ($arguments[0] ?? '') : $value;

            case 'count':
                return \is_array($value) || $value instanceof \Countable ? \count($value) : ($value === null ? 0 : 1);

            case 'escape':
                return self::escape(self::text($value), (string) ($arguments[0] ?? 'html'), $problem);

            case 'nl2br':
                return nl2br(self::text($value));

            case 'date_format':
                return self::dateFormat($value, $arguments[0] ?? null, $arguments[1] ?? '');

            case 'replace':
                if (\count($arguments) < 2) {
                    throw $problem("replace needs what to look for and what to put there: |replace:'%s':\$value.");
                }

                return str_replace(self::text($arguments[0]), self::text($arguments[1]), self::text($value));

            case 'upper':
                return self::upper(self::text($value));

            case 'lower':
                return self::lower(self::text($value));

            case 'capitalize':
                return self::capitalize(self::text($value));

            case 'truncate':
                return self::truncate(self::text($value), (int) ($arguments[0] ?? 80), self::text($arguments[1] ?? '...'), (bool) ($arguments[2] ?? false));

            case 'cat':
                return self::text($value) . implode('', array_map([self::class, 'text'], $arguments));

            case 'strip_tags':
                // a tag gives way to a blank, so that the words around it stay apart; without one when asked
                return preg_replace('~<[^>]*?>~', ($arguments[0] ?? true) ? ' ' : '', self::text($value));

            case 'string_format':
                if (!isset($arguments[0])) {
                    throw $problem("string_format needs a format: |string_format:'%.2f'.");
                }
                try {
                    return sprintf(self::text($arguments[0]), $value);
                } catch (\ValueError | \ArgumentCountError $error) {
                    throw $problem('string_format cannot use the format ' . json_encode(self::text($arguments[0]), Quoted::FLAGS) . '.');
                }

            case 'number_format':
                return number_format((float) (is_numeric($value) ? $value : 0), (int) ($arguments[0] ?? 0), self::text($arguments[1] ?? '.'), self::text($arguments[2] ?? ','));
        }

        throw $problem(json_encode($name, Quoted::FLAGS) . ' is no modifier.');
    }

    /** A value as the text a template prints. */
    public static function text($value): string
    {
        if (\is_string($value)) {
            return $value;
        }
        if ($value === null || $value === false) {
            return '';
        }
        if (\is_scalar($value)) {
            return (string) $value;
        }
        if (\is_array($value)) {
            return 'Array';
        }

        return $value instanceof \Stringable ? (string) $value : '';
    }

    /**
     * Texts are UTF-8. PHP's functions for that come with its mbstring extension, which a host
     * may lack; then a text is counted and cut in bytes and only a-z change their case.
     */
    public static function length(string $value): int
    {
        return \function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : \strlen($value);
    }

    private static function part(string $value, int $start, int $length): string
    {
        return \function_exists('mb_substr') ? mb_substr($value, $start, $length, 'UTF-8') : substr($value, $start, $length);
    }

    private static function upper(string $value): string
    {
        return \function_exists('mb_strtoupper') ? mb_strtoupper($value, 'UTF-8') : strtoupper($value);
    }

    private static function lower(string $value): string
    {
        return \function_exists('mb_strtolower') ? mb_strtolower($value, 'UTF-8') : strtolower($value);
    }

    private static function escape(string $value, string $type, \Closure $problem): string
    {
        switch ($type) {
            case 'html':
                return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401, 'UTF-8');

            case 'htmlall':
                return htmlentities($value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401, 'UTF-8');

            case 'url':
                return rawurlencode($value);

            case 'quotes':
                // a single quote which has no backslash yet gets one
                return preg_replace("~(?<!\\\\)'~", "\\'", $value);

            case 'javascript':
                return strtr($value, ['\\' => '\\\\', "'" => "\\'", '"' => '\\"', "\r" => '\\r', "\n" => '\\n', '</' => '<\\/']);

            case 'mail':
                return str_replace(['@', '.'], [' [AT] ', ' [DOT] '], $value);
        }

        throw $problem('escape does not know the kind ' . json_encode($type, Quoted::FLAGS) . '. It knows: html, htmlall, url, quotes, javascript, mail.');
    }

    /**
     * A date or a time as text. A format with % is one of strftime(), "%d.%m.%Y"; without, one
     * of date(), "j F Y". The names of days and months are English.
     *
     * A date is printed as it is written: "2026-10-08 14:05" stays 14:05 whatever the time
     * zone of the server is. A time stamp, which names no place, is printed in UTC.
     *
     * @param mixed $value   a time stamp, a date as text, or a DateTime
     * @param mixed $format  default "%b %e, %Y"
     * @param mixed $default the date to print when there is none
     */
    private static function dateFormat($value, $format, $default): string
    {
        if (empty($value) || $value === '0000-00-00' || $value === '0000-00-00 00:00:00') {
            if (empty($default)) {
                return '';
            }
            $value = $default;
        }

        $moment = self::moment($value);
        $format = $format === null || $format === '' ? '%b %e, %Y' : self::text($format);
        if (!str_contains($format, '%')) {
            return $moment->format($format);
        }

        return preg_replace_callback('~%.~s', static function (array $match) use ($moment): string {
            switch ($match[0]) {
                case '%%': return '%';
                case '%n': return "\n";
                case '%t': return "\t";
                case '%e': return str_pad($moment->format('j'), 2, ' ', STR_PAD_LEFT);
                case '%k': return str_pad($moment->format('G'), 2, ' ', STR_PAD_LEFT);
                case '%l': return str_pad($moment->format('g'), 2, ' ', STR_PAD_LEFT);
                case '%j': return str_pad((string) ((int) $moment->format('z') + 1), 3, '0', STR_PAD_LEFT);
                case '%C': return str_pad((string) intdiv((int) $moment->format('Y'), 100), 2, '0', STR_PAD_LEFT);
                case '%g': return substr($moment->format('o'), -2);
            }

            return isset(self::DATE_LETTERS[$match[0]]) ? $moment->format(self::DATE_LETTERS[$match[0]]) : $match[0];
        }, $format);
    }

    /**
     * A value as a moment: a DateTime, a time stamp, the time stamp of MySQL (20261008140509),
     * or a date as text. What is no date is now, as it was with Smarty.
     *
     * @param mixed $value
     */
    private static function moment($value): \DateTimeImmutable
    {
        $utc = new \DateTimeZone('UTC');

        if ($value instanceof \DateTimeInterface) {
            return \DateTimeImmutable::createFromInterface($value);
        }
        if (is_numeric($value) && \strlen((string) $value) !== 14) {
            return (new \DateTimeImmutable('@' . (int) $value))->setTimezone($utc);
        }

        $text = self::text($value);
        if (is_numeric($value)) {
            $text = substr($text, 0, 8) . ' ' . substr($text, 8, 2) . ':' . substr($text, 10, 2) . ':' . substr($text, 12, 2);
        }

        try {
            return new \DateTimeImmutable($text, $utc);
        } catch (\Exception $noDate) {
            return new \DateTimeImmutable('now', $utc);
        }
    }

    /** The first letter of every word in capitals; a word with a digit in it stays as it is. */
    private static function capitalize(string $value): string
    {
        $upper = preg_replace_callback("~(^|[^\p{L}'])([\p{Ll}])~u", static fn (array $match): string => $match[1] . self::upper($match[2]), $value);
        if ($upper === null) {
            return $value;
        }

        if (preg_match_all('~\b([\p{L}]*[\p{N}]+[\p{L}]*)\b~u', $value, $matches, PREG_OFFSET_CAPTURE)) {
            foreach ($matches[1] as [$word, $offset]) {
                $upper = substr_replace($upper, self::lower($word), $offset, \strlen($word));
            }
        }

        return preg_replace_callback("~((^|\s)['\"])(\w)~u", static fn (array $match): string => $match[1] . self::upper($match[3]), $upper) ?? $upper;
    }

    /** At most $length characters, the end mark counted in, cut between words unless $inWords. */
    private static function truncate(string $value, int $length, string $end, bool $inWords): string
    {
        if ($length === 0) {
            return '';
        }
        if (self::length($value) <= $length) {
            return $value;
        }

        $length -= min($length, self::length($end));
        if (!$inWords) {
            $value = preg_replace('~\s+?(\S+)?$~u', '', self::part($value, 0, $length + 1)) ?? $value;
        }

        return self::part($value, 0, $length) . $end;
    }
}
