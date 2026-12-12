<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Methods;
use ReflectionClass;
use SimpleXMLElement;
use Svenbluege\Component\Eventgallery\Site\Library\Checkout\SubmitAnswer;
use Svenbluege\Component\Eventgallery\Site\Library\Common\Quoted;
use Svenbluege\Component\Eventgallery\Site\Library\Enum\BasketType;
use Svenbluege\Component\Eventgallery\Site\Library\Enum\SupportsDigital;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\Route;
use Svenbluege\Component\Eventgallery\Site\Library\LineitemContainer;
use Svenbluege\Component\Eventgallery\Site\Library\Page\Redirect;
use Svenbluege\Component\Eventgallery\Site\Library\ServiceLineitem;

defined('ABSPATH') || exit;

abstract class PaymentMethod extends AbstractMethod
{

    protected $_methodtable = 'Paymentmethod';

    /** The notes of a return from the provider, as words: the payment is complete. */
    public const PAID = 'paid';
    /** The payment was not completed; the order waits for it. */
    public const PAYMENT_FAILED = 'payfailed';

    /**
     * The context of Helper\AttemptLimit for the returns which name no order of the shop, one for
     * every method: a bot gets no budget per method (COM_EVENTGALLERY_MAX_PAYMENT_ATTEMPTS_PER_HOUR).
     */
    protected const ATTEMPT_CONTEXT = 'payment';

    /** The word of a note => the key of its sentence and its kind. */
    private const NOTES = [
        self::PAID => ['COM_EVENTGALLERY_CHECKOUT_PAYMENT_SUCCESS', SubmitAnswer::MESSAGE],
        self::PAYMENT_FAILED => ['COM_EVENTGALLERY_CHECKOUT_PAYMENT_FAILED', SubmitAnswer::ERROR],
    ];

    /**
     * Returns if this method can be used with the current cart.
     *
     * @param LineitemContainer $cart
     *
     * @return bool
     */
    public function isEligible($cart)
    {
       $type = $cart->getType();
       $supportDigital = $this->isDoSupportDigital();


       if ($type == BasketType::TYPE_DIGITAL
           && ($supportDigital == SupportsDigital::SUPPORTS_DIGITAL_YES
           || $supportDigital == SupportsDigital::SUPPORTS_DIGITAL_ONLY)) {
           return true;
       }

       if ($type == BasketType::TYPE_PHYSICAL
           && ($supportDigital == SupportsDigital::SUPPORTS_DIGITAL_NO
               || $supportDigital == SupportsDigital::SUPPORTS_DIGITAL_YES)) {
           return true;
       }

       if ($type == BasketType::TYPE_MIXED
           && $supportDigital == SupportsDigital::SUPPORTS_DIGITAL_YES) {
           return true;
       }

       return false;

    }

    /**
     * @see SupportsDigital
     * @return int
     */
    public function isDoSupportDigital() {
        return $this->_object->supportsdigital;
    }

    public function getTypeCode() {
        return ServiceLineitem::TYPE_PAYMENTMETHOD;
    }

    public function doSendMail() {
        return $this->_object->sendmail == 1;
    }

    /**
     * @param $lineitemcontainer LineitemContainer
     * @param $input JInput
     *
     */
    public function processOnPaymentSave($lineitemcontainer, $input) {

    }

    /**
     * Makes sure the payment method is valid while creating the order.
     *
     * @param $lineitemcontainer LineitemContainer
     */
    public function verfiyPaymentMethodServiceLineItem($lineitemcontainer) {
        return true;
    }

    /**
     * @param $lineitemcontainer LineitemContainer
     * @return string
     */

    public function getPaymentPageContentHead($lineitemcontainer) {
        return $this->getDisplayName();
    }

    /**
     * @param $lineitemcontainer LineitemContainer
     * @return string
     */
    public function getPaymentPageContentBody($lineitemcontainer) {
        return $this->getDescription();
    }

    /**
     * Defines if the payment method would like to send a mail if the payment status has changed.
     * This is nothing, the user can change. This is only for this shipping method.
     *
     * @param $lineitemcontainer LineitemContainer
     * @return bool
     */
    public function sendMailOnPaymentStatusChange($lineitemcontainer) {
        if ($lineitemcontainer->getTotal()->getAmount() == 0) {
            return false;
        }
        return true;
    }

    /**
     * Sometimes people want to send order confirmation mails only if the payment is complete. This method will state
     * if we can send an order confirmation mail while creating the order or not.
     *
     * @return boolean
     */
    public function doSendOrderConfirmationMailOnlyOnPaymentComplete() {
        return false;
    }

    public function doRedirectToPaymentProvider() {
        return false;
    }

    public function getRedirectToPaymentProviderUrl($lineitemcontainer) {
        return null;
    }

    /**
     * What arrives from outside for this method: the provider sends the buyer back, or calls the
     * site. The address is returnAddress(); the shell of the platform hands the request here
     * (Joomla: the task processPayment of the checkout).
     *
     * @return SubmitAnswer|null where the buyer goes next and what he is told there
     *                           (toConfirmation(), toProvider()); null when the method answered
     *                           the request itself, or when there is nothing to answer
     */
    public function onIncomingExternalRequest() {
        return null;
    }

    /**
     * The address the provider sends the buyer back to, or calls: the task processPayment of the
     * checkout with the id of this method and the query, absolute, plain, with the protocol of
     * the option for incoming requests.
     *
     * @param array<string, string> $query the parameters of the method (orderid, ...), by name
     */
    protected function returnAddress(array $query = []): string
    {
        $address = Route::createCheckoutRoute('processPayment') . '&paymentmethodid=' . rawurlencode((string) $this->getId());
        foreach ($query as $name => $value) {
            $address .= '&' . $name . '=' . rawurlencode((string) $value);
        }

        return $this->siteUrl($address, true);
    }

    /** A step of the checkout (confirm, ...) for the provider: absolute, plain, with the protocol of the option. */
    protected function checkoutUrl(?string $task = null): string
    {
        return $this->siteUrl(Route::createCheckoutRoute($task), true);
    }

    /**
     * The answer of a return: the buyer goes to the confirmation of his order and is told the
     * note - or nothing, for a return which changed nothing (an order which is paid already).
     *
     * @param string|null $note self::PAID, self::PAYMENT_FAILED or null
     */
    protected function toConfirmation(?string $note = null): SubmitAnswer
    {
        $answer = SubmitAnswer::sent(Redirect::to(Route::createCheckoutRoute('confirm')));
        if ($note === null) {
            return $answer;
        }
        if (!isset(self::NOTES[$note])) {
            throw new \InvalidArgumentException('A return of a payment has no note ' . json_encode($note, Quoted::FLAGS) . '.');
        }
        [$key, $kind] = self::NOTES[$note];

        return $answer->withNote($note, $key, $kind);
    }

    /** The answer of a request which starts a payment: the buyer goes to the provider. */
    protected function toProvider(string $url): SubmitAnswer
    {
        return SubmitAnswer::sent(Redirect::toUrl($url));
    }


}
