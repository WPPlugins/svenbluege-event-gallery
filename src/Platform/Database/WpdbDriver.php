<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Platform\Database;

use Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseDriver;
use Svenbluege\Eventgallery\Vendor\Joomla\Database\Mysqli\MysqliQuery;
use Svenbluege\Eventgallery\Vendor\Joomla\Database\QueryInterface;
use Svenbluege\Eventgallery\Vendor\Joomla\Database\StatementInterface;

defined('ABSPATH') || exit;

/**
 * The database of Event Gallery on a WordPress site.
 *
 * The shared code talks to a DatabaseInterface of the Joomla Framework: it builds its
 * queries with the query builder and reads rows with loadObjectList() and its siblings. On
 * Joomla the driver behind that interface is Joomla's. Here it is this class, and it has no
 * connection of its own: every query goes through $wpdb, the database object of WordPress -
 * its connection, its character set, its table prefix, its error handling, and whatever a
 * site put in its place.
 *
 * What a driver is made of, the base class brings: quoting names, the load methods,
 * insertObject() and updateObject(), the table prefix "#__". This class adds what belongs to
 * the database: how a text is escaped, how a query is run (WpdbStatement), transactions and
 * a few questions about tables.
 */
final class WpdbDriver extends DatabaseDriver
{
    /** @var string the name of this driver */
    public $name = 'wpdb';

    /** @var string the family of the database: WordPress runs on MySQL and MariaDB */
    public $serverType = 'mysql';

    /** @var string the quote of a table or column name */
    protected $nameQuote = '`';

    /** @var string the value the schema uses for "no date" */
    protected $nullDate = '0000-00-00 00:00:00';

    /** @var string the oldest database version the library is written for */
    protected static $dbMinimum = '5.6';

    private \wpdb $wpdb;

    /**
     * @param \wpdb                $wpdb    the database object of WordPress
     * @param array<string, mixed> $options options of the base class, such as "monitor"
     */
    public function __construct(\wpdb $wpdb, array $options = [])
    {
        $this->wpdb = $wpdb;

        // the tables of Event Gallery carry the prefix of the site: #__eventgallery_folder is wp_eventgallery_folder
        parent::__construct(['prefix' => $wpdb->prefix, 'database' => (string) $wpdb->dbname] + $options);

        $this->connection = $wpdb;
    }

    /**
     * The driver of this site: the global $wpdb is read here and nowhere else in the plugin.
     */
    public static function forSite(): self
    {
        global $wpdb;

        return new self($wpdb);
    }

    /**
     * The name of the users table of WordPress. On a network it carries the prefix of the
     * network, not the prefix of the site: the tables of Event Gallery do not.
     */
    public function usersTable(): string
    {
        return (string) $this->wpdb->users;
    }

    /**
     * The version of the database server as the system check shows it.
     */
    public function serverInfo(): string
    {
        return (string) $this->wpdb->db_server_info();
    }

    /**
     * The character set of the connection of WordPress.
     */
    public function charset(): string
    {
        return (string) $this->wpdb->charset;
    }

    /**
     * The character set and the collation WordPress gives a new table, as the table options
     * of a CREATE TABLE; '' on a site which names none.
     */
    public function charsetCollate(): string
    {
        return (string) $this->wpdb->get_charset_collate();
    }

    public static function isSupported()
    {
        return class_exists('wpdb', false);
    }

    /**
     * WordPress connected long before a plugin runs, and reconnects on its own.
     */
    public function connect()
    {
    }

    public function connected()
    {
        return (bool) $this->wpdb->check_connection(false);
    }

    /**
     * The connection is the one of WordPress and stays open; only our result is let go.
     */
    public function disconnect()
    {
        $this->freeResult();
    }

    /**
     * A new query of the MySQL dialect.
     */
    public function createQuery(): QueryInterface
    {
        return new MysqliQuery($this);
    }

    /**
     * Escapes a text for a query, with the character set of the connection of $wpdb.
     *
     * @param mixed $text  the text
     * @param bool  $extra true to escape the wildcards of LIKE as well
     *
     * @return string|int
     */
    public function escape($text, $extra = false)
    {
        if (\is_int($text)) {
            return $text;
        }

        if (\is_float($text)) {
            // a float as the database reads it, whatever the locale of PHP
            return str_replace(',', '.', (string) $text);
        }

        // $wpdb masks a percent sign in what it escapes, for a later wpdb::prepare(). A
        // caller of escape() gets the text itself.
        $result = $this->wpdb->remove_placeholder_escape($this->wpdb->_real_escape((string) $text));

        if ($extra) {
            $result = addcslashes($result, '%_');
        }

        return $result;
    }

    public function getCollation()
    {
        return $this->setQuery('SELECT @@collation_database')->loadResult();
    }

    public function getConnectionCollation()
    {
        return $this->setQuery('SELECT @@collation_connection')->loadResult();
    }

    public function getConnectionEncryption(): string
    {
        $row = $this->setQuery("SHOW SESSION STATUS WHERE `Variable_name` = 'Ssl_cipher'")->loadAssoc();

        return (string) ($row['Value'] ?? '');
    }

    public function isConnectionEncryptionSupported(): bool
    {
        $row = $this->setQuery("SHOW VARIABLES WHERE `Variable_name` = 'have_ssl'")->loadAssoc();

        return ($row['Value'] ?? '') === 'YES';
    }

    /**
     * The columns of a table.
     *
     * @param string $table    the table, with "#__" for the prefix
     * @param bool   $typeOnly true for name => type, false for name => everything the database says
     *
     * @return array<string, mixed>
     */
    public function getTableColumns($table, $typeOnly = true)
    {
        $columns = [];
        foreach ($this->setQuery('SHOW FULL COLUMNS FROM ' . $this->quoteName($table))->loadObjectList() as $column) {
            $columns[$column->Field] = $typeOnly ? preg_replace('/[(0-9)]/', '', $column->Type) : $column;
        }

        return $columns;
    }

    /**
     * @param string|string[] $tables
     *
     * @return array<string, string> table => its CREATE TABLE statement
     */
    public function getTableCreate($tables)
    {
        $result = [];
        foreach ((array) $tables as $table) {
            $row = $this->setQuery('SHOW CREATE TABLE ' . $this->quoteName($table))->loadRow();
            $result[$table] = $row[1] ?? '';
        }

        return $result;
    }

    public function getTableKeys($table)
    {
        return $this->setQuery('SHOW KEYS FROM ' . $this->quoteName($table))->loadObjectList();
    }

    public function getTableList()
    {
        return $this->setQuery('SHOW TABLES')->loadColumn();
    }

    public function getVersion()
    {
        return $this->wpdb->db_version();
    }

    /**
     * Inserts a row from the properties of an object, as the MySQL drivers of the library do -
     * and so as Joomla does: a property which is NULL is left to the default of its column,
     * and so is an empty value for a `datetime` column and an empty text for a whole number.
     * The driver of the library this class extends knows neither of the last two, and
     * without them a row which is stored here differs from the row the same code stores on
     * Joomla: an event without a date had `0000-00-00 00:00:00` in place of NULL. Every value
     * is bound, not quoted into the SQL: wpdb::prepare() escapes it.
     *
     * @param string      $table  the table, with the prefix #__
     * @param object      $object the row; its key is set to the id of the new row
     * @param string|null $key    the name of the key
     *
     * @return bool
     */
    public function insertObject($table, &$object, $key = null)
    {
        $fields = [];
        $values = [];
        $tableColumns = $this->getTableColumns($table);
        $query = $this->createQuery();

        foreach (get_object_vars($object) as $k => $v) {
            // a property which is no column, no value, or an internal field
            if (!\array_key_exists($k, $tableColumns) || \is_array($v) || \is_object($v) || $v === null || $k[0] === '_') {
                continue;
            }
            // no date, and no number
            if (($tableColumns[$k] === 'datetime' && empty($v)) || (stristr($tableColumns[$k], 'int') !== false && $v === '')) {
                continue;
            }

            $fields[] = $this->quoteName($k);
            $values[] = $this->bound($query, $v);
        }

        $query->insert($this->quoteName($table))
            ->columns($fields)
            ->values(implode(',', $values));
        $this->setQuery($query)->execute();

        $id = $this->insertid();
        if ($key && $id && \is_string($key)) {
            $object->$key = $id;
        }

        return true;
    }

    public function insertid()
    {
        return $this->wpdb->insert_id;
    }

    /**
     * Updates a row from the properties of an object, by the rules of the driver of the
     * library - with one difference: every value is bound, where that driver quotes it into
     * the SQL. So wpdb::prepare() escapes what a visitor typed, as for every other query.
     *
     * @param string          $table  the table, with the prefix #__
     * @param object          $object the row
     * @param string|string[] $key    the name of the key, or the names
     * @param bool            $nulls  true to write a property which is NULL as NULL
     *
     * @return bool
     */
    public function updateObject($table, &$object, $key, $nulls = false)
    {
        $fields = [];
        $where = [];
        $tableColumns = $this->getTableColumns($table);
        $key = (array) $key;
        $query = $this->createQuery();

        foreach (get_object_vars($object) as $k => $v) {
            // a property which is no column, no value, or an internal field
            if (!\array_key_exists($k, $tableColumns) || \is_array($v) || \is_object($v) || $k[0] === '_') {
                continue;
            }

            if (\in_array($k, $key, true)) {
                $where[] = $this->quoteName($k) . ($v === null ? ' IS NULL' : ' = ' . $this->bound($query, $v));
                continue;
            }

            if ($v === null && !$nulls) {
                continue;
            }

            $fields[] = $this->quoteName($k) . ' = ' . ($v === null ? 'NULL' : $this->bound($query, $v));
        }

        if ($fields === []) {
            return true;
        }

        $this->setQuery($query->update($this->quoteName($table))->set($fields)->where($where))->execute();

        return true;
    }

    public function lockTable($tableName)
    {
        $this->run('LOCK TABLES ' . $this->quoteName($tableName) . ' WRITE');

        return $this;
    }

    public function renameTable($oldTable, $newTable, $backup = null, $prefix = null)
    {
        $this->run('RENAME TABLE ' . $this->quoteName($oldTable) . ' TO ' . $this->quoteName($newTable));

        return $this;
    }

    /**
     * Event Gallery lives in the database of WordPress and in no other.
     */
    public function select($database)
    {
        if ((string) $database !== (string) $this->wpdb->dbname) {
            throw new \RuntimeException('Event Gallery uses the database of WordPress; it cannot be pointed at another one.');
        }

        return true;
    }

    /**
     * The connection is the one of WordPress, which set its character set.
     */
    public function setUtf()
    {
        return true;
    }

    public function transactionCommit($toSavepoint = false)
    {
        if (!$toSavepoint || $this->transactionDepth <= 1) {
            $this->run('COMMIT');
            $this->transactionDepth = 0;

            return;
        }

        $this->transactionDepth--;
    }

    public function transactionRollback($toSavepoint = false)
    {
        if (!$toSavepoint || $this->transactionDepth <= 1) {
            $this->run('ROLLBACK');
            $this->transactionDepth = 0;

            return;
        }

        $this->run('ROLLBACK TO SAVEPOINT ' . $this->quoteName('SP_' . ($this->transactionDepth - 1)));
        $this->transactionDepth--;
    }

    public function transactionStart($asSavepoint = false)
    {
        if (!$asSavepoint || !$this->transactionDepth) {
            $this->run('START TRANSACTION');
            $this->transactionDepth = 1;

            return;
        }

        $this->run('SAVEPOINT ' . $this->quoteName('SP_' . $this->transactionDepth));
        $this->transactionDepth++;
    }

    public function unlockTables()
    {
        $this->run('UNLOCK TABLES');

        return $this;
    }

    protected function prepareStatement(string $query): StatementInterface
    {
        return new WpdbStatement($this->wpdb, $query);
    }

    /**
     * Binds a value of a row to a query and returns the name which stands for it in the SQL.
     * As a text, which is how quote() wrote it: the database reads a number from it.
     *
     * @param mixed $value a scalar
     */
    private function bound(QueryInterface $query, $value): string
    {
        $name = ':eg_row_' . \count($query->getBounded());
        // the query keeps a reference: this copy belongs to this name alone
        $query->bind($name, $value);

        return $name;
    }

    /**
     * Runs a statement which has no parameters and returns nothing, next to the query the
     * caller is working with.
     */
    private function run(string $sql): void
    {
        (new WpdbStatement($this->wpdb, $this->replacePrefix($sql)))->execute();
    }
}
