<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Administrator\Library\Downloadlog;

defined('ABSPATH') || exit;

/**
 * The short form of a user agent for the download log: "Firefox 142 · Windows", "Safari 19 ·
 * iPhone", "Googlebot-Image 1.0". It names the browser and its major version and the system, or a
 * bot by its name; what it does not know stays empty, and the list shows the full user agent below
 * it anyway. It only reads - whether a download was a bot is what the log stored (isbot). See
 * documentation_internal/concepts/download-log.md.
 */
class UserAgent
{
    /** Bots the log meets, by the word of their user agent; the first match names it. */
    private const BOTS = [
        'Googlebot-Image', 'Googlebot', 'bingbot', 'Applebot', 'DuckDuckBot', 'YandexImages', 'YandexBot',
        'Baiduspider', 'facebookexternalhit', 'Twitterbot', 'Slackbot', 'LinkedInBot', 'AhrefsBot',
        'SemrushBot', 'MJ12bot', 'PetalBot', 'GPTBot', 'ClaudeBot', 'CCBot', 'Bytespider',
    ];

    /** Browsers, in the order they have to be asked: Edge and Opera also say Chrome, Chrome also says Safari. */
    private const BROWSERS = [
        ['Edg', 'Edge'], ['OPR', 'Opera'], ['SamsungBrowser', 'Samsung Internet'], ['Firefox', 'Firefox'],
        ['FxiOS', 'Firefox'], ['CriOS', 'Chrome'], ['Chrome', 'Chrome'],
    ];

    public static function short(string $userAgent): string
    {
        $userAgent = trim($userAgent);
        if ($userAgent === '') {
            return '';
        }

        foreach (self::BOTS as $bot) {
            if (preg_match('~' . preg_quote($bot, '~') . '(?:/([\d.]+))?~i', $userAgent, $match)) {
                return trim($bot . ' ' . ($match[1] ?? ''));
            }
        }

        $parts = array_values(array_filter([self::browser($userAgent), self::system($userAgent)], static fn($part) => $part !== ''));

        return implode(' · ', $parts);
    }

    private static function browser(string $userAgent): string
    {
        foreach (self::BROWSERS as [$token, $name]) {
            if (preg_match('~(?<![A-Za-z])' . preg_quote($token, '~') . '/(\d+)~', $userAgent, $match)) {
                return $name . ' ' . $match[1];
            }
        }

        // Safari names its version apart from its engine
        if (strpos($userAgent, 'Safari/') !== false && preg_match('~Version/(\d+)~', $userAgent, $match)) {
            return 'Safari ' . $match[1];
        }

        return '';
    }

    private static function system(string $userAgent): string
    {
        $systems = [
            'iPhone' => 'iPhone', 'iPad' => 'iPad', 'Android' => 'Android', 'Windows' => 'Windows',
            'Macintosh' => 'macOS', 'CrOS' => 'ChromeOS', 'Linux' => 'Linux',
        ];
        foreach ($systems as $token => $name) {
            if (strpos($userAgent, $token) !== false) {
                return $name;
            }
        }

        return '';
    }
}
