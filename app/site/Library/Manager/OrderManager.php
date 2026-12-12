<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Manager;
use Svenbluege\Component\Eventgallery\Site\Library\Cart;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\OrderFactory;
use Svenbluege\Component\Eventgallery\Site\Library\LineitemContainer;
use Svenbluege\Component\Eventgallery\Site\Library\Order;

defined('ABSPATH') || exit;

class OrderManager extends AbstractManager
{

    function __construct()
    {

    }

    /**
     * creates a order from a cart
     *
     * @param Cart $cart
     *
     * @return Order
     */
    public function createOrder($cart)
    {

        /**
         * @var PromotionManager $promotionMgr
         */
        $promotionMgr = PromotionManager::getInstance();

        /**
         * @var OrderFactory $orderFactory
         */
        $orderFactory = OrderFactory::getInstance();

        try {
            $order = $orderFactory->createOrder($cart);
        } catch (\Exception $e) {
            // The redemptions were consumed before this call, see
            // PromotionManager::reservePromotions. Without an order they have to
            // go back, otherwise a failed checkout eats a voucher.
            $promotionMgr->releasePromotions($cart);

            throw $e;
        }

        // The counters are already consumed, this only records it against the
        // order that now exists.
        $promotionMgr->logPromotionRedemptions($order);

        // put the cart in the cart history

        $cart->setStatus(Cart::STATUS_HISTORY);

        return $order;
    }

    /**
     * @param LineitemContainer $lineitemcontainer
     */
    public function processOnOrderSubmit($lineitemcontainer) {

        $lineitemcontainer->getShippingMethod()->processOnOrderSubmit($lineitemcontainer);
        $lineitemcontainer->getPaymentMethod()->processOnOrderSubmit($lineitemcontainer);
        if ($lineitemcontainer->getSurcharge()) {
            $lineitemcontainer->getSurcharge()->processOnOrderSubmit($lineitemcontainer);
        }

        foreach ($lineitemcontainer->getPromotions() as $promotion) {
            $promotion->processOnOrderSubmit($lineitemcontainer);
        }

    }

    public function getOrders() {
        // a user's orders are under his id, a guest's under the owner of his cart. A guest who
        // never had a cart has no orders: the look - the confirmation page - makes no owner and
        // sends no cookie.
        $user = \Svenbluege\Component\Eventgallery\Site\Library\Container::identity()->current();
        if ($user->isGuest()) {
            $user_id = \Svenbluege\Component\Eventgallery\Site\Library\Container::visitorState()->knownCartOwner();
            if ($user_id === null) {
                return [];
            }
        } else {
            $user_id = $user->id();
        }

        /**
         * @var OrderFactory $orderFactory
         */
        $orderFactory = OrderFactory::getInstance();
        $orders = $orderFactory->getOrdersByUserId($user_id);

        return $orders;

    }

    /**
     * @param string $documentNo
     * @return Order|null
     */
    public function getOrderByDocumentNo($documentNo) {
        /**
         * @var OrderFactory $orderFactory
         */
        $orderFactory = OrderFactory::getInstance();
        $order = $orderFactory->getOrdersByDocumentNumber($documentNo);
        return $order;
    }

    /**
     * Returns the order oject for a given ID
     *
     * @param $id
     * @return Order
     */
    public function getOrderById($id) {
        /**
         * @var OrderFactory $orderFactory
         */
        $orderFactory = OrderFactory::getInstance();
        $order = $orderFactory->getOrderById($id);
        return $order;
    }


}
