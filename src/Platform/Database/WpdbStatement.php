<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Platform\Database;

use Svenbluege\Eventgallery\Vendor\Joomla\Database\Exception\ExecutionFailureException;
use Svenbluege\Eventgallery\Vendor\Joomla\Database\Exception\PrepareStatementFailureException;
use Svenbluege\Eventgallery\Vendor\Joomla\Database\FetchMode;
use Svenbluege\Eventgallery\Vendor\Joomla\Database\FetchOrientation;
use Svenbluege\Eventgallery\Vendor\Joomla\Database\ParameterType;
use Svenbluege\Eventgallery\Vendor\Joomla\Database\StatementInterface;

defined('ABSPATH') || exit;

/**
 * One query of the shared code on its way through $wpdb.
 *
 * The query builder writes SQL with named parameters (":id") and hands their values over
 * separately. $wpdb knows no named parameters: wpdb::prepare() takes "%d" and "%s" in the
 * order of its arguments. This class turns the one into the other, runs the query with
 * wpdb::query() and keeps the rows - with the types a prepared statement of the database
 * returns, because that is what the same code gets on Joomla.
 *
 * It opens no connection and calls no function of the database extension: everything goes
 * through the $wpdb it was given.
 */
final class WpdbStatement implements StatementInterface
{
    /**
     * The column types of MySQL which a prepared statement returns as integers: TINY, SHORT,
     * LONG, LONGLONG, INT24 and YEAR. As numbers, not as the constants of the database
     * extension: a site may run $wpdb on something else.
     */
    private const INTEGER_TYPES = [1, 2, 3, 8, 9, 13];

    /** FLOAT and DOUBLE, which a prepared statement returns as floats. DECIMAL stays a string. */
    private const FLOAT_TYPES = [4, 5];

    /**
     * What a parameter is not: a quoted text, a quoted name, a comment. Then what it is: a
     * name after a colon, or a question mark.
     */
    private const TOKENS = '/
          \'(?:[^\'\\\\]|\\\\.|\'\')*\'
        | "(?:[^"\\\\]|\\\\.|"")*"
        | `(?:[^`]|``)*`
        | --[ \t\r\n][^\n]*
        | \#[^\n]*
        | \/\*.*?\*\/
        | (?<![:\w]):(?<name>[A-Za-z_]\w*)
        | (?<positional>\?)
        /xs';

    private \wpdb $wpdb;

    /** The SQL as the query builder wrote it, the table prefix already in place. */
    private string $query;

    /** @var array<string|int, array{value: mixed, type: string}> the values of the parameters, by reference */
    private array $bound = [];

    /** @var array<int, array<string, mixed>> the rows of the last execution */
    private array $rows = [];

    private int $cursor = 0;

    private int $affected = 0;

    private int $fetchMode = FetchMode::MIXED;

    private string $fetchClass = \stdClass::class;

    private string $error = '';

    public function __construct(\wpdb $wpdb, string $query)
    {
        $this->wpdb = $wpdb;
        $this->query = $query;
    }

    public function bindParam($parameter, &$variable, string $dataType = ParameterType::STRING, ?int $length = null, ?array $driverOptions = null)
    {
        $this->bound[$parameter] = ['value' => &$variable, 'type' => $dataType];

        return true;
    }

    public function closeCursor(): void
    {
        $this->rows = [];
        $this->cursor = 0;
    }

    public function errorCode()
    {
        return $this->error === '' ? 0 : 1;
    }

    public function errorInfo()
    {
        return $this->error;
    }

    public function execute(?array $parameters = null)
    {
        foreach ($parameters ?? [] as $name => $value) {
            // a list of values counts from 1, as positional parameters do
            $key = \is_int($name) ? $name + 1 : $name;
            unset($this->bound[$key]);
            $this->bound[$key] = ['value' => $value, 'type' => ParameterType::STRING];
        }

        $this->closeCursor();
        $this->affected = 0;
        $sql = $this->sqlForWpdb();

        // $wpdb reports a failed query by printing it. Here it becomes an exception.
        $suppressed = $this->wpdb->suppress_errors(true);
        try {
            // This is the one place where the SQL of the query builder reaches the database.
            // A scanner sees a variable here and cannot see that sqlForWpdb() handed every
            // value of the query to wpdb::prepare().
            // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- prepared in sqlForWpdb()
            $result = $this->wpdb->query($sql);
        } finally {
            $this->wpdb->suppress_errors($suppressed);
        }

        if ($result === false) {
            $this->error = (string) $this->wpdb->last_error;

            // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- the message of an exception is text for a log; whoever shows it escapes it
            throw new ExecutionFailureException($this->query, $this->error !== '' ? $this->error : 'The query failed.');
        }

        $this->error = '';
        $this->affected = (int) $this->wpdb->rows_affected;
        $this->rows = $this->typedRows();

        return true;
    }

    public function fetch(?int $fetchStyle = null, int $cursorOrientation = FetchOrientation::NEXT, int $cursorOffset = 0)
    {
        if (!isset($this->rows[$this->cursor])) {
            return false;
        }

        $row = $this->rows[$this->cursor++];

        switch ($fetchStyle ?? $this->fetchMode) {
            case FetchMode::ASSOCIATIVE:
                return $row;

            case FetchMode::NUMERIC:
                return array_values($row);

            case FetchMode::COLUMN:
                return reset($row);

            case FetchMode::STANDARD_OBJECT:
                return (object) $row;

            case FetchMode::CUSTOM_OBJECT:
                $object = new $this->fetchClass();
                foreach ($row as $name => $value) {
                    $object->$name = $value;
                }

                return $object;

            default:
                // MIXED: every value by its name and by its position
                $mixed = [];
                $position = 0;
                foreach ($row as $name => $value) {
                    $mixed[$name] = $value;
                    $mixed[$position++] = $value;
                }

                return $mixed;
        }
    }

    /**
     * The number of rows of a query which returns rows, else the number of rows it changed.
     */
    public function rowCount(): int
    {
        return $this->rows !== [] ? \count($this->rows) : $this->affected;
    }

    public function setFetchMode(int $fetchMode, ...$args): void
    {
        $this->fetchMode = $fetchMode;

        if ($fetchMode === FetchMode::CUSTOM_OBJECT && isset($args[0])) {
            $this->fetchClass = (string) $args[0];
        }
    }

    /**
     * The query as $wpdb takes it: every parameter replaced by a placeholder of
     * wpdb::prepare() and its value handed to it, so that $wpdb escapes the value. A
     * parameter which is NULL becomes the word NULL - wpdb::prepare() has no placeholder for
     * it.
     */
    private function sqlForWpdb(): string
    {
        $pieces = [];
        $arguments = [];
        $offset = 0;
        $positional = 0;

        preg_match_all(self::TOKENS, $this->query, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);

        foreach ($matches as $match) {
            $isNamed = isset($match['name']) && $match['name'][1] !== -1;
            $isPositional = isset($match['positional']) && $match['positional'][1] !== -1;
            if (!$isNamed && !$isPositional) {
                // a quoted text, a quoted name or a comment: part of the SQL, left as it is
                continue;
            }

            [$marker, $start] = $match[0];
            $pieces[] = ['sql', substr($this->query, $offset, $start - $offset)];
            $offset = $start + \strlen($marker);

            $key = $isNamed ? $marker : ++$positional;
            if (!\array_key_exists($key, $this->bound)) {
                // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- the message of an exception is text for a log; whoever shows it escapes it
                throw new PrepareStatementFailureException('No value is bound to the parameter ' . $key . ' of the query: ' . $this->query);
            }

            $value = $this->bound[$key]['value'];
            $type = $this->bound[$key]['type'];

            if ($value === null || $type === ParameterType::NULL) {
                $pieces[] = ['sql', 'NULL'];
            } elseif ($type === ParameterType::INTEGER || $type === ParameterType::BOOLEAN) {
                $pieces[] = ['placeholder', '%d'];
                $arguments[] = (int) $value;
            } else {
                $pieces[] = ['placeholder', '%s'];
                $arguments[] = (string) $value;
            }
        }
        $pieces[] = ['sql', substr($this->query, $offset)];

        if ($arguments === []) {
            // nothing for wpdb::prepare() to do, and it refuses a query without a placeholder
            return implode('', array_column($pieces, 1));
        }

        // A percent sign of the SQL itself - in a LIKE pattern which was quoted into the
        // query - is doubled, or wpdb::prepare() would read it as a placeholder of its own.
        $template = '';
        foreach ($pieces as [$kind, $text]) {
            $template .= $kind === 'sql' ? str_replace('%', '%%', $text) : $text;
        }

        // The template is the SQL of the query builder with its parameters turned into
        // placeholders, never a text somebody typed; the values are the arguments.
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- the query of the query builder, its values as arguments
        $prepared = $this->wpdb->prepare($template, ...$arguments);
        if (!\is_string($prepared) || $prepared === '') {
            // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- the message of an exception is text for a log; whoever shows it escapes it
            throw new PrepareStatementFailureException('$wpdb could not prepare the query: ' . $this->query);
        }

        return $prepared;
    }

    /**
     * The rows of the query $wpdb just ran, as arrays by column name.
     *
     * $wpdb reads a result as text, so every value is a string. On Joomla the same query runs
     * as a prepared statement, which returns an integer column as an integer and a float
     * column as a float. The shared code is to get the same on both platforms, so the values
     * are given the type of their column, which $wpdb knows.
     *
     * @return array<int, array<string, mixed>>
     */
    private function typedRows(): array
    {
        $result = $this->wpdb->last_result;
        if (!\is_array($result) || $result === []) {
            return [];
        }

        $casts = [];
        $names = $this->wpdb->get_col_info('name');
        $types = $this->wpdb->get_col_info('type');
        if (\is_array($names) && \is_array($types)) {
            foreach ($names as $index => $name) {
                $type = $types[$index] ?? null;
                if (\in_array($type, self::INTEGER_TYPES, true)) {
                    $casts[$name] = 'int';
                } elseif (\in_array($type, self::FLOAT_TYPES, true)) {
                    $casts[$name] = 'float';
                } else {
                    unset($casts[$name]);
                }
            }
        }

        $rows = [];
        foreach ($result as $object) {
            $row = get_object_vars($object);
            foreach ($casts as $name => $cast) {
                if (!isset($row[$name])) {
                    // NULL stays NULL
                    continue;
                }
                if ($cast === 'float') {
                    $row[$name] = (float) $row[$name];
                } elseif ((string) (int) $row[$name] === (string) $row[$name]) {
                    // a BIGINT UNSIGNED beyond the integers of PHP stays the string it is
                    $row[$name] = (int) $row[$name];
                }
            }
            $rows[] = $row;
        }

        return $rows;
    }
}
