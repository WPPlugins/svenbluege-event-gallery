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
 * What the application needs from the platform to protect a form or a request
 * against cross site request forgery.
 *
 * On Joomla this is the form token of the session; see Platform\Joomla\JoomlaCsrf.
 */
interface CsrfInterface
{
    /**
     * @return string the token of the current visitor, the value the scripts send in the
     *                header of header(); '' when the request is protected without one
     */
    public function token(): string;

    /**
     * @return string the header the scripts send token() in: X-CSRF-Token on Joomla,
     *                X-WP-Nonce on WordPress (the cart configuration names it, tokenHeader)
     */
    public function header(): string;

    /**
     * @return string the hidden input a form carries so that the platform accepts
     *                the POST; the platform may renew it in cached markup
     */
    public function hiddenField(): string;

    /**
     * Checks the token of the current request: the header X-CSRF-Token or the
     * field of hiddenField(). It only answers; it never redirects or ends the
     * request, the caller answers a refusal.
     *
     * @param string $method where the field is looked for: post, get or request
     * @return bool
     */
    public function check(string $method = 'post'): bool;

    /**
     * Whether the browser says that the request was made by a page of this site - or the
     * request comes from no browser (Common\RequestOrigin holds the table). It needs nothing
     * a page would have to carry, so a request of a script is answered the same from a page
     * which came out of a cache: what the counter of the views of an image asks
     * (Common\ImageViews). It only answers; the caller answers a refusal.
     *
     * @return bool
     */
    public function fromThisSite(): bool;
}
