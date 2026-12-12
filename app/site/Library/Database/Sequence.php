<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Database;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
defined('ABSPATH') || exit;

/**
 * The order numbers: the table #__eventgallery_sequence counts them up with AUTO_INCREMENT, so
 * two orders at the same time never get the same number.
 */
class Sequence
{
    public static function generateNewId() {
        $db = Container::get(\Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface::class);
        $query = $db->getQuery(true);
        $query->insert("#__eventgallery_sequence");
        $query->columns('value');
        $query->values('0');
        $db->setQuery($query);
        $db->execute();
        return $db->insertid();
    }

    /**
     * The order number: the id of the sequence, followed by random digits (option "Random digits
     * in the order number"). The id in front keeps the number unique and in the order of time.
     *
     * @param int|string $id     a value of generateNewId()
     * @param int        $digits how many random digits follow, 0 for none
     */
    public static function withRandomDigits($id, int $digits): string {
        if ($digits <= 0) {
            return (string) $id;
        }
        return $id . str_pad((string) random_int(0, 10 ** $digits - 1), $digits, '0', STR_PAD_LEFT);
    }

}
