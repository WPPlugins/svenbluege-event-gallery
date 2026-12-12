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
 * What the platform hands the state of a visitor (Common\CookieVisitorState): the cookie the
 * request brought and the way to send it, a secret of the site, the address of the request and
 * how long a value counts which nobody uses. Everything else of the state - the value, its
 * signature, when it is sent, the key of an address - is the same on both platforms
 * (decisions/visitor-state.md).
 */
interface VisitorCookieInterface
{
    /**
     * @return string the name of the cookie of this site
     */
    public function name(): string;

    /**
     * @return string the value the request brought under the name; '' for none. Not checked:
     *                the state reads nothing it did not sign
     */
    public function value(): string;

    /**
     * Sends the cookie with the answer: no expiry - it ends with the browser session -,
     * HttpOnly, SameSite=Lax, Secure over HTTPS, the path and the domain of the site. An empty
     * value removes the cookie: the same name and attributes with an expiry in the past.
     *
     * @return bool false when it could not be sent, because the answer had begun
     */
    public function send(string $value): bool;

    /**
     * @return string a secret of this site which nobody outside of it knows, mixed with a
     *                label of its own: new keys of the site end every value
     */
    public function secret(): string;

    /**
     * @return string the IP address of the request as the platform names it; '' when it does
     *                not know it
     */
    public function address(): string;

    /**
     * @return int how long a value counts which nobody used, in seconds; 0 for no bound
     */
    public function maxIdle(): int;
}
