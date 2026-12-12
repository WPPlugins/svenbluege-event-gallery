<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Form;

use Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface;
use Svenbluege\Component\Eventgallery\Site\Library\Container;

defined('ABSPATH') || exit;

/**
 * Joomla's list of the rows of a query (type sql): the options of the XML first, then one option per
 * row of the statement of `query` - the column `key_field` (else `value`) as the value, the column
 * `value_field` (else the name of the field) as the text, as SqlField::getOptions() makes them. The
 * statement runs through the database of the container, which writes `#__` as the prefix of its
 * tables. It is the XML's, a file of the package, never a text of a request.
 *
 * Left out, because no form of ours names them: the statement built of `sql_select`, `sql_from` ...
 * with its filters, and `translate`. Joomla keeps its own field.
 */
final class SqlField extends ListField
{
    protected $type = 'SQL';

    protected function options(): array
    {
        $query = (string) $this->element['query'];
        $key = (string) $this->element['key_field'] ?: 'value';
        $text = (string) $this->element['value_field'] ?: (string) $this->element['name'];

        $choices = [];
        if ($query !== '') {
            $db = Container::get(DatabaseInterface::class);
            foreach ((array) $db->setQuery($query)->loadObjectList() as $row) {
                $choices[] = [(string) ($row->$key ?? ''), (string) ($row->$text ?? '')];
            }
        }

        return array_merge(parent::options(), self::asOptions($choices));
    }
}
