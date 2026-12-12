<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Port;

defined('ABSPATH') || exit;

/**
 * Who the visitor of the current request is.
 *
 * The application asks every time it needs to know and keeps nothing: the identity changes
 * within a request - a login, a test which signs a user in.
 */
interface IdentityInterface
{
    /**
     * @return VisitorInterface the visitor of the request. Never fails: where there is no
     *         visitor - a command of the console - it is a guest
     */
    public function current(): VisitorInterface;

    /**
     * The address of the page where a visitor signs in, which brings him back afterwards:
     * where a guest is sent who opens an event limited to user groups, and the way to
     * another account for a user outside those groups.
     *
     * @param string $return the URL to come back to, as the URL builder made it for a redirect
     *                       (plain, `&` not escaped)
     *
     * @return string a plain URL, for a redirect or - escaped by a template - for a link
     */
    public function loginUrl(string $return): string;

    /**
     * The sign-in page which leads back to a page of the application: the invitation of the
     * checkout, which the buyer follows and returns from to the page he left.
     *
     * @param string $page the internal address of the page (index.php?option=...&view=...). The
     *                     platform makes the way back: Joomla keeps the menu item the visitor is
     *                     on, so the page comes back with its place in the site
     *
     * @return string a plain URL, escaped by the template which prints it
     */
    public function signInUrl(string $page): string;

    /**
     * The page where a visitor registers, with the way back to a page of the application; ''
     * where the site takes no registrations - the invitation then has no such button.
     *
     * @param string $page the internal address of the page, as for signInUrl()
     *
     * @return string a plain URL, or ''
     */
    public function registrationUrl(string $page): string;

    /**
     * The page where a visitor signs out, which leads back to a page of the application: the
     * sign-out of the change page of the checkout. On Joomla the page of the sign-in, which offers
     * the sign-out to a visitor who is signed in and leads back after it (a *Logout Redirect* of
     * the login menu item wins over the way back).
     *
     * @param string $page the internal address of the page, as for signInUrl()
     *
     * @return string a plain URL, escaped by the template which prints it
     */
    public function logoutUrl(string $page): string;

    /**
     * The addresses of the shop admins: who gets the copy of a mail to a buyer and the mails
     * which are for the admins only (the report about an image). Empty when nobody wants them,
     * which is a decision of the site and no error.
     *
     * @return string[] plain mail addresses
     */
    public function mailAdmins(): array;
}
