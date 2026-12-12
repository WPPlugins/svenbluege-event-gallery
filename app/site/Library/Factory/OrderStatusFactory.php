<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Factory;
use Svenbluege\Component\Eventgallery\Site\Library\OrderStatus;

defined('ABSPATH') || exit;

/**
 * @extends AbstractFactory<OrderStatusFactory>
 */
class OrderStatusFactory extends AbstractFactory
{

    protected $_orderstatusesByType = array();
    protected $_defaultorderstatus = array();
    protected $_orderstatuses = array();

    /**
     * Determines a Order status by ID
     *
     * @param $id
     * @return OrderStatus()
     */
    public function getOrderStatusById($id) {

        if (!isset($this->_orderstatuses[$id])) {

            $db = $this->db;

            $query = $db->getQuery(true);
            $query->select('*');
            $query->from('#__eventgallery_orderstatus');
            $query->where('id=:id')
                ->bind(':id', $id);

            $db->setQuery($query);

            $result = $db->loadObject();

            if ($result == null) {
                return null;
            }
            $this->_orderstatuses[$id] =  new OrderStatus($result);
        }

        return $this->_orderstatuses[$id];

    }

    /**
     * Returns all orderstatuses of the given type ordered.
     *
     * @param $typeid
     * @return array|null
     */
    public function getOrderStatuses($typeid) {

        if (!isset($this->_orderstatusesByType[$typeid])) {
            $db = $this->db;
            $query = $db->getQuery(true);
            $query->select('*');
            $query->from('#__eventgallery_orderstatus');
            $query->where('type=:type')
                ->bind(':type', $typeid);
            $query->order('ordering');
            $db->setQuery($query);
            $items = $db->loadObjectList();

            if (count($items) == 0) {
                return NULL;
            }

            $orderstatuses = array();
            foreach($items as $item) {
                $orderstatuses[] = new OrderStatus($item);
            }


            $this->_orderstatusesByType[$typeid] =  $orderstatuses;
        }

        return $this->_orderstatusesByType[$typeid];
    }

    /**
     * returns the default order status for the given type
     *
     * @param $typeid
     * @return OrderStatus()|null
     */
    public function getDefaultOrderStatus($typeid)
    {
        if (!isset($this->_defaultorderstatus[$typeid])) {

            $db = $this->db;
            $query = $db->getQuery(true);
            $query->select('*');
            $query->from('#__eventgallery_orderstatus');
            $query->where('type=:type')
                ->bind(':type', $typeid);
            $query->order($db->quoteName('default') . ' DESC');
            $query->order('ordering');
            $db->setQuery($query);
            $items = $db->loadObjectList();

            if (count($items) == 0) {
                return NULL;
            }

            $item = $items[0];
            $this->_defaultorderstatus[$typeid] = new OrderStatus($item);

        }

        return $this->_defaultorderstatus[$typeid];
    }



}
