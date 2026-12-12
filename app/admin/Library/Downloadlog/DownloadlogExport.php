<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Administrator\Library\Downloadlog;

use Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface;
use Svenbluege\Component\Eventgallery\Administrator\Library\Backend\ListState;
use Svenbluege\Component\Eventgallery\Administrator\Library\Csv\CsvEntry;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Download\FileResponse;

defined('ABSPATH') || exit;

/**
 * Export of the download log: every row of the search and the filters of a state, not the page on
 * screen, as CSV in the columns of Csv\CsvEntry. The rows are read in pages of 500 and appended to
 * a file in the temporary folder of the platform which tempnam() makes for its owner alone (0600):
 * the file holds the emails of accounts and orders. The file is sent through Download\FileResponse
 * (an attachment which no cache keeps) and deleted, also when the sending fails. The CSV is
 * written here, not with fputcsv(): the scanner of WordPress.org refuses fopen() in shared code. A
 * line is quoted as fputcsv() with the separator `,`, the enclosure `"` and no escape character
 * quotes it. See documentation_internal/concepts/download-log.md, "Export and Clear Log".
 */
final class DownloadlogExport
{
    /** The rows read at once. */
    public const PAGE = 500;

    /** The filters the name of the file names, in this order. */
    private const NAMED = ['type', 'who', 'bots', 'period', 'year', 'month'];

    /**
     * @param object|null $db   the database; null for the one of the container
     * @param int         $page the rows read at once
     */
    public function __construct(private readonly ?object $db = null, private readonly int $page = self::PAGE)
    {
    }

    /**
     * The name of the file: downloadlog_export, then each filter which is set as name_value with
     * the letters and digits of its value - downloadlog_export-period_today.csv.
     */
    public static function fileName(ListState $state): string
    {
        $parts = ['downloadlog_export'];
        foreach (self::NAMED as $filter) {
            $value = $state->filter($filter);
            if ($value !== '') {
                $parts[] = $filter . '_' . preg_replace('/[^A-Za-z0-9]/', '', $value);
            }
        }

        return implode('-', $parts) . '.csv';
    }

    /**
     * One line of the CSV, as fputcsv($fields, ',', '"', '') writes it: a value with a separator,
     * a quote, a space, a tab or a line break in quotes, a quote in it doubled; the end of the
     * line is "\n". A text which starts with =, +, -, @, a tab or a carriage return gets a leading
     * ', so a spreadsheet shows it as text and runs no formula of a file name or an email (OWASP,
     * CSV injection). Numbers (Is Bot, the user id) stay as they are.
     *
     * @param array<int, mixed> $fields
     */
    public static function line(array $fields): string
    {
        return implode(',', array_map(static function ($field): string {
            if (\is_string($field) && $field !== '' && strpbrk($field[0], "=+-@\t\r") !== false) {
                $field = "'" . $field;
            }
            $field = (string) $field;

            return strpbrk($field, ",\"\n\r\t ") === false ? $field : '"' . str_replace('"', '""', $field) . '"';
        }, $fields)) . "\n";
    }

    /**
     * Sends the export of a state as the answer of the request and deletes its file.
     *
     * @return bool whether every byte went out
     */
    public function send(ListState $state): bool
    {
        $path = $this->write($state);
        try {
            return FileResponse::getInstance()->send($path, self::fileName($state), 'text/csv');
        } finally {
            Container::disk()->delete($path);
        }
    }

    /**
     * Writes the export of a state into a new file of the temporary folder, for its owner alone.
     * The caller deletes it.
     *
     * @return string the path of the file
     */
    public function write(ListState $state): string
    {
        $path = tempnam(Container::paths()->temporary(), 'egdl');
        if ($path === false) {
            throw new \RuntimeException('The export of the download log cannot make its file in the temporary folder.');
        }

        try {
            $this->append($path, self::line(CsvEntry::getCSVHeadline()));
            $db = $this->db ?? Container::get(DatabaseInterface::class);
            $query = (new DownloadlogListQuery($db))->query($state);
            for ($start = 0; ; $start += $this->page) {
                $rows = $db->setQuery($query, $start, $this->page)->loadObjectList();
                // the list query brings the order of a purchase along; an order which is gone leaves both empty
                $this->append($path, implode('', array_map(static fn (object $row): string => self::line(CsvEntry::fromRow($row)->getCSVLine()), $rows)));
                if (\count($rows) < $this->page) {
                    break;
                }
            }
        } catch (\Throwable $e) {
            Container::disk()->delete($path);

            throw $e;
        }

        return $path;
    }

    private function append(string $path, string $lines): void
    {
        if ($lines !== '' && file_put_contents($path, $lines, FILE_APPEND) === false) {
            throw new \RuntimeException('The export of the download log cannot write its file in the temporary folder.');
        }
    }
}
