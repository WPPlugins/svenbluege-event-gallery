<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Checkout;

use Svenbluege\Component\Eventgallery\Site\Library\Common\Money;
use Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\OrderStatusFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\Route;
use Svenbluege\Component\Eventgallery\Site\Library\Manager\CartManager;
use Svenbluege\Component\Eventgallery\Site\Library\Manager\EmailTemplateManager;
use Svenbluege\Component\Eventgallery\Site\Library\Manager\OrderManager;
use Svenbluege\Component\Eventgallery\Site\Library\Manager\PromotionManager;
use Svenbluege\Component\Eventgallery\Site\Library\Order\OrderService;
use Svenbluege\Component\Eventgallery\Site\Library\Page\Redirect;

defined('ABSPATH') || exit;

/**
 * The submit of an order, *Create Order Now* of the review page: the cart of the visitor becomes
 * an order, or the buyer is sent back with a note (concepts/cart-and-checkout.md, "The review
 * page"; architecture/order-state-machine.md for what the order sets off).
 *
 * The shell checks the form token of its platform first and hands in the fields of the request;
 * the answer (SubmitAnswer) says where the buyer goes and what he is told, and the shell applies
 * it. The services come from the container by their names, so that the class loads without the
 * database objects.
 */
final class OrderSubmit
{

    /**
     * Makes the order of the cart, in this order of the rules; nothing is written before the
     * promotions are reserved.
     *
     * @param array $posted the fields of the request as the platform cleaned them:
     *                      `continue` (the button; without it the buyer goes to the change page),
     *                      `newsletter_optin`, `tac` (the consent to the terms) and
     *                      `reviewed_total` (the total the review page showed)
     */
    public function submit(array $posted): SubmitAnswer
    {
        $config = Container::get(Main::class);

        /** @var CartManager $cartMgr */
        $cartMgr = Container::get(CartManager::class);
        $cart = $cartMgr->getCart();
        // what the review page showed, if it did not say it itself - see below
        $storedTotal = $cart->getTotal()->getAmount();
        $cartMgr->calculateCart();
        $cart = $cartMgr->getCart();

        $cart->setNewsletterOptIn(self::flag($posted, 'newsletter_optin'));

        // switch to the change page.
        if (self::text($posted, 'continue') == null) {
            return SubmitAnswer::sent(Redirect::to(Route::createCheckoutRoute('change')));
        }

        // if the cart is empty
        if ($cart->getLineItemsCount() == 0) {
            return SubmitAnswer::sent(Redirect::to(Route::createCartRoute()));
        }

        /*
         * The review page asks for the consent to the terms when the option says so. Its checkbox
         * is required in the markup, but a browser without the check - scripts off, an old
         * override of the review page, a request made by hand - sent the order without it, and
         * until 7.0.0 nothing read the field: an order was created without the consent the site
         * owner asked for. Refused before anything is written; the buyer is back on the review
         * page with a sentence.
         */
        if ($config->getCheckout()->doUseTermsAndConditionsCheckbox() && !self::flag($posted, 'tac')) {
            return SubmitAnswer::refused(Redirect::to(Route::createCheckoutRoute()), SubmitAnswer::TERMS, 'COM_EVENTGALLERY_CART_CHECKOUT_TERMCONDITIONS_REQUIRED', SubmitAnswer::WARNING);
        }

        /*
         * The calculation above drops a method which is not eligible any more - one which was
         * unpublished or deleted while the buyer was on the review page. Without a shipping and a
         * payment method there is no order to make: the buyer picks them again on the change page.
         * Checked before anything is written; an order without a shipping method used to be
         * written, and the submit then failed on it.
         */
        if ($cart->getShippingMethodServiceLineItem() == null || $cart->getPaymentMethodServiceLineItem() == null) {
            return SubmitAnswer::refused(
                Redirect::to(Route::createCheckoutRoute('change')),
                SubmitAnswer::METHOD,
                $cart->getShippingMethodServiceLineItem() == null
                    ? 'COM_EVENTGALLERY_CART_CHECKOUT_FORM_SHIPPINGMETHOD_INVALID'
                    : 'COM_EVENTGALLERY_CART_CHECKOUT_FORM_PAYMENTMETHOD_INVALID',
                SubmitAnswer::WARNING
            );
        }

        /*
         * The buyer orders at the total the review page showed, or not at all. The cart is
         * calculated again above - a promotion can expire or run out, a price can change while
         * the review page is open, the cart can change in another tab - and if its total is not
         * the one the buyer confirmed, the review page is shown again with the new total.
         *
         * The review page sends the total it showed (reviewed_total). An override of the review
         * page without that field is compared with the total the cart had stored before this
         * calculation, which is what the review page shows.
         */
        $reviewedTotal = (string) self::text($posted, 'reviewed_total');
        $shownTotal = is_numeric($reviewedTotal) ? (float)$reviewedTotal : (float)$storedTotal;
        $currentTotal = $cart->getTotal();

        if (round($shownTotal, 2) != round($currentTotal->getAmount(), 2)) {
            return SubmitAnswer::refused(
                Redirect::to(Route::createCheckoutRoute()),
                SubmitAnswer::TOTAL,
                'COM_EVENTGALLERY_CART_CHECKOUT_TOTAL_CHANGED',
                SubmitAnswer::WARNING,
                [(string)new Money($shownTotal, $currentTotal->getCurrency()), (string)$currentTotal]
            );
        }

        if (!$cart->getPaymentMethod()->verfiyPaymentMethodServiceLineItem($cart)) {
            return SubmitAnswer::refused(Redirect::to(Route::createCheckoutRoute()), SubmitAnswer::VERIFICATION, 'COM_EVENTGALLERY_PAYMENT_VERIFICATION_FAILED', SubmitAnswer::ERROR);
        }

        /*
         * The redemptions are consumed here, before the order is written. A voucher can run out
         * while the customer is filling in the address form, and of two customers taking the last
         * redemption at the same time only one may have it.
         *
         * Refused here it costs nothing: no order exists yet, the reservations of the other
         * promotions were already given back, and recalculating drops the promotion by itself
         * because its counter is now at the limit. A code stays on the cart and is listed with
         * its reason.
         *
         * @var PromotionManager $promotionMgr
         */
        $promotionMgr = Container::get(PromotionManager::class);
        $exhausted = $promotionMgr->reservePromotions($cart);

        if ($exhausted != null) {
            $cartMgr->calculateCart();

            return SubmitAnswer::refused(
                Redirect::to(Route::createCheckoutRoute()),
                SubmitAnswer::EXHAUSTED,
                'COM_EVENTGALLERY_PROMOTION_EXHAUSTED_AT_CHECKOUT',
                SubmitAnswer::WARNING,
                [(string)$exhausted->getDisplayName()]
            );
        }

        /*
         * Everything below decides on the order as it was stored. The order createOrder() hands
         * back carries the totals of the cart in memory, which are PHP floats: three images at
         * 1.10 and a discount of 3.30 leave 4.4e-16 there, while the order row holds 0.00. On
         * that total a free order was not set to paid, and its confirmation offered to pay.
         *
         * @var OrderManager $orderMgr
         */
        $orderMgr = Container::get(OrderManager::class);
        $order = $orderMgr->createOrder($cart);
        $order = $orderMgr->getOrderById($order->getId());

        /*
         * The order confirmation goes out now, unless the payment method holds it back until the
         * payment is complete, or the order is free: a free order is paid right below, and gets
         * its confirmation with that (OrderService::afterStore()), showing it paid and with its
         * downloads. The same rule for both is in OrderTable.
         *
         * The order is written and the cart is closed at this point, so a mail which cannot go
         * out must not stop the rest: the methods learn about the submit, a free order becomes
         * paid and the buyer goes on to pay. sendOrderMail() never throws; the reason is in the
         * order log, the buyer only learns to keep the order number.
         */
        $mailFailed = false;
        $holdsConfirmation = (bool)$order->getPaymentMethod()->doSendOrderConfirmationMailOnlyOnPaymentComplete();
        if (!$order->isFree() && !$holdsConfirmation) {
            /** @var EmailTemplateManager $emailtemplateMgr */
            $emailtemplateMgr = Container::get(EmailTemplateManager::class);
            $mailFailed = $emailtemplateMgr->sendOrderMail('new_order', $order, (bool)$config->getCheckout()->doShowVat()) !== true;
        }

        $orderMgr->processOnOrderSubmit($order);

        if ($order->isFree()) {
            /** @var OrderStatusFactory $orderstatusFactory */
            $orderstatusFactory = Container::get(OrderStatusFactory::class);
            $order->setPaymentStatus($orderstatusFactory->getOrderStatusById(OrderService::PAYMENT_PAID));
        }

        if ($order->getPaymentMethod()->doRedirectToPaymentProvider() && !$order->isFree()) {
            $answer = SubmitAnswer::placed(Redirect::toUrl((string)$order->getPaymentMethod()->getRedirectToPaymentProviderUrl($order)));
        } else {
            $answer = SubmitAnswer::placed(Redirect::to(Route::createCheckoutRoute('confirm')));
        }

        if ($mailFailed) {
            $answer = $answer->withNote(SubmitAnswer::MAIL_FAILED, 'COM_EVENTGALLERY_CART_CHECKOUT_ORDER_MAIL_FAILED', SubmitAnswer::WARNING, [(string)$order->getDocumentNumber()]);
        }

        return $answer;
    }

    /** A field of the request as text, null where it sent none. */
    private static function text(array $posted, string $name): ?string
    {
        if (!isset($posted[$name]) || is_array($posted[$name])) {
            return null;
        }

        return (string)$posted[$name];
    }

    /** A field of the request as a yes or no; no where it sent none. */
    private static function flag(array $posted, string $name): bool
    {
        return isset($posted[$name]) && !is_array($posted[$name]) && (bool)$posted[$name];
    }
}
