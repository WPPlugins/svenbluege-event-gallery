<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Helper;

defined('ABSPATH') || exit;

/**
 * Marks the control a form field printed as invalid: `aria-invalid="true"` and the id of the
 * error below it in `aria-describedby`, next to the help the control may already name there. The
 * field prints its control itself - the fields of the component and the core fields of Joomla
 * alike -, so the mark goes onto the first input, select or text area of that markup.
 */
class FieldMarkup
{
    public static function withError(string $html, string $errorId): string
    {
        return (string) preg_replace_callback(
            '/<(input|select|textarea)\b([^>]*)>/i',
            function (array $tag) use ($errorId) {
                $attributes = $tag[2];
                $selfClosing = '';
                if (substr($attributes, -1) === '/') {
                    $selfClosing = '/';
                    $attributes = substr($attributes, 0, -1);
                }

                $attributes = preg_replace('/\saria-invalid="[^"]*"/i', '', $attributes);
                if (preg_match('/\saria-describedby="([^"]*)"/i', $attributes, $describedBy)) {
                    $ids = trim($describedBy[1] . ' ' . $errorId);
                    $attributes = str_replace($describedBy[0], ' aria-describedby="' . htmlspecialchars($ids, ENT_QUOTES, 'UTF-8') . '"', $attributes);
                } else {
                    $attributes .= ' aria-describedby="' . htmlspecialchars($errorId, ENT_QUOTES, 'UTF-8') . '"';
                }

                return '<' . $tag[1] . rtrim($attributes) . ' aria-invalid="true"' . $selfClosing . '>';
            },
            $html,
            1
        );
    }
}
