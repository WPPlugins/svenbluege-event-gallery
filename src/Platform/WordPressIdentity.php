<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Platform;

use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Port\IdentityInterface;
use Svenbluege\Component\Eventgallery\Site\Library\Port\VisitorInterface;

defined('ABSPATH') || exit;

/**
 * The visitor of the request on WordPress: the current user.
 */
final class WordPressIdentity implements IdentityInterface
{
    /**
     * Asks WordPress every time. WordPress knows its current user only after its plugins
     * are loaded; whoever asks before gets a guest instead of a fatal error.
     */
    public function current(): VisitorInterface
    {
        return new WordPressVisitor(\function_exists('wp_get_current_user') ? wp_get_current_user() : new \WP_User(0));
    }

    /**
     * The login page of WordPress (wp_login_url()), which takes the address to come back to
     * as `redirect_to` and which a plugin may replace by a page of its own (the filter
     * login_url).
     */
    public function loginUrl(string $return): string
    {
        return wp_login_url($return);
    }

    /**
     * The login page of WordPress, which leads back to a page of the application: the page
     * through the URL builder, as a visitor reaches it.
     */
    public function signInUrl(string $page): string
    {
        return wp_login_url(Container::urlBuilder()->url($page, false, true));
    }

    /**
     * The registration page of WordPress (wp_registration_url(), which a plugin may replace), or
     * '' when the site takes no registrations (Settings - General, *Anyone can register*).
     *
     * A new member of WordPress is not signed in: he gets a mail to set his password first. So
     * the way back (`redirect_to`, which WordPress follows after the registration) is not the
     * page itself, where he would stand as a guest without a word, but the sign-in page with the
     * note of WordPress "Registration complete. Please check your email" - which leads to the
     * page once he has signed in. Each address is encoded once, as a value of the address it is
     * in, so the way back keeps its own query.
     */
    public function registrationUrl(string $page): string
    {
        if (!get_option('users_can_register')) {
            return '';
        }

        $signIn = add_query_arg('checkemail', 'registered', $this->signInUrl($page));

        return add_query_arg('redirect_to', rawurlencode($signIn), (string) wp_registration_url());
    }

    /**
     * The sign-out of WordPress (wp_logout_url(), with the nonce of the visitor), which leads back
     * to a page of the application (`redirect_to`): the page through the URL builder, as a visitor
     * reaches it. WordPress follows only an address of its own site (wp_safe_redirect()).
     */
    public function logoutUrl(string $page): string
    {
        return wp_logout_url(Container::urlBuilder()->url($page, false, true));
    }

    /**
     * The administration email address of the site (Settings - General). WordPress has no flag
     * "receives system mails", and every administrator of an agency would get every order: a
     * site which wants other or more addresses answers the filter eventgallery_admin_recipients,
     * which gets the list of addresses. What is no address is dropped, and an empty list sends
     * no copy.
     */
    public function mailAdmins(): array
    {
        $recipients = apply_filters('eventgallery_admin_recipients', [(string) get_option('admin_email')]);

        $addresses = [];
        foreach (\is_array($recipients) ? $recipients : [] as $recipient) {
            $address = \is_string($recipient) ? sanitize_email($recipient) : '';
            if ($address !== '' && is_email($address) !== false && !\in_array($address, $addresses, true)) {
                $addresses[] = $address;
            }
        }

        return $addresses;
    }
}
