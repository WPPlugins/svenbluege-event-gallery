<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Helper;

use Svenbluege\Component\Eventgallery\Site\Library\Container;

defined('ABSPATH') || exit;

/**
 * Turns the HTML of a mail into the text part of the same mail.
 *
 * A mail with only an HTML part is rated worse by spam filters, and a mail program which shows
 * text - a watch, a screen reader setup, a cautious company - shows nothing. The html2text of
 * PHPMailer drops the address of a link, and the links are what our mails are about: pay now,
 * download your files. So this one keeps them, as "label (address)".
 *
 * It is made for the mails we render, not for HTML in general: tables are layout, one row is one
 * line.
 */
class MailTextConverter
{
    /**
     * @param string $html
     * @return string
     */
    public static function toText($html) {
        $text = (string)$html;

        // what nobody reads: the head, styles, scripts, comments (Outlook's conditional ones too)
        $text = preg_replace('#<head\b.*?</head>#is', '', $text);
        $text = preg_replace('#<(style|script|title)\b.*?</\1>#is', '', $text);
        $text = preg_replace('#<!--.*?-->#s', '', $text);

        // the preheader is hidden in the HTML part and would be a stray first line here
        $text = preg_replace('#<(div|span)\b[^>]*display\s*:\s*none[^>]*>.*?</\1>#is', '', $text);

        // The line breaks of the source mean nothing in HTML.
        $text = preg_replace('/\s+/u', ' ', $text);

        $text = preg_replace_callback('#<a\b([^>]*)>(.*?)</a>#is', function ($match) {
            $label = trim(html_entity_decode(Container::textFilter()->withoutTags($match[2]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $url = null;

            if (preg_match('/\bhref\s*=\s*(["\'])(.*?)\1/is', $match[1], $href)) {
                $url = trim(html_entity_decode($href[2], ENT_QUOTES | ENT_HTML5, 'UTF-8'));

                if ($url === '' || $url[0] === '#') {
                    $url = null;
                } else {
                    $url = preg_replace('/^mailto:/i', '', $url);
                }
            }

            // What this returns goes back into the HTML string and through withoutTags()
            // further down, so it has to be HTML again. Label and address are decoded
            // above; a "<" in either of them would look like the start of a tag there and
            // take everything up to the next ">" with it - the rest of the mail, if there
            // is no ">". The name of a shop is enough to trigger it.
            if ($url === null) {
                return htmlspecialchars($label, ENT_QUOTES, 'UTF-8');
            }

            if ($label === '' || $label === $url) {
                return htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
            }

            return htmlspecialchars($label . ' (' . $url . ')', ENT_QUOTES, 'UTF-8');
        }, $text);

        $text = preg_replace('#<br\s*/?>#i', "\n", $text);
        $text = preg_replace('#<li\b[^>]*>#i', "\n- ", $text);
        // a block also starts a paragraph: "<a>Pay now</a><p>If the button ..." has no end tag in between
        $text = preg_replace('#<(h[1-6]|p|table|ul|ol|blockquote)\b[^>]*>#i', "\n\n", $text);
        $text = preg_replace('#</(h[1-6]|p|div|table|ul|ol|blockquote)>#i', "\n\n", $text);
        $text = preg_replace('#</(tr|li)>#i', "\n", $text);
        // the cells of a row stay on one line
        $text = preg_replace('#</(td|th)>#i', '  ', $text);

        $text = Container::textFilter()->withoutTags($text);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = str_replace("\xC2\xA0", ' ', $text);

        $lines = array_map(function ($line) {
            return trim(preg_replace('/[ \t]+/u', ' ', $line));
        }, explode("\n", $text));

        $text = implode("\n", $lines);
        $text = preg_replace("/\n{3,}/", "\n\n", $text);

        return trim($text) . "\n";
    }
}
