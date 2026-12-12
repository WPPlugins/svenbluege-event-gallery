<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library;
use Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface;
use Svenbluege\Component\Eventgallery\Administrator\Table\OrderTable;
use Svenbluege\Component\Eventgallery\Site\Library\Common\OrderLog;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\OrderStatusFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Port\LoggerInterface;

defined('ABSPATH') || exit;

/**
 * @property mixed cart
 */
class Order extends LineitemContainer
{

    protected $_lineitemstatus = Lineitem::TYPE_CART;
    /**
     * @var OrderTable
     */
    protected $_lineitemcontainer = NULL;
    /**
     * @var string
     */
    protected $_lineitemcontainer_table = "Order";

    protected $_orderstatus = NULL;
    protected $_shippingstatus = NULL;
    protected $_paymentstatus = NULL;

    public function __construct($object)
    {
        if (!is_object($object)) {
            throw new \InvalidArgumentException("Can't initialize Order Object because of missing Data Object.");
        }

        $this->_lineitemcontainer = $object;
        $this->_lineitemcontainer_id = $object->id;

        $this->_loadLineItems();
        $this->_loadServiceLineItems();

        parent::__construct();
    }

    /**
     * @param OrderStatus $orderStatus
     */
    public function setOrderStatus($orderStatus)
    {
        $this->changeStatus('orderstatusid', $orderStatus);
    }

    /**
     * Stores a new order, payment or shipping status - and with it everything a status change sets
     * off, see OrderService::afterStore().
     *
     * - A status the order has already is no change: nothing is stored. The automatic shipping of
     *   a paid order which the back end saved as shipped used to store the order a second time.
     * - When the store fails - it throws or the row is not written - this object gets the status
     *   it had back, so that a repeated call is a change again. For a failure before the write
     *   (the version conflict, a row not written) the object then says what the database says;
     *   for an exception after the write (a status hook of a method which throws, see
     *   OrderService::afterStore()) it stays behind the row. It does not take the row over in that
     *   case on purpose: after a version conflict that would give it the newer version, and a
     *   retry would overwrite the other change with its outdated data. A row which was not written is logged; before 6.6.0 that
     *   went by without a trace, and a payment return reported success for an unpaid order.
     * - After the store this object takes over the version and the statuses of the row. The store
     *   of a paid order may have shipped it in a store of its own (the automatic shipping works on
     *   an order object of its own), and this object used to keep the older version - its next
     *   write was refused as a version conflict - and to say "not shipped".
     *
     * @param string $column orderstatusid, paymentstatusid or shippingstatusid
     * @param OrderStatus|null $status
     */
    private function changeStatus(string $column, $status): void
    {
        if ($status == null) {
            return;
        }

        $newId = $status->getId();
        $previousId = $this->_lineitemcontainer->$column;

        if ($previousId !== null && (string)$previousId === (string)$newId) {
            return;
        }

        $this->_lineitemcontainer->$column = $newId;
        $this->forgetTheStatuses();

        try {
            $result = $this->_storeLineItemContainer();
        } catch (\Throwable $e) {
            $this->_lineitemcontainer->$column = $previousId;
            $this->forgetTheStatuses();
            throw $e;
        }

        if ($result === false) {
            $this->_lineitemcontainer->$column = $previousId;
            $this->forgetTheStatuses();
            OrderLog::add(OrderLog::describe($this) . ': the change of ' . $column . ' to ' . $newId . ' could not be written, the order is unchanged', LoggerInterface::ERROR);
            return;
        }

        $this->takeOverTheRow();
    }

    /**
     * Reads the version and the statuses of the row into this object.
     */
    private function takeOverTheRow(): void
    {
        $db = Container::get(DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->select($db->quoteName(['version', 'orderstatusid', 'paymentstatusid', 'shippingstatusid']))
            ->from($db->quoteName('#__eventgallery_order'))
            ->where($db->quoteName('id') . ' = :id')
            ->bind(':id', $this->_lineitemcontainer_id);
        $row = $db->setQuery($query)->loadObject();

        if ($row === null) {
            return;
        }

        foreach (['version', 'orderstatusid', 'paymentstatusid', 'shippingstatusid'] as $column) {
            $this->_lineitemcontainer->$column = $row->$column;
        }
        $this->forgetTheStatuses();
    }

    private function forgetTheStatuses(): void
    {
        $this->_orderstatus = null;
        $this->_paymentstatus = null;
        $this->_shippingstatus = null;
    }

    /**
     * @return OrderStatus
     */
    public function getOrderStatus() {
        if (null==$this->_orderstatus) {
            /**
             * @var OrderStatusFactory $orderstatusFactory
             */
            $orderstatusFactory = OrderStatusFactory::getInstance();
            $this->_orderstatus = $orderstatusFactory->getOrderStatusById($this->_lineitemcontainer->orderstatusid);
        }
        return $this->_orderstatus;
    }

    /**
     * @return OrderStatus
     */
    public function getPaymentStatus() {
        if (null == $this->_paymentstatus) {
            /**
             * @var OrderStatusFactory $orderstatusFactory
             */
            $orderstatusFactory = OrderStatusFactory::getInstance();
            $this->_paymentstatus = $orderstatusFactory->getOrderStatusById($this->_lineitemcontainer->paymentstatusid);
        }
        return $this->_paymentstatus;
    }

    /**
     * @param OrderStatus $paymentstatus
     */
    public function setPaymentStatus($paymentstatus) {
        $this->changeStatus('paymentstatusid', $paymentstatus);
    }

    /**
     * @return OrderStatus
     */
    public function getShippingStatus() {
        if (null==$this->_shippingstatus) {
            /**
             * @var OrderStatusFactory $orderstatusFactory
             */
            $orderstatusFactory = OrderStatusFactory::getInstance();
            $this->_shippingstatus = $orderstatusFactory->getOrderStatusById($this->_lineitemcontainer->shippingstatusid);
        }
        return $this->_shippingstatus;
    }

    /**
     * @param OrderStatus $shippingstatus
     */
    public function setShippingStatus($shippingstatus) {
        $this->changeStatus('shippingstatusid', $shippingstatus);
    }

    /**
     * returns a token which is necessary to perform downloads for this order
     *
     * @return string
     */
    public function getToken() {
        return $this->_lineitemcontainer->token;
    }

    /**
     * returns the version of this database entry
     *
     * @return int
     */
    public function getVersion() {
        return $this->_lineitemcontainer->version;
    }

    /**
     * returns the language as a String like de-DE, en-GB, en-US
     *
     * @return String
     */
    public function getLanguage() {
        return $this->_lineitemcontainer->language;
    }

    public function isNewsletterOptIn() {
        return $this->_lineitemcontainer->newsletter_optin == 1;
    }
}
