<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Administrator\Library\SystemCheck;

defined('ABSPATH') || exit;

/**
 * The text "Copy for support" of the system check, and what it leaves out, on every platform:
 * the options without their secrets, the log entries without personal data, keys and tokens, and
 * no path of the server - the root of the site is passed in (JPATH_ROOT on Joomla, ABSPATH in the
 * WordPress plugin). See documentation_internal/concepts/system-check.md, "Copy for support".
 */
final class SupportText
{
    /** An option whose name ends like this is a secret; the page and the text for support hide its value. */
    public const SECRET_OPTION = '/(^|_)(key|apikey|secret|token|password|pwd|salt|dlid|downloadid|download_id)$/i';

    /**
     * Everything the page shows as plain text for a support request: versions, the database
     * checks, the installed parts, the checks of the site, the options without secrets and the
     * recent log entries without personal data, keys and tokens (lines()). A part the report does
     * not have is left out. The page itself shows the logs as they are: they are the site owner's.
     *
     * @param string $root the folder of the site, which no path of the text names
     */
    public static function of(SystemReport $report, string $root): string
    {
        $parts = ["== Versions", $report->versionsText];

        if ($report->database !== null) {
            $counts = $report->database['counts'];
            $parts[] = "\n== Database checks";
            $parts[] = implode(', ', array_map(static fn($status, $count) => $status . ': ' . $count, array_keys($counts), $counts));
            foreach ($report->database['rows'] as $row) {
                if ($row->status === 'error' || $row->status === 'unchecked') {
                    $parts[] = strtoupper($row->status) . ' ' . $row->file . ': ' . $row->message;
                }
            }
        }

        if ($report->parts !== []) {
            $parts[] = "\n== Installed parts";
            foreach ($report->parts as $extension) {
                $parts[] = $extension->element . ' (' . $extension->type . ($extension->folder !== '' ? ', ' . $extension->folder : '') . ') '
                    . $extension->version . ($extension->enabled ? '' : ' - disabled');
            }
        }

        if ($report->rows !== []) {
            $parts[] = "\n== Checks";
            foreach ($report->rows as $row) {
                $parts[] = self::withoutRoot(($row['ok'] ? 'OK' : 'FAILED') . ' ' . $row['label'] . ': ' . $row['value'], $root);
            }
        }

        $parts[] = "\n== Options";
        $parts[] = $report->optionsText;

        foreach ($report->logs as $file => $lines) {
            $parts[] = "\n== Log " . $file . ' (newest first)';
            $parts[] = implode("\n", self::lines($lines, $root));
        }

        return implode("\n", $parts);
    }

    /**
     * The options as "name: value" lines, sorted by name; a secret option shows $hidden instead of
     * its value.
     *
     * @param array<string, mixed> $options
     * @param string               $hidden  the word for a hidden value, "(hidden)"
     *
     * @return string[]
     */
    public static function optionLines(array $options, string $hidden): array
    {
        ksort($options);
        $lines = [];
        foreach ($options as $name => $value) {
            if (preg_match(self::SECRET_OPTION, (string)$name) && $value !== '' && $value !== null) {
                $value = $hidden;
            } elseif (is_array($value) || is_object($value)) {
                $value = json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            } elseif (is_bool($value)) {
                $value = $value ? 'true' : 'false';
            }
            $lines[] = $name . ': ' . preg_replace('/\s+/', ' ', (string)$value);
        }

        return $lines;
    }

    /**
     * The lines of a log as the text for support carries them:
     *
     * - no dump: only the entries, the lines which start with their date - the lines below an entry
     *   (print_r() of a payment message, which older versions wrote) stay out -, and an object of
     *   JSON in an entry (an answer of a payment provider) is replaced by {<removed>};
     * - without the column clientip of Joomla's log format (datetime, priority, clientip, category,
     *   message) - the addresses of visitors and buyers;
     * - the query of every web address replaced by <removed>, and the value of every parameter
     *   oauth_*, api_key, api_sig and *token, *secret, *signature, *password elsewhere as well;
     * - every email address replaced by <email>;
     * - the paths of the site relative to its root.
     *
     * @param string[] $lines
     * @param string   $root the folder of the site
     *
     * @return string[]
     */
    public static function lines(array $lines, string $root): array
    {
        $result = [];
        foreach ($lines as $line) {
            if (!preg_match('/^\d{4}-\d{2}-\d{2}T/', $line)) {
                continue;
            }
            $line = preg_replace('/^(\d{4}-\d{2}-\d{2}T[^\t]*\t[^\t]*\t)[^\t]*\t/', '$1', $line);
            $line = preg_replace('/\{".*\}/', '{<removed>}', $line);
            // the query up to a punctuation mark which ends the sentence around the address
            $line = preg_replace('#\b(https?://[^\s?\#"\'<>]+)\?[^\s\#"\'<>]*?(?=[.,:;)]*(?:[\s"\'<>]|$))#i', '$1?<removed>', $line);
            $line = preg_replace('/\b(oauth_\w+|api_key|api_sig|\w*(?:token|secret|signature|password))=[^&\s"\'<>]*/i', '$1=<removed>', $line);
            $line = preg_replace('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', '<email>', $line);
            $result[] = self::withoutRoot($line, $root);
        }

        return $result;
    }

    /** A text with the paths of the site relative to its root, as it is written and as it resolves. */
    private static function withoutRoot(string $text, string $root): string
    {
        foreach (array_filter(array_unique([rtrim($root, '/\\'), rtrim((string)realpath($root), '/\\')])) as $path) {
            $text = str_replace([$path . '/', $path . '\\'], '', $text);
        }

        return $text;
    }
}
