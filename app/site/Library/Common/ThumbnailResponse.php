<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Common;

use Svenbluege\Component\Eventgallery\Site\Library\Container;

defined('ABSPATH') || exit;

/**
 * The answer to a request for a cached thumbnail - helpers/image.php for a thumbnail in the
 * cache and the resize controller for one it has just rendered: the file, as WebP when the
 * browser accepts it and the server can make it, with the headers a browser needs to keep the
 * file for a week and to ask cheaply whether it changed (ETag, Last-Modified), and
 * "304 Not Modified" without a body when it did not. Until 7.0.0 every request after one day
 * carried the whole file again, and every thumbnail was a JPEG. A shared cache keeps only the
 * thumbnails of public events ("public"); every other one is "private" (prepare()).
 *
 * WebP: a JPEG thumbnail without a colour profile is converted once to a sibling
 * <thumbnail>.webp next to it (from the thumbnail, so the work is small on any host) and
 * served from there as long as it is younger than the thumbnail; a thumbnail with an ICC
 * profile stays a JPEG, because GD's WebP has no profile and the colours of an AdobeRGB
 * image would shift. The answer varies by Accept.
 *
 * Every 200 carries the type of the image and "X-Content-Type-Options: nosniff". Until 7.0.0
 * helpers/image.php left the type out for the request parameter debug=1, so the browser showed the
 * bytes as a page; an error of the rendering is in the logs now (architecture/component.md).
 *
 * The answer holds the image and nothing else: what the request printed before - a notice or
 * a deprecation of PHP, where a site shows them - is dropped before the headers go out
 * (send()). In front of the bytes it made an answer no browser can show, with the address,
 * the ETag and the week in a cache of the good one.
 *
 * The class names no platform and calls nothing the scanner of the WordPress plugin directory
 * refuses: the bytes of the file go out through the request of the platform
 * (Port\ApplicationInterface::sendFile()), and the WebP sibling is moved into place and a
 * failed one deleted by its disk (Port\DiskInterface). On Joomla both call the functions of PHP
 * this class called itself until then - fopen(); rename(); unlink().
 */
final class ThumbnailResponse
{
    /** how long a browser keeps a thumbnail without asking: a week; the address changes with the size, the file time with an edit */
    const MAX_AGE = 604800;

    /** @var int 200 or 304 */
    public $status = 200;

    /** @var array<string, string> header => value */
    public $headers = [];

    /** @var string the file to send, the thumbnail or its WebP sibling */
    public $path;

    private function __construct(string $path)
    {
        $this->path = $path;
    }

    /**
     * @param string $path the thumbnail in the cache
     * @param array $server the request: HTTP_ACCEPT, HTTP_IF_NONE_MATCH, HTTP_IF_MODIFIED_SINCE
     * @param int|null $webpQuality the quality of a WebP sibling, null for no WebP
     * @param bool $public whether a shared cache - a proxy, a CDN - may keep the thumbnail for every
     *                     visitor (ImageAccess::isPublicThumbnail()): "public", else "private", which
     *                     only the browser of the visitor keeps. Private unless the caller says so.
     * @return self|null null when the file cannot be read
     */
    public static function prepare(string $path, array $server, ?int $webpQuality = null, bool $public = false): ?self
    {
        $info = @getimagesize($path);
        if ($info === false || !isset($info['mime']) || !is_readable($path)) {
            return null;
        }
        $mime = $info['mime'];
        $response = new self($path);

        if (self::canMakeWebp($webpQuality)) {
            $response->headers['Vary'] = 'Accept';
            if ($mime === 'image/jpeg' && str_contains((string) ($server['HTTP_ACCEPT'] ?? ''), 'image/webp')) {
                $webp = self::webpSiblingForTheRequest($path, (int) $webpQuality);
                if ($webp !== null) {
                    $response->path = $webp;
                    $mime = 'image/webp';
                }
            }
        }

        $size = filesize($response->path);
        $modified = filemtime($response->path);
        $etag = '"' . $size . '-' . $modified . '"';

        $response->headers['ETag'] = $etag;
        $response->headers['Last-Modified'] = gmdate('D, d M Y H:i:s', $modified) . ' GMT';
        $response->headers['Cache-Control'] = ($public ? 'public' : 'private') . ', max-age=' . self::MAX_AGE . ', stale-while-revalidate=86400';

        if (self::isUnchanged($server, $etag, $modified)) {
            $response->status = 304;

            return $response;
        }

        // always the type of the image, and the browser takes the file as that type alone
        $response->headers['Content-Type'] = $mime;
        $response->headers['X-Content-Type-Options'] = 'nosniff';
        $response->headers['Content-Length'] = (string) $size;

        return $response;
    }

    /**
     * Sends the status, the headers and, for a 200, the file - and nothing which was printed
     * before (Port\ApplicationInterface::dropOutput()). Content-Length is the size of the file; with a message of
     * PHP in front of it the answer was longer than it said, and the type said it was an image.
     */
    public function send(): void
    {
        Container::application()->dropOutput();

        if ($this->status === 304) {
            header('HTTP/1.1 304 Not Modified');
        }
        foreach ($this->headers as $name => $value) {
            header($name . ': ' . $value);
        }
        if ($this->status === 200) {
            Container::application()->sendFile($this->path);
        }
    }

    /**
     * @return bool whether the browser holds the file already: its ETag matches, or - without
     *              an ETag - its copy is not older than the file
     */
    private static function isUnchanged(array $server, string $etag, int $modified): bool
    {
        $ifNoneMatch = trim((string) ($server['HTTP_IF_NONE_MATCH'] ?? ''));
        if ($ifNoneMatch !== '') {
            foreach (explode(',', $ifNoneMatch) as $candidate) {
                $candidate = trim($candidate);
                if ($candidate === '*' || $candidate === $etag || $candidate === 'W/' . $etag) {
                    return true;
                }
            }

            return false;
        }

        $ifModifiedSince = trim((string) ($server['HTTP_IF_MODIFIED_SINCE'] ?? ''));
        if ($ifModifiedSince !== '') {
            $since = strtotime($ifModifiedSince);

            return $since !== false && $since >= $modified;
        }

        return false;
    }

    /**
     * @return bool whether this server can write WebP files
     */
    public static function canMakeWebp(?int $webpQuality): bool
    {
        if ($webpQuality === null || !function_exists('imagewebp') || !function_exists('gd_info')) {
            return false;
        }
        $gd = gd_info();

        return !empty($gd['WebP Support']);
    }

    /**
     * The WebP sibling of a JPEG thumbnail, made when it is missing, empty or older than the
     * thumbnail; null when the thumbnail carries a colour profile or the sibling cannot be
     * written.
     *
     * The sibling is encoded under a name of its own in the same folder and moved into place in
     * one step (the disk of the platform, Port\DiskInterface::move() - rename() on Joomla), so a
     * request which asks meanwhile finds the old sibling or none, never an empty one. Encoded in
     * place, the file existed with 0 bytes during the encoding, and a second request sent those
     * 0 bytes with a week of cache. A sibling another request put there meanwhile is kept.
     */
    private static function webpSiblingForTheRequest(string $path, int $quality): ?string
    {
        $webp = self::siblingOf($path);
        if (self::isCurrent($webp, $path)) {
            return $webp;
        }
        // one rendering at a time per site: a request which finds another one rendering sends
        // the JPEG, which the browser shows as well (RenderGate)
        $gate = RenderGate::enter(0, \dirname(\dirname($path)));
        if ($gate === null) {
            return null;
        }
        try {
            return self::makeWebpSibling($path, $quality);
        } finally {
            $gate->leave();
        }
    }

    /**
     * Makes the WebP sibling of a JPEG thumbnail when it is missing, empty or older than the
     * thumbnail, and names it; null when the thumbnail carries a colour profile or the sibling
     * cannot be written. The thumbnail run makes every sibling here, so no request has to.
     */
    public static function makeWebpSibling(string $path, int $quality): ?string
    {
        $webp = self::siblingOf($path);
        if (self::isCurrent($webp, $path)) {
            return $webp;
        }
        if (self::hasColourProfile($path)) {
            return null;
        }

        $image = @imagecreatefromjpeg($path);
        if (!$image) {
            return null;
        }
        $temporary = $webp . '.' . bin2hex(random_bytes(4)) . '.tmp';
        $written = @imagewebp($image, $temporary, max(1, min(100, $quality)));

        // Another request made the sibling while this one encoded - two browsers asked for the
        // thumbnail at the same moment. Its file is as good as this one and may be on its way
        // to a browser: it stays, and this one goes. Replaced, the sibling would be gone for an
        // instant on a disk which cannot replace a file in one step (WordPress), and the request
        // which was sending it would send nothing.
        clearstatcache(true, $webp);
        if (self::isCurrent($webp, $path)) {
            if (is_file($temporary)) {
                @Container::disk()->delete($temporary);
            }

            return $webp;
        }
        if (!$written || !is_file($temporary) || filesize($temporary) === 0 || !@Container::disk()->move($temporary, $webp)) {
            // the disk deletes a file which is there; nothing was written where the encoding failed
            if (is_file($temporary)) {
                @Container::disk()->delete($temporary);
            }

            return null;
        }

        return $webp;
    }

    /**
     * @return bool whether the sibling is there, holds something and is not older than its thumbnail.
     *              A thumbnail may carry a file time in the future - the file time of its image, which
     *              a camera date or a clock which went back put there (the WordPress plugin gives it
     *              that time) - and a sibling made today would never reach it. The time the thumbnail
     *              was written (filectime()) is the other limit: a sibling made after that is current.
     */
    private static function isCurrent(string $webp, string $path): bool
    {
        if (!is_file($webp) || filesize($webp) === 0) {
            return false;
        }
        $thumbnail = filemtime($path);
        $written = @filectime($path);

        return filemtime($webp) >= ($written === false ? $thumbnail : min($thumbnail, $written));
    }

    /**
     * @return bool whether the JPEG carries an ICC profile (an APP2 segment "ICC_PROFILE")
     */
    private static function hasColourProfile(string $path): bool
    {
        $head = @file_get_contents($path, false, null, 0, 262144);

        return $head !== false && str_contains($head, 'ICC_PROFILE');
    }

    /**
     * The WebP sibling a thumbnail may have: the name ThumbnailName::webpSibling() gives it,
     * which the code which deletes thumbnails asks directly.
     */
    public static function siblingOf(string $path): string
    {
        return ThumbnailName::webpSibling($path);
    }
}
