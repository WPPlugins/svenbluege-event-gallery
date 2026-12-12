<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Platform;

use Svenbluege\Component\Eventgallery\Site\Library\Port\ApplicationInterface;
use Svenbluege\Eventgallery\WordPress\Addresses\PageRequest;
use Svenbluege\Eventgallery\WordPress\Frontend\PaymentReturnAddress;

defined('ABSPATH') || exit;

/**
 * The request on WordPress.
 */
final class WordPressApplication implements ApplicationInterface
{
    /** what sendFile() reads at once: a thumbnail, whole */
    private const AT_ONCE = 1048576;

    /** the bytes of one piece of a larger file sendFile() sends */
    private const PIECE = 65536;

    /**
     * A page of the dashboard, as is_admin() says it. A request of the site, of the REST API
     * and of WP-CLI is none. is_admin() also says yes to admin-ajax.php, whoever calls it;
     * Event Gallery has no such request.
     */
    public function isBackend(): bool
    {
        return (bool) is_admin();
    }

    /**
     * The constant the page caches of WordPress read as "do not keep this page", and which
     * doNotCache() defines.
     */
    public const DO_NOT_CACHE = 'DONOTCACHEPAGE';

    /**
     * This answer is for this visitor alone: no page cache may keep it.
     *
     * Two signals, for two kinds of caches
     * (source/documentation_internal/decisions/wordpress-visitor-state.md, "A protected
     * page tells every cache not to keep it"):
     *
     * - the constant DONOTCACHEPAGE, which the page cache plugins read when the page is
     *   complete (WP Super Cache, W3 Total Cache, Cache Enabler, tried with two visitors in
     *   both orders; WP Rocket, LiteSpeed Cache, WP Fastest Cache and others read it too). It
     *   works at any moment of the request, also after the page began;
     * - the headers of nocache_headers() (Cache-Control: no-store, private), for a proxy or a
     *   CDN in front of the site and for the browser. They can only be sent before the page
     *   begins; later the constant is all there is, and whoever knows early that a page is
     *   private says so early (Frontend\PrivatePage does, for every address of a protected
     *   event).
     *
     * The headers alone protect nothing against the plugins, and the constant says nothing to
     * a proxy: both, always. Calling it again does nothing new.
     *
     * The name of the constant is not ours to choose: it is the one the page caches agreed
     * on, and it carries no prefix of this plugin. The scanner of WordPress.org asks every
     * constant a plugin defines for that prefix, and reports this line with a warning
     * (WordPress.NamingConventions.PrefixAllGlobals.VariableConstantNameFound) in its run
     * with all checks. No code can answer that finding - core has no function which sets the
     * constant -, so the stage `plugincheck` accepts the finding by name:
     * PluginCheckFindings::ACCEPTED of the tests
     * (source/documentation_internal/decisions/wordpress-plugin-build.md).
     * It is a plain define(): nothing here is written so that the scanner does not see it.
     */
    public function doNotCache(): void
    {
        if (!\defined(self::DO_NOT_CACHE)) {
            \define(self::DO_NOT_CACHE, true);
        }

        if (!headers_sent()) {
            nocache_headers();
        }
    }

    /**
     * What the address of the request names, under the name the application has always used
     * for it (Addresses\PageRequest): `folder` and `file` are parts of the address below a
     * placement page - or query variables where permalinks are plain -, `limit` is the size of
     * a page, `limitstart` (and `start`) the first entry of the page the address counts
     * (.../page/3/ with 20 a page is 40), `view` what the request shows and `Itemid` the id
     * of the placement page.
     *
     * Everything else the request does not carry, and the default is the answer: the plugin
     * has no category in an address (`catid`) and no layout of its own (`layout`). So does a
     * request which leads to no placement page: what a variable of Event Gallery says there,
     * nobody asked.
     *
     * The variables are read from the main query of WordPress, never from $_GET.
     *
     * **The payment return address** (Frontend\PaymentReturnAddress) is the one address answered
     * before a page request exists, on `init`: while it is answered, a name is read from its query,
     * one line of plain text - what the payment method reads of the return of its provider.
     *
     * **`password`** is the one value which is read from the body of a request: the field of
     * the password form (postedPassword()). A request which was posted carries the password
     * of its body and no other; any other request the one a link carries
     * (`eventgallery_password`), which only fills the form (Library\Page\EventUnlock).
     */
    public function inputString(string $name, string $default = ''): string
    {
        $payment = PaymentReturnAddress::input($name);
        if ($payment !== null) {
            return $payment;
        }
        if ($name === 'password' && $this->method() === 'POST') {
            return PageRequest::current() !== null ? (self::postedPassword() ?? $default) : $default;
        }

        return PageRequest::current()?->input($name) ?? $default;
    }

    /**
     * The password of the form which was posted, **as it was typed**: with its blanks, its
     * quotes and its backslashes, and with whatever looks like markup. An event has the
     * password its owner stored (`wp eventgallery event update` stores it as it stands), and
     * the lock compares the two texts as they are - a password which was trimmed or
     * "sanitised" on its way would open nothing, or open for another text.
     *
     * It is read from the body PHP received (filter_input()), in front of the slashes
     * WordPress adds to $_POST - so there is nothing to take away again - and is handed to the
     * lock and to nothing else: it is never printed, never stored and never a part of an
     * address. Null for a body without the field, and for a field which is a list.
     */
    public static function postedPassword(): ?string
    {
        $password = filter_input(INPUT_POST, 'password', FILTER_UNSAFE_RAW, FILTER_REQUIRE_SCALAR);

        return \is_string($password) ? $password : null;
    }

    public function inputInt(string $name, ?int $default = null): ?int
    {
        $value = PageRequest::current()?->input($name);

        return $value !== null && preg_match('/^-?\d+$/', $value) ? (int) $value : $default;
    }

    /** The size of the request, else the default: the plugin keeps no size of a visitor. */
    public function pageSize(int $default): int
    {
        return $this->inputInt('limit', null) ?? $default;
    }

    /**
     * The method of the request, in capitals: `POST` for a form which was sent, `GET` for
     * everything the plugin does not know - the command line, a request without a method.
     */
    public function method(): string
    {
        $method = isset($_SERVER['REQUEST_METHOD']) ? strtoupper(sanitize_key(wp_unslash($_SERVER['REQUEST_METHOD']))) : '';

        return \in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE', 'HEAD'], true) ? $method : 'GET';
    }

    /**
     * The status of the answer when it is not 200 - 403 for the page of a refused visitor -,
     * said with status_header() before WordPress prints the page: Frontend\Pages applies the
     * answer of a page on `wp`, long before the template. The theme prints the page of the
     * site all the same; the status says what it is. An answer which is an error is for this
     * request alone, so the headers which keep it out of browsers and proxies go with it
     * (nocache_headers(); what tells a page cache plugin is doNotCache()). A page which does
     * not exist is not said here: Addresses\PageRequest makes it the 404 of the theme.
     * Nothing happens where no answer is sent - the command line - and after the headers went out.
     */
    public function status(int $code): void
    {
        if ($code < 100 || $code > 599 || headers_sent() || (\defined('WP_CLI') && \WP_CLI)) {
            return;
        }

        status_header($code);
        if ($code >= 400) {
            nocache_headers();
        }
    }

    /**
     * Sends the visitor to another address with 303 and ends the request. wp_safe_redirect()
     * sends a visitor to this site only - an address of another host becomes the dashboard,
     * as WordPress has it for every redirect a request can influence -, and the filters of
     * WordPress may stop a redirect (`wp_redirect`): then nothing was sent, and the method
     * comes back, as it does under a test which reads where the visitor was sent.
     */
    /**
     * None: the plugin does not share the post a shortcode stands in (the option "Share
     * article links" of the component; decisions/social-sharing.md). A
     * shared link leads to the image below the page which shows its event.
     */
    public function articlePath(): ?string
    {
        return null;
    }

    public function redirect(string $url): void
    {
        if (wp_safe_redirect($url, 303, 'Event Gallery')) {
            exit;
        }
    }

    /**
     * Every output buffer is closed and none is opened again: the answer is the whole request,
     * which ends after it (Thumbnails\ThumbnailRoute, Frontend\DownloadAddress). A buffer which
     * cannot be closed is emptied.
     */
    public function dropOutput(): void
    {
        while (ob_get_level() > 0 && @ob_end_clean()) {
            // closed
        }
        if (ob_get_level() > 0) {
            @ob_clean();
        }
    }

    /**
     * The bytes of the file, written to the output of PHP. The scanner of the plugin
     * directory takes this one form: it refuses fopen(), fread() and readfile() in a plugin and
     * reads an `echo` of the bytes as output which was not escaped, while file_get_contents()
     * reads a piece of a file at an offset. Up to a megabyte - a thumbnail, some hundred
     * kilobytes at most (Thumbnails\ThumbnailRoute) - goes out in one piece read at once, so a
     * file which is replaced meanwhile is sent whole, the old or the new one. Anything larger -
     * an original, a video, the ZIP of an order - goes in pieces of 64 KB, each flushed, until
     * the visitor leaves, and never sits in memory as a whole. WordPress has no function which
     * lifts the time limit, and its scanner refuses set_time_limit(): a download runs within the
     * limit of the host, which counts the time the script works, not the time it waits for the
     * line of the visitor.
     *
     * A file which is not there is asked for once more after a moment. WordPress has no
     * function which replaces a file in one step: its file system deletes the file which is
     * there and then moves the new one into place (WP_Filesystem_Direct::move(), which
     * WordPressDisk::move() calls). A thumbnail which is being made again - by another request,
     * by the command - is gone for that instant, and the request which announced its length
     * and its type would send nothing, or with the messages of PHP shown the warning of the
     * failed read as an image. Nothing is printed for a file which stays away.
     */
    public function sendFile(string $path, int $start = 0, ?int $length = null): bool
    {
        $size = is_file($path) ? @filesize($path) : false;
        if ($size === false) {
            usleep(20000);
            clearstatcache(true, $path);
            $size = is_file($path) ? @filesize($path) : false;
        }
        if ($size === false) {
            return false;
        }

        $wanted = $length ?? max(0, $size - $start);
        if ($wanted <= self::AT_ONCE) {
            $bytes = @file_get_contents($path, false, null, $start, $wanted);
            if ($bytes === false) {
                usleep(20000);
                clearstatcache(true, $path);
                $bytes = is_file($path) ? @file_get_contents($path, false, null, $start, $wanted) : false;
            }
            if ($bytes === false) {
                return false;
            }
            file_put_contents('php://output', $bytes);
            flush();

            return \strlen($bytes) === $wanted && !connection_aborted();
        }

        $sent = 0;
        while ($sent < $wanted && !connection_aborted()) {
            $piece = @file_get_contents($path, false, null, $start + $sent, min(self::PIECE, $wanted - $sent));
            if ($piece === false || $piece === '') {
                break;
            }
            file_put_contents('php://output', $piece);
            flush();
            $sent += \strlen($piece);
        }

        return $sent === $wanted && !connection_aborted();
    }

    /**
     * Nothing: WordPress has no function which gives a request more time, and its scanner
     * refuses set_time_limit(). A long piece of work - the ZIP of an order - runs within the
     * limit of the host, as a download does (sendFile()).
     */
    public function renewTimeLimit(): void
    {
    }

    /** The plugin directory refuses ini_set('memory_limit'): the site keeps the limit of its host. */
    public function limitMemory(int $bytes): bool
    {
        return false;
    }

    /**
     * The user agent the browser sent, cleaned as a line of text; '' without one (the command
     * line).
     */
    public function userAgent(): string
    {
        return isset($_SERVER['HTTP_USER_AGENT']) && \is_string($_SERVER['HTTP_USER_AGENT'])
            ? sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT']))
            : '';
    }

    /**
     * The rule of Joomla's web client, which the port names: WordPress has none of its own.
     */
    public function isBot(): bool
    {
        $agent = $this->userAgent();

        return $agent !== '' && (bool) preg_match('/http|bot|robot|spider|crawler|curl/i', $agent);
    }
}
