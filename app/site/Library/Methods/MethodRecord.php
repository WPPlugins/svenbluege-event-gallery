<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Methods;

use Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface;
use Svenbluege\Eventgallery\Vendor\Joomla\Database\ParameterType;
use Svenbluege\Component\Eventgallery\Site\Library\Common\Quoted;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Database\CopyName;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\AbstractFactory;

defined('ABSPATH') || exit;

/**
 * The rules of the records of the payment methods, the shipping methods and the surcharges: their
 * tables, what an id of them is, and the default of a table, on every platform
 * (architecture/platform-ports.md, "Records"). Joomla stores and deletes them through the table
 * classes and the models of its backend (Administrator\Model\MethodModel); the WordPress plugin asks
 * these rules in the generic save and delete of its records adapter (table(), isId(), prepare()),
 * for the star of its lists (makeDefault()) and for Save as Copy of its forms (copy(), names()).
 *
 * See documentation_internal/concepts/method-screens.md.
 */
final class MethodRecord
{
    /** The key of a row. */
    public const KEY = 'id';

    /** The record of a method, by the name the application stores it under => its table. */
    public const TABLES = [
        'Paymentmethod' => '#__eventgallery_paymentmethod',
        'Shippingmethod' => '#__eventgallery_shippingmethod',
        'Surcharge' => '#__eventgallery_surcharge',
    ];

    /**
     * The table of the record of a name.
     *
     * @return string|null null for a name which is no method
     */
    public static function table(string $name): ?string
    {
        return self::TABLES[$name] ?? null;
    }

    /**
     * Whether a text can be the id of a method: a whole number of decimal digits, which the
     * database counts.
     */
    public static function isId(string $id): bool
    {
        return ctype_digit($id);
    }

    /**
     * What a row gets before it is written, as MethodModel::prepareTable() on Joomla: the position
     * behind the last method of its table when it has none.
     *
     * @param string $name the record: Paymentmethod, Shippingmethod or Surcharge
     */
    public static function prepare(string $name, object $row): void
    {
        if (empty($row->ordering)) {
            $db = Container::get(DatabaseInterface::class);
            $row->ordering = (int) $db->setQuery($db->getQuery(true)
                ->select('MAX(' . $db->quoteName('ordering') . ')')
                ->from($db->quoteName(self::tableOf($name))))
                ->loadResult() + 1;
        }
    }

    /**
     * The data of a method saved as a copy, as MethodModel::save() on Joomla: a name of its own
     * ("Stripe (2)", Database\CopyName), unpublished, not the default, and no position - the save
     * puts it behind the last. The provider and its settings stay.
     *
     * @param array<string, mixed> $data  the fields of the original as posted
     * @param string[]             $names the names of the methods of the table (names())
     *
     * @return array<string, mixed>
     */
    public static function copy(array $data, array $names): array
    {
        $data['name'] = CopyName::nameOfACopy((string) ($data['name'] ?? ''), $names);
        $data['published'] = 0;
        $data['default'] = 0;
        $data['ordering'] = null;

        return $data;
    }

    /**
     * The names of the methods of a table.
     *
     * @param string $name the record: Paymentmethod, Shippingmethod or Surcharge
     *
     * @return string[]
     */
    public static function names(string $name): array
    {
        $db = Container::get(DatabaseInterface::class);

        return array_map('strval', (array) $db->setQuery($db->getQuery(true)
            ->select($db->quoteName('name'))
            ->from($db->quoteName(self::tableOf($name))))
            ->loadColumn());
    }

    /**
     * Makes one method of a table the default, as MethodModel::setDefault() on Joomla: every
     * default of the table is cleared, then the one is set. Null changes nothing - a list with a
     * default keeps one, as on Joomla.
     *
     * @param string   $name the record: Paymentmethod or Shippingmethod
     * @param int|null $id   the method
     */
    public static function makeDefault(string $name, ?int $id): void
    {
        $table = self::tableOf($name);
        if ($id === null) {
            return;
        }

        $db = Container::get(DatabaseInterface::class);
        $db->setQuery($db->getQuery(true)
            ->update($db->quoteName($table))
            ->set($db->quoteName('default') . ' = 0'))
            ->execute();
        $db->setQuery($db->getQuery(true)
            ->update($db->quoteName($table))
            ->set($db->quoteName('default') . ' = 1')
            ->where($db->quoteName(self::KEY) . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER))
            ->execute();

        // the method factories keep what they read for the request
        Container::refreshInstancesOf(AbstractFactory::class);
    }

    /** The table of the record of a name; a name which is no method is refused. */
    private static function tableOf(string $name): string
    {
        return self::table($name) ?? throw new \InvalidArgumentException('No record of a method: ' . json_encode($name, Quoted::FLAGS));
    }
}
