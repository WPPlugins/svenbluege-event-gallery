<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Thumbnails;

use Svenbluege\Component\Eventgallery\Site\Library\Access\ImageAccess;
use Svenbluege\Component\Eventgallery\Site\Library\Common\ImageProcessor;
use Svenbluege\Component\Eventgallery\Site\Library\Common\Security;
use Svenbluege\Component\Eventgallery\Site\Library\Common\ThumbnailName;
use Svenbluege\Component\Eventgallery\Site\Library\Common\ThumbnailResponse;
use Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Exception\NotEnoughMemoryException;
use Svenbluege\Component\Eventgallery\Site\Library\Exception\ThumbnailBusyException;
use Svenbluege\Component\Eventgallery\Site\Library\File\LocalFile;
use Svenbluege\Component\Eventgallery\Site\Library\Port\LoggerInterface;
use Svenbluege\Eventgallery\WordPress\Platform\Input;
use Svenbluege\Eventgallery\WordPress\Plugin;

defined('ABSPATH') || exit;

/**
 * The address which sends the thumbnail of a local image after asking who wants it - what
 * helpers/image.php and the thumbnail route are on Joomla, and the way a thumbnail takes on
 * WordPress unless the site asks for files (the option "Use precalculated thumbs for local
 * images"; decision D21 of the WordPress plan).
 *
 *   /?eventgallery_thumbnail=1&width=<n>&folder=<event>&file=<file>
 *
 * The variable `eventgallery_thumbnail` makes a request one of ours; `width`, `folder` and
 * `file` are the names the shared code writes behind the address of every platform
 * (File\LocalFile::createThumbnailUrl()). They are read in such a request only and are no
 * query variables of WordPress: the request is answered before WordPress reads its address.
 *
 * **When.** On `plugins_loaded` with priority 0, the first moment the visitor is known
 * (pluggable.php is loaded behind the plugins): nothing of the theme, no query, no `init` of
 * another plugin runs. The main file of the plugin starts the plugin that early for such a
 * request, and opens an output buffer while it is read - what a plugin loaded behind it
 * prints stays in the buffer, and the answer throws it away (ThumbnailResponse::send()).
 * Measured: 6 to 13 ms a thumbnail against 12 to 67 ms on `parse_request`, through the REST
 * API or admin-ajax.php, and against 0.3 ms for a file (spike K4). The REST API is no way: an
 * `<img>` sends no nonce, so a signed-in visitor is a guest there.
 *
 * **Who gets it.** Access\ImageAccess::canSeeThumbnail(), the policy of Joomla: a published
 * image of a published event the roles of the visitor may see, and which he unlocked if it
 * has a password; the main image of an event for everybody; everything for who manages Event
 * Gallery. What a visitor unlocked he carries in the signed cookie of the plugin
 * (Common\CookieVisitorState), which is read here as on a page: a cookie is a part of
 * the request, there from its first moment.
 *
 * **What it sends.**
 *
 * | The request                                                            | The answer |
 * |---|---|
 * | allowed, the browser has no copy                                       | 200, the image (WebP for a browser which accepts it), `Content-Type`, `Content-Length`, `ETag`, `Last-Modified`, `Cache-Control: public` or `private`, `max-age` a week, `X-Content-Type-Options: nosniff`, `Vary: Accept` |
 * | allowed, the copy of the browser is current (`If-None-Match`, `If-Modified-Since`) | 304 without a body |
 * | the visitor may not see the image (a password he did not enter, roles he is not in, an event or an image which is not published); the event has no image of that name; no event has that name; the request names none; a name which leads out of its folder; an event which is not local, a video, a file which is no image | 404 without a body, kept by no cache - one answer, header for header, so the address says nothing about which events exist and which names they have (ImageAccess::thumbnailNamed()). Until 7.0.0 Joomla sent a refused visitor to the picture of a lock, and so did this route while it was built |
 * | the image cannot be made: too large for the memory of the request, a disk which refuses | 500 without a body, kept by no cache; the reason is in the log of Event Gallery |
 *
 * A width is answered with the size of the size set which serves it (Helper\SizeSet), as on
 * Joomla: `width=1` is the smallest thumbnail, `width=99999` the large image. Nothing is
 * made in a size nobody chose.
 *
 * A thumbnail which is not in the folder of the thumbnails yet is made, kept and sent
 * (Common\ImageProcessor::renderThumbnail(), the thumbnail route of Joomla); the files
 * `wp eventgallery thumbnails` and the sync make are the cache of this address. The web
 * server is kept out of that folder while this address is the way (Common\Security).
 */
final class ThumbnailRoute
{
    /** The query variable which makes a request one for a thumbnail. Public: it stands in the address of every thumbnail. */
    public const VARIABLE = 'eventgallery_thumbnail';

    /**
     * Whether this request asks for a thumbnail. The main file of the plugin asks the same
     * with the same function before this class can be loaded.
     */
    public static function isAsked(): bool
    {
        return filter_has_var(INPUT_GET, self::VARIABLE);
    }

    /**
     * The address without the query of an image, which the shared code adds with `&`
     * (Port\PathsInterface::thumbnailRendererUrl()). The home of the site, so that the
     * request is one WordPress answers wherever its files lie.
     */
    public static function url(bool $pathOnly = false): string
    {
        $url = add_query_arg(self::VARIABLE, '1', home_url('/'));
        if (!$pathOnly) {
            return $url;
        }

        $path = (string) wp_parse_url($url, PHP_URL_PATH);
        $query = (string) wp_parse_url($url, PHP_URL_QUERY);

        return ($path === '' ? '/' : $path) . '?' . $query;
    }

    /**
     * Answers the request and ends it.
     */
    public static function answer(): void
    {
        $found = self::find(self::asked('folder'), self::asked('file'), (int) self::asked('width', '-1'));
        if ($found['status'] !== 200) {
            self::refuse($found['status']);
        }

        // The lock of an event says "no cache may keep this" when it finds the event unlocked
        // (Helper\FolderProtection, through the request port), which on WordPress also sends
        // the headers of a page nobody may keep. A thumbnail says how long it may be kept
        // itself - privately, for such an event -, so the date of the past goes.
        if (!headers_sent()) {
            header_remove('Expires');
        }

        try {
            if (!is_file($found['path'])) {
                self::keepFromBeingListed(\dirname($found['path']));
                // makes the thumbnail and sends it, as the thumbnail route of Joomla does
                ImageProcessor::renderThumbnail($found['folder'], $found['file'], $found['width'], true, true, true, null, true, $found['public'], self::headersOfTheRequest());
                exit;
            }

            $response = ThumbnailResponse::prepare(
                $found['path'],
                self::headersOfTheRequest(),
                Main::getInstance()->getImage()->getWebpQuality(),
                $found['public']
            );
        } catch (\Throwable $problem) {
            self::refuse(self::statusOf($problem, $found['folder'] . '/' . $found['file']));
        }

        if ($response === null) {
            // a file in the folder of the thumbnails which is no image
            self::refuse(404);
        }
        $response->send();
        exit;
    }

    /**
     * The empty page which keeps a web server from listing a folder, for the folder of the
     * thumbnails and the one of an event in it, where either has none: the first thumbnail of
     * an event may be made here and not by a run of the thumbnail maker, which leaves the
     * same page (ThumbnailGenerator). The disk makes a folder which is missing.
     */
    private static function keepFromBeingListed(string $folderOfTheEvent): void
    {
        foreach ([rtrim(Container::paths()->thumbnails(), '/\\'), $folderOfTheEvent] as $folder) {
            if (!is_file($folder . '/index.html')) {
                Security::writeIndexHtmlFile($folder);
            }
        }
    }

    /**
     * What a request for a thumbnail gets, before anything is made or sent: the status, and
     * for a 200 the file of the thumbnail - which may not exist yet - and whether a shared
     * cache may keep it. Every request which gets no image is 404: the policy does not say
     * why (ImageAccess::thumbnailNamed()).
     *
     * @param string $folder the folder name of the event, as the request names it
     * @param string $file   the name of the image, as the request names it
     * @param int    $width  the width asked for; any number
     *
     * @return array{status: int, folder: string, file: string, width: int, path: string, public: bool}
     */
    public static function find(string $folder, string $file, int $width): array
    {
        $found = ['status' => 404, 'folder' => $folder, 'file' => $file, 'width' => $width, 'path' => '', 'public' => false];

        // Who may have it is asked before what it is, and the policy answers with the image or
        // with nothing: an image the visitor may not see, a name the event does not have and
        // a name no event has are one answer (ImageAccess::thumbnailNamed()).
        try {
            $image = ImageAccess::getInstance()->thumbnailNamed($folder, $file);
        } catch (\Throwable $problem) {
            return ['status' => self::statusOf($problem, $folder . '/' . $file)] + $found;
        }
        if ($image === null) {
            return $found;
        }
        // an image of a local event: every other kind has its thumbnails elsewhere
        if (!$image instanceof LocalFile || Plugin::leavesOut($image)) {
            return $found;
        }

        return [
            'status' => 200,
            'path' => ThumbnailName::path($width, true, $file, $folder, $image->isMainImage()),
            'public' => ImageAccess::getInstance()->isPublicThumbnail($image),
        ] + $found;
    }

    /**
     * The status for something which went wrong while an image was looked up or made, with a
     * line in the log for what a site owner can do something about.
     */
    private static function statusOf(\Throwable $problem, string $image): int
    {
        // a kind of event or of file the plugin does not carry yet: nothing of this site
        if (Plugin::notInThePlugin($problem) !== null) {
            return 404;
        }
        // another request still renders this size after the wait: no second rendering (Common\RenderGate::forThumbnail())
        if ($problem instanceof ThumbnailBusyException) {
            return 503;
        }
        // the maker says "not found" for an original which is missing or is no image (ImageProcessor::loadImage())
        if (!$problem instanceof NotEnoughMemoryException && !$problem instanceof \Error && $problem->getCode() === 404) {
            return 404;
        }

        try {
            Container::logger()->log(LoggerInterface::GENERAL, LoggerInterface::ERROR, 'The thumbnail of ' . $image . ' could not be made: ' . $problem->getMessage());
        } catch (\Throwable $unwritten) {
            // the answer says it as well
        }

        return 500;
    }

    /**
     * The answer without the image, which no cache keeps - the same address is the image once
     * the visitor signed in, unlocked the event, or the event is published.
     *
     * A status and no body, for a visitor who may not see the image as for a name no event
     * has. A list of events does not rely on this address for an event the visitor is not
     * in: it prints the picture of the lock itself in place of a first image this route
     * would refuse (Helper\EventCover::isLocked()).
     *
     * "Do not cache" is said through the request port: the headers for a browser and a proxy,
     * and what the page caches of WordPress read (WordPressApplication::doNotCache()).
     */
    private static function refuse(int $status): never
    {
        while (ob_get_level() > 0 && @ob_end_clean()) {
            continue;
        }
        Container::application()->doNotCache();
        header('X-Content-Type-Options: nosniff');
        status_header($status);
        exit;
    }

    /**
     * A text of the address of the request. Read where PHP keeps what came in, not from the
     * variables WordPress prepares later: at this moment of the request WordPress has not
     * touched them yet, and its main query does not exist.
     */
    private static function asked(string $name, string $default = ''): string
    {
        $value = Input::typed(INPUT_GET, $name);

        // A name of a folder or a file is one line of text: a name with a control character is
        // none, and neither are bytes which are no UTF-8 (the pattern reads characters, and fails
        // for such bytes) - no row holds them, and the database refuses a statement which names
        // them, which was an error in the log for every such request.
        return \is_string($value) && preg_match('/^[^\x00-\x1f\x7f]*$/u', $value) === 1 ? $value : $default;
    }

    /**
     * What the browser says about the copy it holds and the kinds of image it takes: the
     * three headers the answer reads (ThumbnailResponse::prepare()).
     *
     * @return array<string, string>
     */
    private static function headersOfTheRequest(): array
    {
        $headers = [];
        foreach (['HTTP_ACCEPT', 'HTTP_IF_NONE_MATCH', 'HTTP_IF_MODIFIED_SINCE'] as $name) {
            if (isset($_SERVER[$name])) {
                $headers[$name] = sanitize_text_field(wp_unslash($_SERVER[$name]));
            }
        }

        return $headers;
    }
}
