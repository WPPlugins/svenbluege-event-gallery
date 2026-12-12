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
 * What the application needs to know about the request it runs in, and what it tells the
 * answer of that request.
 *
 * Whether the request belongs to the backend; what the visitor asked for (a text, a number,
 * the method of the request, the article it shows, the user agent and whether it is a robot); and
 * four orders about the answer: it is for this visitor alone, it has this status, it is a
 * redirect, its body is this file. What the answer says in its head - title,
 * description, Open Graph tags, breadcrumbs - is the document port (DocumentInterface). The
 * messages for the visitor join this port when their step is built
 * (decisions/wordpress-edition.md, slice 3). On Joomla it is the application of the
 * request (Platform\Joomla\JoomlaApplication).
 */
interface ApplicationInterface
{
    /**
     * Whether this is a request of the backend - the administrator of Joomla, the dashboard
     * of WordPress - and not one of the site. false where there is no request at all: a
     * command of the command line.
     */
    public function isBackend(): bool;

    /**
     * A text the request carries under a name - `folder`, `file`, `password`, `layout` -, in
     * its address or in its body, wherever the platform puts it: a part of a pretty address
     * counts like a parameter. Cleaned as a line of plain text: no markup.
     *
     * @param string $name    the name the application has always used for it
     * @param string $default the answer when the request does not carry it
     */
    public function inputString(string $name, string $default = ''): string;

    /**
     * A whole number the request carries under a name - `catid`, `limitstart`, `limit`.
     *
     * @param string   $name    the name the application has always used for it
     * @param int|null $default the answer when the request does not carry it; null to tell
     *                          "not asked" from 0
     */
    public function inputInt(string $name, ?int $default = null): ?int;

    /**
     * The page size of a list of images the visitor asks for: the size of the request
     * (`limit`, 0 for all), else the size the platform kept from an earlier request of this
     * visitor, else the default. Joomla keeps the size of the request in its user state, so
     * the next page and a later visit keep it - and a page whose size comes from there looks
     * different for the next visitor: it stays out of the page cache (doNotCache()).
     * WordPress keeps nothing.
     *
     * @param int $default the page size of the options, "Max images per page"
     */
    public function pageSize(int $default): int;

    /**
     * The method of the request in capitals: GET, POST. GET where there is no request.
     */
    public function method(): string;

    /**
     * The article of the request: the path and the query of its address when the request
     * shows an article of the site - a text of the site in which a tag shows a gallery -,
     * null for every other request. What a share button of such a page hands to the share
     * dialog with the option "Share article links", so that the shared link leads back to the
     * article (snippets/event/inc/icon_socialsharing). On Joomla a page of com_content. A
     * platform which shares no articles answers null.
     */
    public function articlePath(): ?string;

    /**
     * The answer of this request shows what only this visitor may see - the event he
     * unlocked, his cart, his order: no cache may keep it and hand it to the next visitor,
     * neither a page cache of the platform nor a browser or a proxy on the way. Whoever reads
     * the state of the visitor for a page says so here, as often as it likes; where there is
     * no answer which could be kept (the command line) nothing happens. It cannot be taken
     * back within a request.
     */
    public function doNotCache(): void;

    /**
     * The status of the answer when it is not 200: 403 for the page of a visitor who may not
     * see an event, 404 for a page which does not exist. The page is still rendered - the
     * status says what it is. Has to be said before the page is printed.
     */
    public function status(int $code): void;

    /**
     * The answer is a redirect: the browser is sent to another address (303, "see other").
     * A request of a browser ends here - the platform sends the answer and stops. The caller
     * returns right after it all the same and renders nothing: under a test the method comes
     * back, and the test reads where the visitor was sent.
     *
     * @param string $url a URL as the URL builder made it for a redirect (plain, `&` not escaped)
     */
    public function redirect(string $url): void;

    /**
     * Throws away what the request printed so far, in front of an answer which is a file and
     * nothing else (Common\ThumbnailResponse::send()): a message of PHP in front of the bytes of
     * an image is an answer no browser can show. No header is sent yet when it is called.
     *
     * A port, because the output buffers belong to the platform: Joomla renders a component
     * into a buffer and takes it back, so its buffers are emptied and stay; WordPress ends the
     * request after the answer, so its buffers are closed.
     */
    public function dropOutput(): void;

    /**
     * The body of the answer is this file, or a range of it: its bytes go out as they are,
     * behind whatever the answer holds so far - the caller has emptied that, and has said the
     * headers itself (Common\ThumbnailResponse::send(), Download\FileResponse). Nothing else:
     * no header, no status, no end of the request. A file which cannot be read sends nothing.
     *
     * The bytes go out in pieces, each pushed to the visitor, so a file of gigabytes - a video,
     * the ZIP of an order - never sits in the memory of the process, and sending stops when
     * the visitor leaves. The request may take as long as the sending takes, where the
     * platform can allow it.
     *
     * A port, because the way the bytes of a file reach the answer is the platform's: the
     * scanner of the WordPress plugin directory refuses the functions of PHP which stream a
     * file (fopen(), fread(), readfile()) and the one which lifts the time limit
     * (set_time_limit()) in the code of a plugin, and Joomla streams with them.
     *
     * @param string   $path   the full path of a file of the server
     * @param int      $start  the first byte
     * @param int|null $length the number of bytes; null for the rest of the file
     * @return bool whether every byte asked for went out: false for a file which cannot be read
     *              and for a visitor who left before the end, a download the log does not count
     */
    public function sendFile(string $path, int $start = 0, ?int $length = null): bool;

    /**
     * The next step of a long piece of work in one request - a file of the ZIP of an order -
     * gets the time limit of the site anew, where the platform can give it; a site without a
     * limit keeps none. A port for the same reason as sendFile(): the scanner of the WordPress
     * plugin directory refuses set_time_limit() in the code of a plugin, so a request there
     * works within the limit of the host.
     */
    public function renewTimeLimit(): void;

    /**
     * Gives a request which has no memory limit this one, where the platform lets a plugin set
     * it, so that one request cannot take the memory of the whole host (Helper\ImageMemory).
     * Joomla does; the plugin directory of WordPress refuses ini_set('memory_limit') in the code
     * of a plugin, so a site there keeps the limit of its host and the system check warns about
     * none.
     *
     * @return bool whether the limit was set
     */
    public function limitMemory(int $bytes): bool;

    /**
     * The user agent the browser of the request named, as it sent it; '' without one and
     * without a request. What the download log keeps of who downloaded (Common\Downloadlog).
     */
    public function userAgent(): string;

    /**
     * Whether the request comes from a robot - a crawler, a script -, by its user agent: one
     * rule on every platform, the one of Joomla's web client (the user agent names http, bot,
     * robot, spider, crawler or curl; no user agent is no robot), so that the download log of
     * both platforms reads the same.
     */
    public function isBot(): bool;
}
