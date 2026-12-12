<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Http;

defined('ABSPATH') || exit;

/**
 * A request the HTTP port could not send: no connection, a timeout, a file it could not read or
 * write. An answer with an error status is no exception but a response.
 */
class HttpException extends \RuntimeException
{
}
