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
 * Where the platform keeps what Event Gallery writes down about its work: an order mail
 * which could not be sent, a search index which was not updated, a service which did not
 * answer.
 *
 * There are several logs, each with a name: GENERAL for what has no log of its own, and one
 * per area which has one (Common\OrderLog::LOG). On Joomla a log is a file in the log folder
 * of the site (Platform\Joomla\JoomlaLogger); on WordPress the last entries of every log
 * stand in an option of the site.
 *
 * An implementation never throws and prints nothing: an entry is written where something
 * already went wrong, by code which must go on.
 */
interface LoggerInterface
{
    /** The log for what has no log of its own. */
    public const GENERAL = 'general';

    public const ERROR = 'error';
    public const WARNING = 'warning';
    public const INFO = 'info';

    /**
     * A run of control and separator characters, which an implementation writes as one space:
     * C0, DEL, C1 (U+0080 to U+009F) and the separators U+2028 and U+2029, as UTF-8 bytes. Byte
     * mode (no /u): a message with a byte which is no UTF-8 keeps its text.
     */
    public const CONTROL_CHARACTERS = '/(?:[\x00-\x1F\x7F]|\xC2[\x80-\x9F]|\xE2\x80[\xA8\xA9])+/';

    /**
     * @param string $log     the name of the log: small letters, digits and the underscore
     * @param string $level   ERROR, WARNING or INFO; anything else counts as INFO
     * @param string $message what happened, in one entry; never what identifies a buyer or
     *                        opens an account. An implementation writes it on one line: each
     *                        run of control and separator characters (line break, tab, U+0085,
     *                        U+2028, U+2029) becomes one space (CONTROL_CHARACTERS)
     */
    public function log(string $log, string $level, string $message): void;
}
