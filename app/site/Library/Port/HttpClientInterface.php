<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Port;

use Svenbluege\Component\Eventgallery\Site\Library\Http\HttpException;
use Svenbluege\Component\Eventgallery\Site\Library\Http\HttpResponse;

defined('ABSPATH') || exit;

/**
 * Sends one HTTP request to another service: on Joomla with cURL (Platform\Joomla\JoomlaHttp),
 * on WordPress through its HTTP API (Platform\WordPressHttp). A test replaces it and checks the
 * requests without a network. No redirect is followed: a signed request would carry its
 * signature to another host.
 */
interface HttpClientInterface
{
    /**
     * @param string      $method       HTTP method
     * @param string      $url          the complete URL including the query string
     * @param array       $headers      header names mapped to values
     * @param string|null $body         a text to send as the body. A caller gives a body or an
     *                                  upload file, never both
     * @param int         $timeout      seconds the whole request may take; 0 for no limit, as for an
     *                                  original or a video, which take as long as they take
     * @param string|null $uploadFile   path of a file to send as the body
     * @param string|null $downloadFile path of a file which receives the body of a successful
     *                                  response. An error document never goes into it
     *
     * @throws HttpException if the request could not be sent at all. An HTTP error status is a
     *                       response
     */
    public function request(string $method, string $url, array $headers = [], ?string $body = null, int $timeout = 0, ?string $uploadFile = null, ?string $downloadFile = null): HttpResponse;
}
