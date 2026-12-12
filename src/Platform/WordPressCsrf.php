<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Platform;

use Svenbluege\Component\Eventgallery\Site\Library\Common\RequestOrigin;
use Svenbluege\Component\Eventgallery\Site\Library\Port\CsrfInterface;
use Svenbluege\Eventgallery\WordPress\Admin\AdminRequest;
use Svenbluege\Eventgallery\WordPress\Admin\Screens;

defined('ABSPATH') || exit;

/**
 * The protection of a form against a request which another site forged, on WordPress: what
 * the browser says about where the request comes from - and no token
 * (source/documentation_internal/decisions/wordpress-pages-and-addresses.md).
 *
 * **Why no token.** On Joomla the token is a value of the session of a visitor. WordPress has
 * no session for a visitor who is not signed in, and its nonce for such a visitor is the same
 * for every one of them: whoever wants to forge a form fetches the page and reads it. It also
 * ends after twelve to twenty-four hours, while a page cache keeps the page which carries it
 * for as long as its owner said - the form of a stored page would refuse every visitor. A
 * token which is bound to the visitor needs a cookie for everybody who looks at a form, and
 * takes the page out of every page cache. So the form carries no hidden field (hiddenField()
 * is empty, and the view contexts of the plugin do not offer the control `formtoken`), and a
 * page with a form is the same for every visitor.
 *
 * **The scripts of the cart** ask the token address for token() after the page was loaded
 * (Frontend\TokenAddress): nothing for a guest, and for a visitor who is signed in the nonce
 * of the REST API, which they send in header() - without it, the REST API takes him for a
 * guest (Rest\CartRoute).
 *
 * **What is checked instead** (check(), fromThisSite(); the table is the one of shared code,
 * Common\RequestOrigin, which the counter of the views of an image asks on both platforms):
 * every browser says with a request which changes
 * something where the request was made.
 *
 * | The request says                                 | Answer                                |
 * |--------------------------------------------------|---------------------------------------|
 * | `Sec-Fetch-Site: same-origin`, or `none`         | taken - whatever `Origin` says        |
 * | `Sec-Fetch-Site: cross-site`, or `same-site`     | refused                               |
 * | no `Sec-Fetch-Site`; `Origin` names this host    | taken                                 |
 * | no `Sec-Fetch-Site`; `Origin` names another host | refused                               |
 * | no `Sec-Fetch-Site`; `Origin: null`, or none     | taken                                 |
 *
 * `Sec-Fetch-Site` is set by the browser alone - no page and no script can write it -, on
 * every request to an address over HTTPS (Chrome and Edge since 2019, Firefox since 2021,
 * Safari since 2023). `Origin` is sent with every form which is posted to another site by
 * every browser in use. A request which says neither comes from no browser of today: a
 * program, which is nobody's browser and carries nobody's cookies. `Origin: null` is what a
 * browser sends for a page which forbids its referrer (`Referrer-Policy: no-referrer`, which
 * plugins for security set for a whole site) - on its own forms too; where it could be a
 * forged form (a frame without an origin), a browser which sends `Sec-Fetch-Site` has said
 * `cross-site` already. Taken, so that no site is locked out of its own form: the one case
 * left open is a forged form against a browser without `Sec-Fetch-Site`, or a site without
 * HTTPS.
 *
 * "This host" is the host the request was sent to, or the host of the home address of the
 * site - never something the request says about itself beside that (`X-Forwarded-Host`).
 *
 * A refusal is no error page: the caller sends the visitor back to the form, which says so,
 * and the next try from the form itself is taken. Nothing can go stale.
 *
 * **The admin page of Event Gallery** (`admin.php?page=eventgallery`,
 * Admin\AdminRequest::onTheAdminPage()) is no page of a visitor: it is never cached and only a
 * user with the capability of the screen sees it. There the token is the nonce of WordPress for
 * the screen of the request (`eventgallery-<screen>`, Admin\AdminRequest::screen()):
 * hiddenField() is its field (`_wpnonce`, with the referrer WordPress writes beside it), and
 * check() verifies the nonce the request posted - a task is never taken from a GET
 * (architecture/wordpress-backend.md, "The nonce"). The nonce of one screen opens no task of
 * another. A request of that page which names neither a view nor a task is the overview, the
 * page without a view (Admin\Screens::OVERVIEW): it prints and checks the nonce of the overview,
 * which its clean-up forms post. Every other request
 * of the dashboard - admin-ajax, a page builder which renders a form of the site on its own page -
 * follows the rule of the site above, as the URL builder and the translator do.
 */
final class WordPressCsrf implements CsrfInterface
{
    /**
     * What the scripts of the cart send in header(): for a visitor who is signed in the nonce
     * of the REST API, by which it knows him; for a guest nothing - his nonce would be the one
     * of every guest of the site, and his requests are taken by where they were made.
     */
    public function token(): string
    {
        return is_user_logged_in() ? wp_create_nonce('wp_rest') : '';
    }

    /**
     * The header the REST API of WordPress reads its nonce from: what the scripts of the cart
     * send a token in.
     */
    public function header(): string
    {
        return 'X-WP-Nonce';
    }

    /** The field of the nonce on a page of the dashboard, as wp_nonce_field() names it. */
    public const NONCE_FIELD = '_wpnonce';

    /** The start of the action of the nonce of a screen of the dashboard: eventgallery-watermarks. */
    public const NONCE_ACTION = 'eventgallery-';

    /**
     * On the admin page of Event Gallery the field of the nonce of its screen; elsewhere none: the
     * form of a page is the same for everybody.
     */
    public function hiddenField(): string
    {
        $action = self::actionOfTheScreen();

        return $action === null ? '' : (string) wp_nonce_field($action, self::NONCE_FIELD, true, false);
    }

    /**
     * On the admin page of Event Gallery: whether the request posted the nonce of its screen.
     * Elsewhere, another page of the dashboard too: whether the request was made by a page of
     * this site - or by something which is no browser. It only answers; the caller answers a
     * refusal.
     *
     * @param string $method `post`: a nonce only in the body, as a form posts it; `get` takes the
     *                       one of the address (a link). Off the admin page not read: the answer
     *                       is about the request, not about a field of it
     */
    public function check(string $method = 'post'): bool
    {
        if (!AdminRequest::onTheAdminPage()) {
            return $this->fromThisSite();
        }
        // the admin page: the nonce of its screen
        $action = self::actionOfTheScreen();
        if ($action === null) {
            return false;
        }

        $nonce = Input::text(strtolower($method) === 'get' ? INPUT_GET : INPUT_POST, self::NONCE_FIELD);

        return \is_string($nonce) && $nonce !== '' && wp_verify_nonce($nonce, $action) !== false;
    }

    /**
     * The action of the nonce of the screen of the request on the admin page of Event Gallery: the
     * overview for a request which names no screen; null off that page.
     */
    public static function actionOfTheScreen(): ?string
    {
        if (!AdminRequest::onTheAdminPage()) {
            return null;
        }
        $screen = AdminRequest::current()->screen();

        return self::NONCE_ACTION . ($screen === '' ? Screens::OVERVIEW : $screen);
    }

    /**
     * The table above, which shared code holds for both platforms (Common\RequestOrigin):
     * the two headers of the request against the host the request was sent to and the home
     * address of the site.
     */
    public function fromThisSite(): bool
    {
        $asked = self::requestHeader('HTTP_HOST');

        return RequestOrigin::isThisSite(
            self::requestHeader('HTTP_SEC_FETCH_SITE'),
            self::requestHeader('HTTP_ORIGIN'),
            $asked === '' ? '' : 'http://' . $asked,
            (string) home_url('/')
        );
    }

    /** A header of the request as one line of plain text; '' for none. */
    private static function requestHeader(string $name): string
    {
        return isset($_SERVER[$name]) && \is_string($_SERVER[$name]) ? trim(sanitize_text_field(wp_unslash($_SERVER[$name]))) : '';
    }
}
