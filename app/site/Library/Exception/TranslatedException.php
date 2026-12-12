<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Exception;

use Svenbluege\Component\Eventgallery\Site\Library\Container;

defined('ABSPATH') || exit;

/**
 * An exception whose message is a text of the language files, in the language of the request:
 * "File not found." for the visitor of a German site is "Datei nicht gefunden.".
 *
 * Who throws names the key, and the exception asks the translator for the text - so the place
 * which throws holds a key the code wrote and no text from anywhere else:
 *
 *     throw new TranslatedException('COM_EVENTGALLERY_EVENT_FILE_NOT_FOUND', 404);
 *
 * What the text has to name comes behind the code and fills the %s of the translation; a text
 * among it is quoted first (Common\Quoted).
 */
class TranslatedException extends \RuntimeException
{
    /**
     * @param string $key          a key of the language files
     * @param int    $code         the code of the exception; where a page answers with it, its status
     * @param mixed  ...$arguments the values for the placeholders of the translation
     */
    public function __construct(string $key, int $code = 0, mixed ...$arguments)
    {
        parent::__construct(Container::translator()->t($key, ...$arguments), $code);
    }
}
