<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Setup;

defined('ABSPATH') || exit;

/**
 * Reads the SQL files the plugin shares with the Joomla component.
 *
 * The install file of the component is written for Joomla, which runs it once, on a site
 * that has never seen Event Gallery: it drops every table before it creates it, and empties
 * one before it fills it. On WordPress the same file is read at times when the tables may
 * be there and hold a shop - after an option was lost, after a database was restored. So
 * this class does not hand out "the statements of the file". It hands out the two kinds a
 * site can never lose anything by: the tables to create if they are missing, and the rows a
 * new shop starts with. Everything else of the file is named, and never run.
 *
 * No WordPress and no database in here: text in, lists out.
 */
final class InstallSql
{
    /**
     * A quoted text, a quoted name, a comment - and the semicolon which ends a statement
     * when it stands in none of them. The hashes of a table name ("#__") start no comment.
     */
    private const TOKENS = '/
          \'(?:[^\'\\\\]|\\\\.|\'\')*\'
        | "(?:[^"\\\\]|\\\\.|"")*"
        | `(?:[^`]|``)*`
        | (?<comment> --(?=[ \t\r\n]|$)[^\n]* | \#(?!__)[^\n]* | \/\*.*?\*\/ )
        | (?<end>;)
        /xs';

    /**
     * The statements of an SQL file, each without the comments around and inside it.
     *
     * @return string[]
     */
    public static function statements(string $sql): array
    {
        $statements = [];
        $current = '';
        $offset = 0;

        preg_match_all(self::TOKENS, $sql, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);

        foreach ($matches as $match) {
            [$token, $start] = $match[0];
            $isComment = isset($match['comment']) && $match['comment'][1] !== -1;
            $isEnd = isset($match['end']) && $match['end'][1] !== -1;
            if (!$isComment && !$isEnd) {
                // a quoted text or name: part of the statement, with whatever it holds
                continue;
            }

            $current .= substr($sql, $offset, $start - $offset);
            $offset = $start + \strlen($token);

            if ($isComment) {
                // a comment separates words as a blank does
                $current .= ' ';
                continue;
            }

            if (trim($current) !== '') {
                $statements[] = trim($current);
            }
            $current = '';
        }

        $current .= substr($sql, $offset);
        if (trim($current) !== '') {
            $statements[] = trim($current);
        }

        return $statements;
    }

    /**
     * A CREATE TABLE with the character set and the collation of the site in place of those
     * the file names: the files are written for Joomla, a WordPress site says its own
     * ($wpdb->get_charset_collate()). Every other statement, and every statement on a site
     * which names none, stays as it is.
     *
     * @param string $charsetCollate such as "DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci"
     */
    public static function forSite(string $statement, string $charsetCollate): string
    {
        if ($charsetCollate === '' || !preg_match('/^CREATE\s+TABLE\s/i', $statement)) {
            return $statement;
        }

        // the table options stand after the last bracket; a column names its own with other words
        return (string) preg_replace_callback(
            '/DEFAULT\s+CHARSET\s*=\s*\w+(?:\s+(?:DEFAULT\s+)?COLLATE\s*=\s*\w+)?(?=[^)]*$)/i',
            static fn (): string => $charsetCollate,
            $statement,
            1
        );
    }

    /**
     * What a site needs of the install file, and what it must never get.
     *
     * @return array{
     *     tables: array<string, string>,
     *     rows: array<int, array{table: string, sql: string}>,
     *     left: string[]
     * } "tables": table (with "#__") => its CREATE TABLE IF NOT EXISTS; "rows": the INSERT
     *   statements of the rows a new shop starts with, with their table; "left": every other
     *   statement of the file - the DROP TABLE and DELETE of a first installation on Joomla
     */
    public static function install(string $sql): array
    {
        $install = ['tables' => [], 'rows' => [], 'left' => []];

        foreach (self::statements($sql) as $statement) {
            if (preg_match('/^CREATE\s+TABLE\s+IF\s+NOT\s+EXISTS\s+`(#__\w+)`/i', $statement, $match)) {
                $install['tables'][$match[1]] = $statement;
            } elseif (preg_match('/^INSERT\s+INTO\s+`(#__\w+)`/i', $statement, $match)) {
                $install['rows'][] = ['table' => $match[1], 'sql' => $statement];
            } else {
                $install['left'][] = $statement;
            }
        }

        return $install;
    }
}
