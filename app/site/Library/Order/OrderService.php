<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Order;

use Svenbluege\Component\Eventgallery\Site\Library\Common\OrderLog;
use Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Exception\TranslatedException;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\OrderStatusFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Manager\EmailTemplateManager;
use Svenbluege\Component\Eventgallery\Site\Library\Manager\OrderManager;
use Svenbluege\Component\Eventgallery\Site\Library\Order;
use Svenbluege\Component\Eventgallery\Site\Library\Port\LoggerInterface;

defined('ABSPATH') || exit;

/**
 * The order state machine: what a store of an order checks before the row is written and what a
 * change of its statuses sets off afterwards - the version check, the status hooks of the
 * methods, the paid, confirmation and shipped mails, the automatic shipping
 * (documentation_internal/architecture/order-state-machine.md).
 *
 * It works on two rows: the row as it was read before the store (null when the order was not
 * read first - a new order), and the row which is written. How the row is written is the
 * platform's (the table of Joomla, the records adapter of another platform); the platform calls
 * checkVersion() before and afterStore() after the write.
 *
 * Who is told about a failure is an answer of the service, an OrderNotice; the platform shows it
 * to that person when they are the one who made the request, and drops it otherwise.
 */
final class OrderService
{
    /**
     * The two statuses the state machine knows by their ids, the rows self::PAYMENT_PAID
     * and self::SHIPPING_SHIPPED name. Written out here, so that the service loads
     * without the classes of the database objects.
     */
    public const PAYMENT_PAID = 9;
    public const SHIPPING_SHIPPED = 7;

    /**
     * The version check. When the row read before has a higher version than the one being
     * stored, somebody else stored in between: the store is refused (database version first,
     * then the version of the caller), nothing is written. Otherwise the version goes up by one.
     * A row which was not read first is not checked and keeps its version.
     *
     * @param object|null $before the row as it was read, null when it was not
     * @param object      $row    the row about to be written; its version is counted up
     *
     * @throws TranslatedException COM_EVENTGALLERY_ORDER_SAVE_FAILED_VERSIONCONFLICT
     */
    public function checkVersion(?object $before, object $row): void
    {
        if ($before === null) {
            return;
        }

        if ($before->version > $row->version) {
            throw new TranslatedException('COM_EVENTGALLERY_ORDER_SAVE_FAILED_VERSIONCONFLICT', 0, (int) $before->version, (int) $row->version);
        }

        $row->version++;
    }

    /**
     * What a change of the statuses sets off once the row is written: the status hooks of the
     * methods, the paid or confirmation mail, the automatic shipping and the shipped mail.
     *
     * The row is written at this point, so nothing here may undo that for the caller: a mail which
     * cannot be sent and an automatic shipping which fails are logged (OrderLog), and the rest
     * carries on. Whom the failure is told is handed to $tell the moment it happens - so that the
     * notices of the nested store of the automatic shipping come between those of this store, as
     * they happen.
     *
     * @param object|null                 $before  the row as it was read, null when it was not
     * @param object                      $written the row as it was written
     * @param callable(OrderNotice): void $tell    shows a notice to whoever it is for
     */
    public function afterStore(?object $before, object $written, callable $tell): void
    {
        // the order as it was written: the hooks see the row, not the object of the caller
        $order = self::orders()->getOrderById($written->id);

        if ($order == null) {
            return;
        }

        if ($before === null) {
            return;
        }

        $config = Container::get(Main::class);

        // trigger the method functions if a status changed
        if ($before->paymentstatusid != $written->paymentstatusid) {
            if (null != $order->getPaymentMethod()) {
                $order->getPaymentMethod()->onPaymentStatusChange($order);
            }
            if (null != $order->getShippingMethod()) {
                $order->getShippingMethod()->onPaymentStatusChange($order);
            }
            if (null != $order->getSurcharge()) {
                $order->getSurcharge()->onPaymentStatusChange($order);
            }
        }

        if ($before->shippingstatusid != $written->shippingstatusid) {
            if (null != $order->getPaymentMethod()) {
                $order->getPaymentMethod()->onShippingStatusChange($order);
            }
            if (null != $order->getShippingMethod()) {
                $order->getShippingMethod()->onShippingStatusChange($order);
            }
            if (null != $order->getSurcharge()) {
                $order->getSurcharge()->onShippingStatusChange($order);
            }
        }

        if ($before->orderstatusid != $written->orderstatusid) {
            if (null != $order->getPaymentMethod()) {
                $order->getPaymentMethod()->onOrderStatusChange($order);
            }
            if (null != $order->getShippingMethod()) {
                $order->getShippingMethod()->onOrderStatusChange($order);
            }
            if (null != $order->getSurcharge()) {
                $order->getSurcharge()->onOrderStatusChange($order);
            }
        }

        $paymentMethod = $order->getPaymentMethod();
        $shippingMethod = $order->getShippingMethod();

        // trigger things if the payment status changed to paid
        if (
            $paymentMethod != null
            && $before->paymentstatusid != $written->paymentstatusid
            && $written->paymentstatusid == self::PAYMENT_PAID
        ) {

            if ($order->isFree()) {
                // A free order gets its order confirmation now, whatever the payment method says:
                // the checkout does not send it at the submit (see
                // CheckoutController::createOrder()), so that it shows the order paid and with
                // its downloads, and there is no paid mail about paying nothing.
                $this->sendMail('new_order', $order, $config->getCheckout()->doShowVat(), $tell);
            } elseif ($paymentMethod->sendMailOnPaymentStatusChange($order)) {
                // A payment method which holds the confirmation back until the payment is complete
                // gets it now, otherwise the paid mail - if the method sends mails.
                if ((bool)$paymentMethod->doSendOrderConfirmationMailOnlyOnPaymentComplete()) {
                    $this->sendMail('new_order', $order, $config->getCheckout()->doShowVat(), $tell);
                } else {
                    if ($paymentMethod->doSendMail()) {
                        $this->sendMail('paid_order', $order, $config->getCheckout()->doShowVat(), $tell);
                    }
                }
            }

            // set shipping status
            /**
             * @var OrderStatusFactory $orderStatusFactory
             */
            $orderStatusFactory = Container::get(OrderStatusFactory::class);
            if ($shippingMethod != null && $shippingMethod->isAutomaticallyShippableIfPaid($order)) {
                try {
                    $order->setShippingStatus($orderStatusFactory->getOrderStatusById(self::SHIPPING_SHIPPED));
                } catch (\Throwable $e) {
                    $this->reportAFailedAutomaticShipping($written->id, $order, $e, $tell);
                }
            }
        }

        // trigger email if the order status changed to send.
        if (
            $shippingMethod != null
            && $shippingMethod->sendMailOnShippingStatusChange($order)
            && $before->shippingstatusid != $written->shippingstatusid
            && $written->shippingstatusid == self::SHIPPING_SHIPPED
        ) {

            if ($shippingMethod->doSendMail()) {
                $this->sendMail('shipped_order', $order, $config->getCheckout()->doShowVat(), $tell);
            }
        }
    }

    /**
     * The automatic shipping is a store of its own, and it can fail in two places: before its row
     * is written (a version conflict - somebody changed the order meanwhile), which leaves the order
     * paid but not shipped; or after it, in what the shipped order sets off (a status hook of a
     * method), which leaves it shipped, perhaps without the shipped mail. The row tells which.
     *
     * @param mixed $id    the id of the order, as the row has it
     * @param Order $order
     */
    private function reportAFailedAutomaticShipping($id, $order, \Throwable $e, callable $tell): void
    {
        $shippingStatus = null;
        try {
            $reloaded = self::orders()->getOrderById($id);
            $shippingStatus = $reloaded === null ? null : $reloaded->getShippingStatus();
        } catch (\Throwable $ignored) {
        }

        $translator = Container::translator();
        if ($shippingStatus !== null && (string)$shippingStatus->getId() === (string)self::SHIPPING_SHIPPED) {
            OrderLog::add(OrderLog::describe($order) . ': the automatic shipping set the order to shipped, but what follows failed, the shipped mail may be missing: ' . $e->getMessage(), LoggerInterface::ERROR);
            $tell(new OrderNotice(OrderNotice::ADMIN, $translator->t('COM_EVENTGALLERY_ORDER_AUTOMATIC_SHIPPING_INCOMPLETE', $order->getDocumentNumber(), $e->getMessage())));
        } else {
            OrderLog::add(OrderLog::describe($order) . ': the automatic shipping failed, the order is not shipped: ' . $e->getMessage(), LoggerInterface::ERROR);
            $tell(new OrderNotice(OrderNotice::ADMIN, $translator->t('COM_EVENTGALLERY_ORDER_AUTOMATIC_SHIPPING_FAILED', $order->getDocumentNumber(), $e->getMessage())));
        }
    }

    /**
     * Sends an order mail. It never throws; a failure is in the order log already and is told the
     * admin. A failed order confirmation is also told the buyer - on the site that is the return
     * from Stripe or PayPal Checkout, for a method which sends the confirmation once the payment is
     * complete -, who is asked to note the order number, as the checkout does (never with the
     * reason).
     *
     * @param string $mailtype
     * @param Order  $order
     * @param bool   $show_vat
     */
    private function sendMail($mailtype, $order, $show_vat, callable $tell): void
    {
        /**
         * @var EmailTemplateManager $emailtemplateMgr
         */
        $emailtemplateMgr = Container::get(EmailTemplateManager::class);

        $result = $emailtemplateMgr->sendOrderMail($mailtype, $order, (bool)$show_vat);

        if ($result !== true) {
            $translator = Container::translator();
            $tell(new OrderNotice(OrderNotice::ADMIN, $translator->t(
                'COM_EVENTGALLERY_ORDER_MAIL_FAILED',
                $order->getDocumentNumber(),
                $translator->t($emailtemplateMgr->getEmailtemplateKeyDisplayName($mailtype)),
                $result
            )));

            if ($mailtype === 'new_order') {
                $tell(new OrderNotice(OrderNotice::BUYER, $translator->t('COM_EVENTGALLERY_CART_CHECKOUT_ORDER_MAIL_FAILED', $order->getDocumentNumber())));
            }
        }
    }

    /**
     * The services are asked from the container by their names, not by getInstance(): the
     * service then loads without the classes of the database objects, and a test hands it its own.
     */
    private static function orders(): OrderManager
    {
        return Container::get(OrderManager::class);
    }
}
