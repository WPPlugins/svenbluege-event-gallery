<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Download;

use Svenbluege\Component\Eventgallery\Site\Library\Container;

defined('ABSPATH') || exit;

/**
 * Sends a file of the local disk as the answer of the request: the mime type, the length,
 * Content-Disposition: attachment with a name when the file is to be saved - without one the
 * browser shows it, which is what the sharing fetch of a crawler gets -, and the bytes in pieces
 * of 64 KB through the request of the platform (stream()), which the video route uses for its
 * ranges as well. One implementation for
 * the download route, the purchased files, the ZIP and the videos; until 7.0.0 the download
 * controller sent its headers in eight places. A service of the container, so that the tests
 * record what was sent.
 */
class FileResponse
{
    private const EXTENSIONS = [
        'image/jpeg' => '.jpg',
        'image/png' => '.png',
        'image/gif' => '.gif',
        'image/webp' => '.webp',
        'video/mp4' => '.mp4',
        'video/x-m4v' => '.mp4',
    ];

    public static function getInstance(): self
    {
        return Container::get(self::class);
    }

    /**
     * @param string $path the file
     * @param string|null $attachmentName the name of the download, null to show the file
     * @param string|null $mime the mime type, read from the file when left out
     * @return bool whether the visitor got every byte: false for a file which cannot be read and
     *              for a download the visitor broke off, which the download log does not count
     */
    public function send(string $path, ?string $attachmentName, ?string $mime = null): bool
    {
        if (!is_file($path)) {
            return false;
        }

        $mime = $mime ?? self::mimeOf($path);
        $size = filesize($path);

        if (!$mime || !$size) {
            return false;
        }

        $this->prepareForStreaming();
        $this->sendHeaders($mime, $size, $attachmentName);

        return $this->stream($path, 0, $size);
    }

    /**
     * Before the bytes of a file go out: every output buffer is closed - Joomla renders a
     * component into one (ComponentHelper::renderComponent()), which would hold the whole file in
     * memory until the end of the request -, and the script goes on when the visitor leaves, so
     * that stream() sees it and the caller removes its temporary files. That the script may take
     * as long as the download takes is the platform's to allow (stream()). The tests replace it,
     * as they read the output from a buffer.
     */
    public function prepareForStreaming(): void
    {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        // a host may switch it off (disable_functions), which makes a call an error since PHP 8
        if (function_exists('ignore_user_abort')) {
            ignore_user_abort(true);
        }
    }

    /**
     * Sends bytes of the file through the request of the platform
     * (Port\ApplicationInterface::sendFile()): in pieces of 64 KB, each flushed, until the visitor
     * leaves; nothing is read into memory as a whole. prepareForStreaming() comes first. The
     * platform streams, because the scanner of the WordPress plugin directory refuses fopen() and
     * set_time_limit() in a plugin.
     *
     * @param int $start the first byte
     * @param int $length the number of bytes
     * @return bool whether the visitor got every byte
     */
    public function stream(string $path, int $start, int $length): bool
    {
        return Container::application()->sendFile($path, $start, $length);
    }

    /**
     * The bytes one Range header asks of a file: bytes=start-end, bytes=start-, bytes=-suffix.
     *
     * @param string $range the header, '' for none
     * @return array{0: int, 1: int}|null the first and the last byte - the whole file without a
     *                                    header -, null for a range the file does not have (416)
     */
    public static function byteRange(int $size, string $range): ?array
    {
        $start = 0;
        $end = $size - 1;
        if ($range === '') {
            return [$start, $end];
        }
        if (!preg_match('/^bytes=(\d*)-(\d*)$/', trim($range), $match) || ($match[1] === '' && $match[2] === '')) {
            return null;
        }
        if ($match[1] === '') {
            $start = max(0, $size - (int) $match[2]);
        } else {
            $start = (int) $match[1];
            if ($match[2] !== '') {
                $end = min((int) $match[2], $size - 1);
            }
        }

        return $start > $end || $start >= $size ? null : [$start, $end];
    }

    /**
     * The headers of the file. No cache keeps the answer: the address of a download names the
     * file and nothing else, while what it hands out depends on the session - the image of an
     * event the visitor unlocked, the original for the user groups of "Use Original Files", a
     * purchased file, the ZIP of an order -, so a proxy or a CDN which kept it would hand it to
     * the next visitor (until the review of #1894 the answer said only "must-revalidate"). The
     * browser takes the file as the type it is sent with (nosniff).
     */
    protected function sendHeaders(string $mime, int $size, ?string $attachmentName): void
    {
        $this->header('Content-Type: ' . $mime);
        $this->header('Content-Length: ' . $size);
        if ($attachmentName !== null) {
            $this->header('Content-Disposition: attachment; filename=' . $attachmentName);
        }
        $this->header('Content-Transfer-Encoding: binary');
        $this->header('Cache-Control: private, no-store');
        $this->header('X-Content-Type-Options: nosniff');
    }

    /**
     * Sends one header line. The tests record it.
     */
    protected function header(string $line): void
    {
        header($line);
    }

    /**
     * The mime type of a file: an image by its header, anything else by its bytes.
     */
    public static function mimeOf(string $path): string
    {
        $image = @getimagesize($path);
        if (is_array($image) && !empty($image['mime'])) {
            return $image['mime'];
        }

        $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($path);

        return $mime !== '' ? $mime : 'application/octet-stream';
    }

    /**
     * A name for the download with the extension of the file's mime type when the name has
     * none: the file names of Google Photos and Flickr images carry no extension.
     */
    public static function nameWithExtension(string $name, string $path): string
    {
        if (pathinfo($name, PATHINFO_EXTENSION) !== '') {
            return $name;
        }

        return $name . (self::EXTENSIONS[self::mimeOf($path)] ?? '');
    }
}
