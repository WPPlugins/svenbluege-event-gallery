<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Database;

use Svenbluege\Eventgallery\Vendor\Joomla\Registry\Registry;
use Svenbluege\Component\Eventgallery\Site\Library\Container;

defined('ABSPATH') || exit;

class DatabaseObject extends Registry
{

    function __construct()
    {
        parent::__construct();
    }

    /**
     * @param array  $data
     * @param string $table the name of the record: Order, Imagelineitem ... (Port\RecordsInterface)
     *
     * @return object|false the stored row
     * @throws Exception
     */
    public function store($data, $table)
    {
        if ($data == null) {
            throw new \Exception("Can't store something without data for table table");
        }
        if (isset($data['table'])) {
            throw new \Exception('Data should not contain table attribute for security reasons.');
        }

        // the record with its checks and its defaults, as the platform stores it
        return Container::records()->save($table, $data);
    }


}
