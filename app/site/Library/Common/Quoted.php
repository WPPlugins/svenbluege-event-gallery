<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Common;

defined('ABSPATH') || exit;

/**
 * How a value stands in the message of an exception: quoted, as data.
 *
 * The message of an exception of the Library is a fixed text. Where it has to name a value -
 * the word of a mail template it does not know, a file it cannot open - the value is no part
 * of the sentence: a number is cast, `(int) $line`, and a text is written as a JSON text,
 *
 *     throw new \RuntimeException('There is no template ' . json_encode($name, Quoted::FLAGS) . '.');
 *
 * which reads `There is no template "order.tpl".` - the value in double quotes, a quote or a
 * backslash inside it behind a backslash, a line break as \n. So a value never ends its place
 * in the sentence and never starts a line of its own in a log, whatever it holds.
 *
 * It is quoting, not escaping for a page: a < stays a <, because the messages name pieces of
 * templates (`$data->order`) and have to stay readable. Who prints a message into a page
 * escapes it there, as every other text.
 *
 * This is also what the scanner of WordPress.org asks of code it reads (Plugin Check,
 * WordPress.Security.EscapeOutput.ExceptionNotEscaped): no variable in the message of an
 * exception which did not pass a function it knows. json_encode() and the cast are PHP's and
 * name no platform (documentation_internal/decisions/request-checks-and-escaping.md).
 */
final class Quoted
{
    /**
     * The second argument of json_encode() for a value in a message: slashes and letters of
     * every alphabet stay as they are, and bytes which are no UTF-8 - half a letter where a
     * text was cut - become the replacement character instead of costing the whole value.
     */
    public const FLAGS = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_PARTIAL_OUTPUT_ON_ERROR;
}
