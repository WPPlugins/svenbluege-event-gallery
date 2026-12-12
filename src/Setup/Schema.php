<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Setup;

use Svenbluege\Eventgallery\WordPress\Platform\Database\WpdbDriver;

defined('ABSPATH') || exit;

/**
 * The tables of Event Gallery on a WordPress site: creates them, and brings them to the
 * version this plugin needs.
 *
 * The tables are those of the Joomla edition, from the same SQL files (sql/ in the plugin,
 * copied from the component by the build): sql/install.mysql.sql makes them on a new site,
 * the files of sql/updates change them from one version to the next. Which version the
 * tables have stands in an option; the version the plugin needs is the one of its build.
 *
 * A table is created with the character set and the collation WordPress gives its own
 * tables ($wpdb->get_charset_collate()), whatever the file names.
 *
 * Three rules, because the tables hold a shop:
 *
 * - Nothing here drops a table or deletes a row. Of the install file only the statements
 *   run which InstallSql hands out; an update file is the one place where the schema is
 *   changed on purpose.
 * - A table which has rows gets no starting rows. So a site which lost the option, or whose
 *   database came back from a backup, keeps what it has.
 * - A failure is written down and not tried again on every request. The system check
 *   shows it.
 */
final class Schema
{
    /** The option which holds the version of the tables. It stays when the plugin is deleted, as the tables do. */
    public const VERSION_OPTION = 'eventgallery_schema_version';

    /** The option which holds what went wrong the last time, and for which version. */
    public const ERROR_OPTION = 'eventgallery_schema_error';

    /** The name of the lock which keeps two requests from installing at once. */
    private const LOCK = 'eventgallery_schema';

    private WpdbDriver $database;

    private string $directory;

    private string $wanted;

    /**
     * @param WpdbDriver        $database  the database of the site
     * @param string            $directory the folder with install.mysql.sql and updates/
     * @param string            $wanted    the version of the tables this plugin needs
     */
    public function __construct(WpdbDriver $database, string $directory, string $wanted)
    {
        $this->database = $database;
        $this->directory = rtrim($directory, '/\\');
        $this->wanted = $wanted;
    }

    /**
     * Makes sure the tables are there in the version the plugin needs. Called on every
     * start of the plugin: when the version is the right one, it reads one option and is
     * done.
     */
    public function ensure(): void
    {
        $version = get_option(self::VERSION_OPTION);
        if ($version === $this->wanted) {
            return;
        }

        // The tables are newer than this plugin - an older plugin was installed over a newer
        // one. Nothing is changed; the system check says how it stands.
        if ($version !== false && version_compare((string) $version, $this->wanted, '>')) {
            return;
        }

        // it failed for this version before: no second try with every request
        $error = get_option(self::ERROR_OPTION);
        if (\is_array($error) && ($error['wanted'] ?? '') === $this->wanted) {
            return;
        }

        // another request is at it
        if (!$this->lock()) {
            return;
        }

        try {
            if ($version === false) {
                $this->install();
            } else {
                $this->update((string) $version);
            }
            delete_option(self::ERROR_OPTION);
        } catch (\Throwable $problem) {
            update_option(self::ERROR_OPTION, ['wanted' => $this->wanted, 'message' => $problem->getMessage(), 'time' => time()], false);
        } finally {
            $this->unlock();
        }
    }

    /**
     * Forgets the failure of an earlier try, so that the next start of the plugin tries again.
     */
    public function retry(): void
    {
        delete_option(self::ERROR_OPTION);
    }

    /**
     * How the tables stand, for the system check.
     *
     * @return array{wanted: string, version: string, tables: int, missing: string[], error: string}
     *         "tables": how many the plugin needs; "missing": those of them which are not
     *         there, by the names they have in the database of the site
     */
    public function state(): array
    {
        $expected = array_keys($this->installFile()['tables']);
        $existing = $this->database->getTableList();
        $prefix = $this->database->getPrefix();

        $missing = [];
        foreach ($expected as $table) {
            $name = str_replace('#__', $prefix, $table);
            if (!\in_array($name, $existing, true)) {
                $missing[] = $name;
            }
        }

        $error = get_option(self::ERROR_OPTION);

        return [
            'wanted' => $this->wanted,
            'version' => (string) get_option(self::VERSION_OPTION, ''),
            'tables' => \count($expected),
            'missing' => $missing,
            'error' => \is_array($error) ? (string) ($error['message'] ?? '') : '',
        ];
    }

    /**
     * No version is stored: a new site - or one whose option is gone while its tables are
     * there. Both get the tables which are missing, and starting rows only where a table is
     * empty.
     */
    private function install(): void
    {
        $install = $this->installFile();

        foreach ($install['tables'] as $sql) {
            $this->run($sql);
        }

        $empty = [];
        foreach ($install['rows'] as $rows) {
            $table = $rows['table'];
            $empty[$table] ??= (int) $this->database->setQuery('SELECT COUNT(*) FROM ' . $this->database->quoteName($table))->loadResult() === 0;
            if ($empty[$table]) {
                $this->run($rows['sql']);
            }
        }

        update_option(self::VERSION_OPTION, $this->wanted, true);
    }

    /**
     * The tables have an older version: every update file which leads on from it runs, in
     * the order of its versions, and the option follows file by file.
     */
    private function update(string $version): void
    {
        foreach ($this->updateFiles() as $to => $file) {
            if (version_compare($to, $version, '<=') || version_compare($to, $this->wanted, '>')) {
                continue;
            }

            // an update file was written for a site which has the tables: all of it runs
            foreach (InstallSql::statements($this->read($file)) as $sql) {
                $this->run($sql);
            }

            $version = $to;
            update_option(self::VERSION_OPTION, $version, true);
        }

        if ($version !== $this->wanted) {
            throw new \RuntimeException(sprintf(
                'The tables of Event Gallery have the version %1$s. This plugin needs %2$s and brings no update which leads there.',
                esc_html($version),
                esc_html($this->wanted)
            ));
        }
    }

    /**
     * @return array{tables: array<string, string>, rows: array<int, array{table: string, sql: string}>, left: string[]}
     */
    private function installFile(): array
    {
        $install = InstallSql::install($this->read($this->directory . '/install.mysql.sql'));
        if ($install['tables'] === []) {
            throw new \RuntimeException('The install file of Event Gallery names no table.');
        }

        return $install;
    }

    /**
     * @return array<string, string> version the file leads to => file, in the order of the versions
     */
    private function updateFiles(): array
    {
        $files = [];
        foreach (glob($this->directory . '/updates/*.sql') ?: [] as $file) {
            $files[pathinfo($file, PATHINFO_FILENAME)] = $file;
        }
        uksort($files, 'version_compare');

        return $files;
    }

    private function read(string $file): string
    {
        $sql = is_file($file) ? file_get_contents($file) : false;
        if ($sql === false) {
            throw new \RuntimeException('Event Gallery cannot read ' . esc_html(basename($file)) . '. The plugin is incomplete; please install it again from its zip file.');
        }

        return $sql;
    }

    /**
     * Runs a statement of an SQL file. A table it creates gets the character set and the
     * collation of the site, not those the file names.
     */
    private function run(string $sql): void
    {
        $this->database->setQuery(InstallSql::forSite($sql, $this->database->charsetCollate()))->execute();
    }

    /**
     * The lock WordPress uses for its own updates: one request gets it, and it frees itself
     * after five minutes should that request die.
     */
    private function lock(): bool
    {
        require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';

        return (bool) \WP_Upgrader::create_lock(self::LOCK, 5 * MINUTE_IN_SECONDS);
    }

    private function unlock(): void
    {
        \WP_Upgrader::release_lock(self::LOCK);
    }
}
