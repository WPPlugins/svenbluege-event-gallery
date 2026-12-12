<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Factory;
use Svenbluege\Component\Eventgallery\Administrator\Table\OrderTable;
use Svenbluege\Component\Eventgallery\Site\Library\Cart;
use Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main;
use Svenbluege\Component\Eventgallery\Site\Library\Database\Sequence;
use Svenbluege\Component\Eventgallery\Site\Library\ImageLineitem;
use Svenbluege\Component\Eventgallery\Site\Library\Order;
use Svenbluege\Component\Eventgallery\Site\Library\OrderStatus;
use Svenbluege\Component\Eventgallery\Site\Library\ServiceLineitem;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\Identifier;

defined('ABSPATH') || exit;

/**
 * @extends AbstractFactory<OrderFactory>
 */
class OrderFactory extends AbstractFactory
{


    /**
     * @param Cart $cart
     * @return Order
     */
    public function createOrder($cart) {

        $db = $this->db;
        $data = $cart->_getInternalDataObject();
        // avoid getting the creation date of the cart as the order creation date.
        unset($data['created']);

        $uuid = Identifier::create(Identifier::ORDER);

        /**
         * The token is the only thing standing between a stranger and the files somebody paid for:
         * it unlocks the download links and the order page without any login. It therefore has to
         * come from the cryptographic random source.
         *
         * uniqid() used to be the source here, but its value is mostly the current time - two
         * tokens created within the same millisecond share their first ten characters - and the
         * rest comes from a linear congruential generator. That is guessable for somebody who
         * knows roughly when an order was placed.
         *
         * 24 bytes give 48 hex characters, which still fits into the varchar(50) of the column.
         */
        $token = bin2hex(random_bytes(24));

        $query = $db->getQuery(true);
        $query->insert("#__eventgallery_order");
        $query->columns($db->quoteName(array('id', 'token')));
        $query->values(':id, :token')
            ->bind(':id', $uuid)
            ->bind(':token', $token);
        $db->setQuery($query);
        $db->execute();


        $user = \Svenbluege\Component\Eventgallery\Site\Library\Container::identity()->current();

        $data['id'] = $uuid;
        $data['token'] = $token;

        if (!$user->isGuest()) {
            $data['userid'] = $user->id();
        }

        // the language of the request: the order mails are written in it
        $data['language'] = \Svenbluege\Component\Eventgallery\Site\Library\Container::translator()->tag();

        /**
         * @var OrderTable $orderTable
         */
        $orderTable = $this->store($data, 'Order');
        /**
         * @var ImageLineitem $lineitem
         * @var ImageLineitemFactory $imageLineItemFactory
         */

        $imageLineItemFactory = ImageLineitemFactory::getInstance();

        foreach ($cart->getLineItems() as $lineitem) {
            $imageLineItemFactory->copyLineItem($orderTable->id, $lineitem);
        }

        /**
         * @var ServiceLineitem $lineitem
         * @var ServiceLineitemFactory $serviceLineItemFactory
         */
        $serviceLineItemFactory = ServiceLineitemFactory::getInstance();

        foreach ($cart->getServiceLineItems() as $lineitem) {
            $serviceLineItemFactory->copyLineItem($orderTable->id, $lineitem);
        }


        /**
         * @var OrderStatusFactory $orderstatusFactory
         */
        $orderstatusFactory = OrderStatusFactory::getInstance();

        /**
         * @var Order $order
         */
        $order = new Order($orderTable);
        $order->setOrderStatus($orderstatusFactory->getDefaultOrderStatus(OrderStatus::TYPE_ORDER));
        $order->setPaymentStatus($orderstatusFactory->getDefaultOrderStatus(OrderStatus::TYPE_PAYMENT));
        $order->setShippingStatus($orderstatusFactory->getDefaultOrderStatus(OrderStatus::TYPE_SHIPPING));
        $order->setDocumentNumber(Sequence::withRandomDigits(Sequence::generateNewId(), Main::getInstance()->getCart()->getOrderNumberRandomDigits()));

        return $order;
    }

    public function getOrdersByUserId($userid) {
        $db = $this->db;

        $query = $db->getQuery(true);
        $query->select('*');
        $query->from("#__eventgallery_order");
        $query->where("userid=:userid")
            ->bind(':userid', $userid);
        $query->order("created desc");

        $db->setQuery($query);
        $rows = $db->loadObjectList();
        $orders = array();
        foreach ($rows as $row) {
            array_push($orders, new Order($row));
        }

        return $orders;
    }

    /**
     * @param string $documentNo
     * @return Order
     */
    public function getOrdersByDocumentNumber($documentNo)
    {
        if ($documentNo<0) {
            return null;
        }

        $db = $this->db;

        $query = $db->getQuery(true);
        $query->select('*');
        $query->from("#__eventgallery_order");
        $query->where("documentno=:documentno")
            ->bind(':documentno', $documentNo);


        $db->setQuery($query);
        $row = $db->loadObject();

        if ($row == null) {
            return null;
        }

        $order = new Order($row);

        return $order;
    }

    /**
     * Returns the order oject for a given ID
     *
     * @param $id
     * @return Order
     */
    public function getOrderById($id) {

        $db = $this->db;
        $query = $db->getQuery(true);

        $query->select('o.*');
        $query->from('#__eventgallery_order as o');
        $query->where('o.id = :id')
            ->bind(':id', $id);
        $db->setQuery($query);

        $result = $db->loadObject();

        return $result == null ? null : new Order($result);
    }

    /**
     * @param $email
     * @return array
     */
    public function getOrdersByEmail($email) {
        $db = $this->db;
        $query = $db->getQuery(true);

        $query->select('o.id');
        $query->from('#__eventgallery_order as o');
        $query->where('o.email = :email')
            ->bind(':email', $email);
        $db->setQuery($query);

        $orderIds = $db->loadColumn(0);

        $orders = [];
        foreach($orderIds as $orderId) {
            array_push($orders, $this->getOrderById($orderId));
        }

        return $orders;

    }


}
