<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Platform;

use Svenbluege\Component\Eventgallery\Site\Library\Common\CookieVisitorState;
use Svenbluege\Component\Eventgallery\Site\Library\Port\VisitorCookieInterface;

defined('ABSPATH') || exit;

/**
 * What WordPress hands the state of a visitor (Common\CookieVisitorState,
 * source/documentation_internal/decisions/visitor-state.md).
 *
 * | Attribute | Value                                                                        |
 * |-----------|------------------------------------------------------------------------------|
 * | name      | `eventgallery_visitor_<md5 of siteurl>`, on a multisite `..._<blog id>_<hash>` |
 * | expires   | none: it ends with the browser session                                       |
 * | path      | COOKIEPATH, the path of the home page of the site                            |
 * | domain    | COOKIE_DOMAIN, usually none: the host of the request alone                   |
 * | Secure    | on a request over HTTPS                                                      |
 * | HttpOnly  | always: no script reads it                                                   |
 * | SameSite  | Lax: sent with a link from another site, not with what another site embeds   |
 *
 * **The secret** is wp_salt('auth') - the keys of wp-config.php - with the id of the site of a
 * network hashed in: on a multisite all sites share the keys, and the cookie of one site
 * proves nothing on another.
 *
 * **The address** of a request is REMOTE_ADDR, and nothing a request can say about itself
 * (X-Forwarded-For, Client-IP, CF-Connecting-IP): WordPress has no setting which says that a
 * proxy stands in front of the site, and a header which is trusted without one lets everybody
 * choose his address, and with it as many attempts as he likes. The place to repair a proxy
 * which does not hand PHP the address of the visitor is the web server (mod_remoteip,
 * real_ip); the filter `eventgallery_visitor_address` is the other.
 */
final class WordPressVisitorCookie implements VisitorCookieInterface
{
    /** The start of the name of the cookie. */
    public const COOKIE = 'eventgallery_visitor_';

    /**
     * @param \Closure|null $send fn (string $name, string $value, array $options): bool sends
     *                            the cookie; setcookie() when none is given. A test hands in a
     *                            recorder
     */
    public function __construct(private readonly ?\Closure $send = null)
    {
    }

    public function name(): string
    {
        // a hash of the plugin's own: no value of the sign-in of WordPress is in the name
        $hash = md5((string) get_option('siteurl'));

        return self::COOKIE . (is_multisite() ? get_current_blog_id() . '_' : '') . $hash;
    }

    public function value(): string
    {
        $name = $this->name();

        return isset($_COOKIE[$name]) && \is_string($_COOKIE[$name]) ? sanitize_text_field(wp_unslash($_COOKIE[$name])) : '';
    }

    public function send(string $value): bool
    {
        $options = [
            // none: the cookie of a browser session, which the browser ends; in the past removes it
            'expires' => $value === '' ? 1 : 0,
            'path' => \defined('COOKIEPATH') && COOKIEPATH ? (string) COOKIEPATH : '/',
            'domain' => \defined('COOKIE_DOMAIN') && COOKIE_DOMAIN ? (string) COOKIE_DOMAIN : '',
            'secure' => is_ssl(),
            'httponly' => true,
            'samesite' => 'Lax',
        ];

        if ($this->send !== null) {
            return (bool) ($this->send)($this->name(), $value, $options);
        }
        if (headers_sent()) {
            return false;
        }

        return setcookie($this->name(), $value, $options);
    }

    public function secret(): string
    {
        return hash_hmac('sha256', 'eventgallery visitor state of site ' . get_current_blog_id(), wp_salt('auth'));
    }

    public function address(): string
    {
        $address = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '';

        /**
         * The address the attempt limit of Event Gallery counts a request by. For a site
         * behind a proxy which the web server does not resolve: return the address of the
         * visitor from a header only this proxy can set.
         *
         * @param string $address REMOTE_ADDR of the request
         */
        $address = apply_filters('eventgallery_visitor_address', $address);

        return \is_string($address) ? $address : '';
    }

    public function maxIdle(): int
    {
        /**
         * How long what a visitor unlocked counts while he does not use it, in seconds: from
         * the last time he unlocked an event, looked at one he unlocked or used his cart. 0
         * for no bound - the cookie then ends with the browser session and with nothing else.
         *
         * @param int $seconds
         */
        return max(0, (int) apply_filters('eventgallery_visitor_state_max_idle', CookieVisitorState::MAX_IDLE));
    }
}
