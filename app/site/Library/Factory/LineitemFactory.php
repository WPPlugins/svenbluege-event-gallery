<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Factory;
defined('ABSPATH') || exit;

/**
 * @extends AbstractFactory<LineitemFactory>
 */
abstract class LineitemFactory extends AbstractFactory
{
    /**
     * name of the sql table like #__foobar
     */
    protected $_tablename = null;

    /**
     * Determines a lineitem by ID
     *
     * @param $id
     * @return mixed
     */
    public function getLineItemById($id) {}


    /**
     * delete a line item
     *
     * @param $containerId
     * @param $id
     */
    public function deleteLineItem($containerId, $id)
    {
        $db = $this->db;
        $query = $db->getQuery(true);
        $query->delete($db->qn($this->_tablename));
        $query->where("id=:id")
            ->bind(':id', $id);
        $query->where("lineitemcontainerid=:containerId")
            ->bind(':containerId', $containerId);
        $db->setQuery($query);
        $db->execute();
    }

}
