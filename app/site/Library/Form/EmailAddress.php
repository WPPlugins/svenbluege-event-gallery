<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Form;

defined('ABSPATH') || exit;

/**
 * The rule `email` of a form field, as Joomla's EmailRule tests an address (without its options
 * unique, tld, multiple and validDomains, which no form of the site names): the expression of
 * the HTML standard for an input of the type email, after the labels of the domain are written
 * in ASCII (an international domain). Like Joomla it looks at the first two parts around an @
 * only. Without the intl extension a domain in other letters is refused.
 */
final class EmailAddress
{
    private const PATTERN = "^[a-zA-Z0-9.!#$%&'*+\\/=?^_`{|}~-]+@[a-zA-Z0-9](?:[a-zA-Z0-9-]{0,61}[a-zA-Z0-9])"
        . "?(?:\\.[a-zA-Z0-9](?:[a-zA-Z0-9-]{0,61}[a-zA-Z0-9])?)*$";

    public static function isValid(string $address): bool
    {
        $parts = explode('@', $address);
        $address = $parts[0];
        if (!empty($parts[1])) {
            $labels = [];
            foreach (explode('.', $parts[1]) as $label) {
                $ascii = self::label($label, 'idn_to_ascii');
                if ($ascii === null) {
                    return false;
                }
                $labels[] = $ascii;
            }
            $address .= '@' . implode('.', $labels);
        }

        return preg_match(chr(1) . self::PATTERN . chr(1) . 'u', $address) === 1;
    }

    /** An address of an international domain in its letters, as Joomla's email field shows it. */
    public static function toUtf8(string $address): string
    {
        $parts = explode('@', $address);
        $address = $parts[0];
        if (!empty($parts[1])) {
            $labels = [];
            foreach (explode('.', $parts[1]) as $label) {
                $labels[] = self::label($label, 'idn_to_utf8') ?? $label;
            }
            $address .= '@' . implode('.', $labels);
        }

        return $address;
    }

    /**
     * @return string|null the label converted; an ASCII label stays as it is; null where it
     *                     cannot be converted
     */
    private static function label(string $label, string $function): ?string
    {
        $isAscii = preg_match('/^[\x00-\x7F]*$/', $label) === 1;
        if ($function === 'idn_to_ascii' ? $isAscii : stripos($label, 'xn--') !== 0) {
            return $label;
        }
        if (!function_exists($function)) {
            return null;
        }
        $converted = $function($label, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46);

        return is_string($converted) && $converted !== '' ? $converted : null;
    }
}
