<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Captcha;

defined('ABSPATH') || exit;

/**
 * The adapter for the plugin Simple Cloudflare Turnstile: its functions `cfturnstile_field_show()`
 * and `cfturnstile_check()`. The plugin talks to its service; this class only asks it.
 *
 * It answers only while the plugin is loaded, has both keys and is not waiting for its first test
 * (`cfturnstile_tested` is empty or `yes`; the plugin sets `no` on activation and starts none of
 * its forms before) - the plugin's own gate: a plugin without keys must not lock a form. A markup or a verdict another filter gave before is left as it is.
 */
final class Turnstile
{
    /** Whether the plugin is there and set up. */
    public static function isActive(): bool
    {
        return \function_exists('cfturnstile_field_show') && \function_exists('cfturnstile_check')
            && (string) get_option('cfturnstile_key', '') !== ''
            && (string) get_option('cfturnstile_secret', '') !== ''
            && \in_array(get_option('cfturnstile_tested', ''), ['', 'yes'], true);
    }

    /**
     * @param mixed $markup what the filters before gave
     *
     * @return mixed
     */
    public static function markup($markup, $form = '')
    {
        if ($markup !== '' || !self::isActive()) {
            return $markup;
        }
        $show = 'cfturnstile_field_show';
        ob_start();
        $show('', '', 'eventgallery-' . $form, '-eventgallery-' . $form);

        return (string) ob_get_clean();
    }

    /**
     * @param mixed $verdict what the filters before said
     *
     * @return mixed
     */
    public static function verify($verdict, $form = '')
    {
        if ($verdict !== true || !self::isActive()) {
            return $verdict;
        }
        $check = 'cfturnstile_check';
        $answer = $check();

        return \is_array($answer) && ($answer['success'] ?? false) === true;
    }
}
