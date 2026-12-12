<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Platform;

use Svenbluege\Component\Eventgallery\Site\Library\Port\LoggerInterface;

defined('ABSPATH') || exit;

/**
 * The logs of Event Gallery on WordPress: the last entries of every log, in one option of
 * the site.
 *
 * No file: a plugin has no folder of its own which the web server does not hand out, and
 * WordPress has no log of its own but the debug log of PHP, which a site owner does not see.
 * An option needs neither. It is not loaded with the others at the start of WordPress - only
 * a request which writes or shows an entry reads it -, it is bounded in what it keeps, and it
 * goes when the plugin is deleted (uninstall.php).
 *
 * Two requests which write at the same moment read the same entries, and the one which
 * stores last wins: an entry can be lost. That is the price of the option; a table is the
 * answer once a log gets many entries (decisions/platform-ports.md).
 */
final class WordPressLogger implements LoggerInterface
{
    /** The option which holds the logs: per name of a log a list of entries, the oldest first. */
    public const OPTION = 'eventgallery_log';

    /** How many entries a log keeps. */
    public const ENTRIES = 100;

    /** How many characters of a message are kept. */
    public const MESSAGE_LENGTH = 1000;

    private const LEVELS = [LoggerInterface::ERROR, LoggerInterface::WARNING, LoggerInterface::INFO];

    public function log(string $log, string $level, string $message): void
    {
        try {
            $logs = self::stored();
            $entries = isset($logs[$log]) && \is_array($logs[$log]) ? $logs[$log] : [];
            $entries[] = [
                'time' => time(),
                'level' => \in_array($level, self::LEVELS, true) ? $level : LoggerInterface::INFO,
                // one entry is one line, as on Joomla (LoggerInterface); a byte which is no UTF-8
                // becomes '?', as WordPress refuses to store a value with one
                'message' => mb_substr(mb_scrub((string) preg_replace(LoggerInterface::CONTROL_CHARACTERS, ' ', $message), 'UTF-8'), 0, self::MESSAGE_LENGTH, 'UTF-8'),
            ];
            $logs[$log] = \array_slice($entries, -self::ENTRIES);

            update_option(self::OPTION, $logs, false);
        } catch (\Throwable $e) {
            // An entry never stops the work it records.
            return;
        }
    }

    /**
     * @return list<array{time: int, level: string, message: string}> the entries of a log,
     *         the oldest first; time is a Unix timestamp
     */
    public function entries(string $log): array
    {
        $logs = self::stored();

        return isset($logs[$log]) && \is_array($logs[$log]) ? array_values($logs[$log]) : [];
    }

    /**
     * @return string[] the names of the logs which have entries
     */
    public function logs(): array
    {
        $names = [];
        foreach (self::stored() as $log => $entries) {
            if (\is_array($entries) && $entries !== []) {
                $names[] = (string) $log;
            }
        }

        return $names;
    }

    /**
     * Whatever stands in the option - a text, something another plugin wrote - there are
     * entries or there are none, never an error.
     *
     * @return array<string, mixed>
     */
    private static function stored(): array
    {
        $stored = get_option(self::OPTION, []);

        return \is_array($stored) ? $stored : [];
    }
}
