<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Captcha;

use Svenbluege\Eventgallery\WordPress\Addresses\Address;

defined('ABSPATH') || exit;

/**
 * The captcha of the forms a visitor sends: the image by mail, the report and the order tracking
 * (architecture/wordpress-orders.md, "The captcha of the visitor forms"). Event Gallery runs no
 * captcha of its own and talks to no service: a captcha plugin answers a pair of filters.
 *
 * - `eventgallery_captcha_markup` ('', $form): the markup of the field. It is printed in front of
 *   the buttons of the form, through a fixed list of tags and attributes (allowed()) - no script, no
 *   style element, no frame, no handler. A plugin queues its script the WordPress way.
 * - `eventgallery_captcha_verify` (true, $form): whether the request solved the captcha. Only the
 *   value `true` lets a form through; the check runs before anything is taken or counted.
 *
 * `$form` is one of FORMS. The adapters for two plugins (Turnstile, HCaptcha) answer the pair when
 * their plugin is set up; without any answer every form works as it always did.
 */
final class Captcha
{
    /** The form of the order tracking; the image forms are Address::FORM_SHAREMAIL and FORM_REPORT. */
    public const TRACKORDER = 'trackorder';

    /** The names `$form` takes. */
    public const FORMS = [Address::FORM_SHAREMAIL, Address::FORM_REPORT, self::TRACKORDER];

    private const ATTRIBUTES = [
        'class' => true, 'id' => true, 'style' => true, 'tabindex' => true, 'data-*' => true,
        'aria-label' => true, 'aria-hidden' => true, 'aria-live' => true, 'aria-describedby' => true, 'aria-labelledby' => true,
    ];

    private static bool $adapted = false;

    /** The tags and attributes of the markup a plugin may print into a form; everything else is cut. */
    private static function allowed(): array
    {
        $attributes = self::ATTRIBUTES;

        return [
            'div' => $attributes,
            'span' => $attributes,
            'p' => $attributes,
            'small' => $attributes,
            'a' => $attributes + ['href' => true, 'target' => true, 'rel' => true],
            'label' => $attributes + ['for' => true],
            'input' => $attributes + ['type' => true, 'name' => true, 'value' => true, 'autocomplete' => true, 'readonly' => true, 'inputmode' => true],
            'h-captcha' => $attributes,
            'br' => ['class' => true],
        ];
    }

    /** The markup of the field for a form, cut down to the allowed list; '' where no plugin answers. */
    public static function markup(string $form): string
    {
        self::adapt();
        $markup = apply_filters('eventgallery_captcha_markup', '', $form);

        if (!\is_string($markup)) {
            return '';
        }
        // wp_kses() drops a tag and keeps its text: the text of a script or a style would be printed
        $markup = (string) preg_replace('~<(script|style|iframe|noscript|object|embed|template)\b[^>]*>.*?</\1\s*>~is', '', $markup);

        return wp_kses($markup, self::allowed());
    }

    /** Whether the request solved the captcha of the form - true where no plugin asks one. */
    public static function verify(string $form): bool
    {
        self::adapt();

        return apply_filters('eventgallery_captcha_verify', true, $form) === true;
    }

    /**
     * The page of a form with the field in front of its buttons - else in front of the end of the
     * form; a page without a form is returned as it is.
     */
    public static function insert(string $html, string $form): string
    {
        $markup = self::markup($form);
        if ($markup === '') {
            return $html;
        }
        foreach (['<div class="eg-form__actions">', '</form>'] as $anchor) {
            $at = strpos($html, $anchor);
            if ($at !== false) {
                return substr($html, 0, $at) . $markup . substr($html, $at);
            }
        }

        return $html;
    }

    /**
     * Hooks the adapters on the first ask of a form, like Seo\Bridge on the first page: a request
     * which shows no such form never loads them. Turnstile goes first - a site with both plugins
     * gets one field - and each adapter answers only while its plugin is set up.
     */
    private static function adapt(): void
    {
        if (self::$adapted) {
            return;
        }
        self::$adapted = true;
        foreach ([Turnstile::class, HCaptcha::class] as $adapter) {
            add_filter('eventgallery_captcha_markup', [$adapter, 'markup'], 10, 2);
            add_filter('eventgallery_captcha_verify', [$adapter, 'verify'], 10, 2);
        }
    }
}
