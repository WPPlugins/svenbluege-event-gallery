<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Platform;

use Svenbluege\Component\Eventgallery\Site\Library\Common\Quoted;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Http\HttpException;
use Svenbluege\Component\Eventgallery\Site\Library\Http\HttpResponse;
use Svenbluege\Component\Eventgallery\Site\Library\Port\HttpClientInterface;

defined('ABSPATH') || exit;

/**
 * The HTTP port on WordPress: the HTTP API of WordPress (wp_remote_request()). The scanner of
 * WordPress.org refuses cURL in a plugin, so Platform\Joomla\JoomlaHttp stays on Joomla.
 *
 * - Not wp_safe_remote_request(): the endpoint of an S3 account may lie in the local network (a
 *   MinIO of the site owner, the S3 service of the test stack), and only a manager sets it.
 * - No redirect is followed and nothing is decompressed, as with cURL: a signed request would
 *   carry its signature to another host.
 * - The HTTP API knows no request without a limit, so "no limit" (0) is NO_LIMIT seconds.
 * - A download streams into a temporary file, which the disk port moves to the target only on
 *   a 2xx: the error document of a failed download never ends up in the target file.
 */
final class WordPressHttp implements HttpClientInterface
{
    /** The seconds a request may take for which the caller named no limit: an original or a video. */
    public const NO_LIMIT = 300;

    public function request(string $method, string $url, array $headers = [], ?string $body = null, int $timeout = 0, ?string $uploadFile = null, ?string $downloadFile = null): HttpResponse
    {
        $arguments = [
            'method' => $method,
            'headers' => $headers,
            'timeout' => $timeout > 0 ? $timeout : self::NO_LIMIT,
            'redirection' => 0,
            'decompress' => false,
            'user-agent' => 'EventGallery',
        ];

        if ($body !== null) {
            $arguments['body'] = $body;
        }

        if ($uploadFile !== null) {
            // shortcut: the HTTP API of WordPress takes the body as a text, so an upload is read into
            // the memory whole (approved for 6-S20); stream it when an upload of a video needs it
            $upload = is_file($uploadFile) ? file_get_contents($uploadFile) : false;
            if ($upload === false) {
                throw new HttpException('Unable to read the file ' . json_encode($uploadFile, Quoted::FLAGS) . '.');
            }
            $arguments['body'] = $upload;
        }

        $temporary = null;
        if ($downloadFile !== null) {
            $temporary = (string) tempnam(Container::paths()->temporary(), 'eghttp');
            $arguments['stream'] = true;
            $arguments['filename'] = $temporary;
        }

        try {
            $response = wp_remote_request($url, $arguments);
            if (is_wp_error($response)) {
                throw new HttpException('The request to ' . json_encode((string) wp_parse_url($url, PHP_URL_HOST), Quoted::FLAGS)
                    . ' failed: ' . json_encode($response->get_error_message(), Quoted::FLAGS));
            }

            $status = (int) wp_remote_retrieve_response_code($response);
            $responseHeaders = [];
            foreach (wp_remote_retrieve_headers($response) as $name => $value) {
                $responseHeaders[strtolower((string) $name)] = is_array($value) ? implode(', ', $value) : (string) $value;
            }

            $responseBody = (string) wp_remote_retrieve_body($response);
            if ($temporary !== null) {
                if ($status >= 200 && $status < 300) {
                    if (!Container::disk()->move($temporary, $downloadFile)) {
                        throw new HttpException('Unable to write the file ' . json_encode($downloadFile, Quoted::FLAGS) . '.');
                    }
                } else {
                    // the error document, for the message of the failure
                    $responseBody = (string) file_get_contents($temporary);
                }
            }

            return new HttpResponse($status, $responseHeaders, $responseBody);
        } finally {
            if ($temporary !== null && is_file($temporary)) {
                Container::disk()->delete($temporary);
            }
        }
    }
}
