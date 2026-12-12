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
 * The adapter for the plugin hCaptcha for WP: its helpers `HCaptcha::form()` and
 * `API::verify_request()`. The plugin talks to its service; this class only asks it.
 *
 * It answers only while the plugin is loaded and has a site key and a secret key for its mode (the
 * test modes of the plugin bring their own pair), and not while Simple Cloudflare
 * Turnstile answers (Turnstile goes first). A markup or a verdict another filter gave before is
 * left as it is.
 */
final class HCaptcha
{
    private const FORM = '\\HCaptcha\\Helpers\\HCaptcha';
    private const API = '\\HCaptcha\\Helpers\\API';

    /** Whether the plugin is there and has its keys, and Turnstile does not answer. */
    public static function isActive(): bool
    {
        if (Turnstile::isActive() || !class_exists(self::FORM) || !method_exists(self::FORM, 'form') || !class_exists(self::API) || !method_exists(self::API, 'verify_request')) {
            return false;
        }
        if (!\function_exists('hcaptcha')) {
            return false;
        }
        $main = hcaptcha();
        $settings = \is_object($main) && method_exists($main, 'settings') ? $main->settings() : null;

        return \is_object($settings) && method_exists($settings, 'get_site_key') && method_exists($settings, 'get_secret_key')
            && $settings->get_site_key() !== '' && $settings->get_secret_key() !== '';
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

        return (string) \call_user_func([self::FORM, 'form'], ['id' => ['source' => [plugin_basename(EVENTGALLERY_PLUGIN_FILE)], 'form_id' => (string) $form]]);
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

        // null is the answer for a solved captcha, a text is the reason of a refusal
        return \call_user_func([self::API, 'verify_request']) === null;
    }
}
