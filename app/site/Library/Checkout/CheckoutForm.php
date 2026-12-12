<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Checkout;

use Svenbluege\Eventgallery\Vendor\Joomla\Registry\Registry;
use Svenbluege\Component\Eventgallery\Site\Library\Address;
use Svenbluege\Component\Eventgallery\Site\Library\Cart;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\AddressFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\PaymentMethodFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\ShippingMethodFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\FieldError;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\FormErrors;
use Svenbluege\Component\Eventgallery\Site\Library\Manager\CartManager;
use Svenbluege\Component\Eventgallery\Site\Library\Port\MemberAddressesInterface;

defined('ABSPATH') || exit;

/**
 * Saving the change page of the checkout: the shipping and the payment method, the data of the
 * buyer and the addresses, taken from what the page posted and stored on the cart, and the
 * address a member keeps with his account (concepts/cart-and-checkout.md, "Saving").
 *
 * The forms come from the source the shell hands in - Joomla's Form on Joomla, the engine on
 * WordPress (architecture/form-engine.md) - and the address of a member from the port of the
 * platform. `$posted` is the body of the request as the platform cleans it; on Joomla the input,
 * which takes markup out of every value.
 */
final class CheckoutForm
{
    /** @var CheckoutForms */
    private $forms;

    /** @var MemberAddressesInterface|null null: the port of the container */
    private $member;

    public function __construct(?CheckoutForms $forms = null, ?MemberAddressesInterface $member = null)
    {
        $this->forms = $forms ?? new CheckoutForms();
        $this->member = $member;
    }

    /**
     * Saves the change page: the methods, then the buyer and - unless the shipping method needs
     * no address - the addresses, and calculates the cart.
     *
     * @param mixed $methodInput what the payment method reads its own fields from
     *                           (processOnPaymentSave()); on Joomla the input of the request, by
     *                           default the post as a Registry
     *
     * @return FieldError[] what is wrong, each named by its field (`shippingid` and `paymentid`
     *                      for the methods); empty when everything was stored
     */
    public function save(array $posted, Cart $cart, $methodInput = null): array
    {
        $errors = array_merge(
            $this->updateShippingMethod($posted, $cart),
            $this->updatePaymentMethod($posted, $cart, $methodInput)
        );

        // a shipping method which needs no address skips the address forms; the name, the phone
        // and the message are still the buyer's
        $skipAddressForms = $cart->getShippingMethod() != null && !$cart->getShippingMethod()->needsAddressData();
        $errors = array_merge($errors, $this->updateAddresses($posted, $cart, $skipAddressForms));

        CartManager::getInstance()->calculateCart();

        return $errors;
    }

    /**
     * The shipping method the buyer chose, else the default one; one which cannot ship the cart
     * is replaced by the default one, and a cart which keeps no method is an error.
     *
     * @return FieldError[]
     */
    public function updateShippingMethod(array $posted, Cart $cart): array
    {
        $shippingmethodid = self::text($posted, 'shippingid');

        if ($shippingmethodid != null || $cart->getShippingMethodServiceLineItem() == null) {
            /** @var ShippingMethodFactory $shippingMethodFactory */
            $shippingMethodFactory = ShippingMethodFactory::getInstance();
            $method = $shippingMethodFactory->getMethodById($shippingmethodid, true);
            if ($method == null || $method->isEligible($cart) == false) {
                $defaultMethod = $shippingMethodFactory->getDefaultMethod();
                $method = $defaultMethod != null && $defaultMethod->isEligible($cart) ? $defaultMethod : null;
            }
            $cart->setShippingMethod($method);
        }

        if ($cart->getShippingMethodServiceLineItem() == null) {
            return [new FieldError('shippingid', Container::translator()->t('COM_EVENTGALLERY_CART_CHECKOUT_FORM_SHIPPINGMETHOD_INVALID'))];
        }

        return [];
    }

    /**
     * The payment method the buyer chose, else the default one, as for the shipping; the method
     * then reads what it asked the buyer for (processOnPaymentSave()).
     *
     * @return FieldError[]
     */
    public function updatePaymentMethod(array $posted, Cart $cart, $methodInput = null): array
    {
        $paymentmethodid = self::text($posted, 'paymentid');

        if ($paymentmethodid != null || $cart->getPaymentMethod() == null) {
            /** @var PaymentMethodFactory $paymentMethodFactory */
            $paymentMethodFactory = PaymentMethodFactory::getInstance();
            $method = $paymentMethodFactory->getMethodById($paymentmethodid, true);
            if ($method == null || $method->isEligible($cart) == false) {
                $defaultMethod = $paymentMethodFactory->getDefaultMethod();
                $method = $defaultMethod != null && $defaultMethod->isEligible($cart) ? $defaultMethod : null;
            }

            $cart->setPaymentMethod($method);
            if ($method != null) {
                $method->processOnPaymentSave($cart, $methodInput ?? new Registry($posted));
            }
        }

        if ($cart->getPaymentMethodServiceLineItem() == null) {
            return [new FieldError('paymentid', Container::translator()->t('COM_EVENTGALLERY_CART_CHECKOUT_FORM_PAYMENTMETHOD_INVALID'))];
        }

        return [];
    }

    /**
     * Fills the cart of a member from the address he keeps with his account (option *Use address
     * data from user*): the name, email and phone when the cart has no email yet, the billing and
     * the shipping address when the cart has none. A kept address becomes a new address of the
     * cart, never the stored one; a shipping address which was the billing address is the
     * billing address of the cart again. Nothing for a guest, and nothing for a cart which has
     * the email of another person: the account fills only a cart of its own.
     */
    public function setAddressFromUser(Cart $cart, bool $skipAddressForms = false): void
    {
        $member = $this->member();
        $basic = $member->address(MemberAddressesInterface::BASIC);
        if ($basic === null) {
            return;
        }
        $email = (string) $cart->getEMail();
        if ($email !== '' && strcasecmp($email, (string) ($basic['email'] ?? '')) !== 0) {
            return;
        }

        if ($cart->getEMail() == null) {
            $cart->setFirstname($basic['firstname'] ?? null);
            $cart->setLastname($basic['lastname'] ?? null);
            $cart->setEMail($basic['email'] ?? null);
            $cart->setPhone($basic['phone'] ?? null);
        }
        if ($skipAddressForms) {
            return;
        }

        /** @var AddressFactory $addressFactory */
        $addressFactory = AddressFactory::getInstance();
        $billingAddressID = null;

        if ($cart->getBillingAddress() == null) {
            $data = $member->address(MemberAddressesInterface::BILLING);
            if ($data !== null) {
                if (isset($data['id'])) {
                    $billingAddressID = $data['id'];
                }
                // a new address: the id of the kept one would make the cart share its row
                unset($data['id']);
                $cart->setBillingAddress($addressFactory->createStaticAddress($data, 'billing_'));
            }
        }

        if ($cart->getShippingAddress() == null) {
            $data = $member->address(MemberAddressesInterface::SHIPPING);
            if ($data !== null) {
                if (!isset($data['id']) || $billingAddressID != $data['id']) {
                    unset($data['id']);
                    $cart->setShippingAddress($addressFactory->createStaticAddress($data, 'shipping_'));
                } else {
                    $cart->setShippingAddress($cart->getBillingAddress());
                }
            }
        }
    }

    /**
     * Stores the data of the buyer and the addresses on the cart.
     *
     * The data of the buyer, the billing address and - when the buyer asks for one - the shipping
     * address are checked together, so the page names every field which is not right at once
     * (until 7.0.0 the shipping address was only checked once the billing address was right). A
     * field which is not right comes back as a FieldError with the name of the field and words a
     * buyer understands (FormErrors); nothing of a form which is not right is stored. A member
     * keeps what was stored with his account.
     *
     * @return FieldError[]
     */
    public function updateAddresses(array $posted, Cart $cart, bool $skipAddressForms = false): array
    {
        $errors = [];
        $remember = [];
        $saveuser = false;

        $userdataform = $skipAddressForms ? $this->forms->userDataWithName() : $this->forms->userData();
        $userdataform->bind($posted);
        if ($userdataform->validate($posted) !== true) {
            $errors = array_merge($errors, self::fieldErrors($userdataform, $posted));
        } else {
            foreach (['firstname' => 'setFirstname', 'lastname' => 'setLastname', 'phone' => 'setPhone', 'email' => 'setEMail', 'message' => 'setMessage'] as $name => $setter) {
                $value = self::text($posted, $name);
                if ($value != null) {
                    $cart->$setter($value);
                }
            }
            $remember[MemberAddressesInterface::BASIC] = [
                'firstname' => $cart->getFirstname(),
                'lastname' => $cart->getLastname(),
                'email' => $cart->getEMail(),
                'phone' => $cart->getPhone(),
            ];
            $saveuser = true;
        }

        if ($skipAddressForms) {
            $cart->setBillingAddress(null);
            $cart->setShippingAddress(null);
        } else {
            /** @var AddressFactory $addressFactory */
            $addressFactory = AddressFactory::getInstance();

            $billingform = $this->forms->billingAddress((string) self::text($posted, 'billing_country'));
            $billingform->bind($posted);
            $billingvalidation = $billingform->validate($posted);

            $shiptodifferentaddress = self::text($posted, 'shiptodifferentaddress');
            $shippingform = null;
            $shippingvalidation = true;
            if ($shiptodifferentaddress == 'true') {
                $shippingform = $this->forms->shippingAddress((string) self::text($posted, 'shipping_country'));
                $shippingform->bind($posted);
                $shippingvalidation = $shippingform->validate($posted);
            }

            if ($billingvalidation !== true) {
                $errors = array_merge($errors, self::fieldErrors($billingform, $posted));
            }
            if ($shippingvalidation !== true) {
                $errors = array_merge($errors, self::fieldErrors($shippingform, $posted));
            }

            if ($billingvalidation === true) {
                $billingdata = self::values($billingform);

                /** @var Address $billingAddress */
                $billingAddress = $cart->getBillingAddress();
                if ($billingAddress != null) {
                    $billingdata['id'] = $billingAddress->getId();
                }

                $billingAddress = $addressFactory->createStaticAddress($billingdata, 'billing_');
                $cart->setBillingAddress($billingAddress);
                $remember[MemberAddressesInterface::BILLING] = $billingdata;

                if ($shiptodifferentaddress == 'true') {
                    if ($shippingvalidation === true) {
                        $shippingdata = self::values($shippingform);

                        $shippingAddress = $cart->getShippingAddress();
                        if ($shippingAddress != null && $shippingAddress->getId() != $billingAddress->getId()) {
                            $shippingdata['id'] = $shippingAddress->getId();
                        }

                        $cart->setShippingAddress($addressFactory->createStaticAddress($shippingdata, 'shipping_'));
                        $remember[MemberAddressesInterface::SHIPPING] = $shippingdata;
                        $saveuser = true;
                    }
                } elseif ($shiptodifferentaddress == 'false') {
                    $cart->setShippingAddress($billingAddress);
                    $remember[MemberAddressesInterface::SHIPPING] = $billingdata;
                    $saveuser = true;
                }
            }
        }

        if ($saveuser) {
            $this->member()->remember($remember);
        }

        return $errors;
    }

    /**
     * The errors of a form which did not validate, field by field; what the form itself reports
     * when no field can be named (a rule which is missing), without a field.
     *
     * @return FieldError[]
     */
    private static function fieldErrors(object $form, array $posted): array
    {
        $errors = FormErrors::of($form, $posted);
        if (count($errors) > 0) {
            return $errors;
        }

        return array_map(
            static fn (\Exception $error): FieldError => new FieldError('', $error->getMessage()),
            $form->getErrors()
        );
    }

    /**
     * @return array<string, mixed> the values of the bound form by the names of their fields
     */
    private static function values(object $form): array
    {
        $values = [];
        foreach ($form->getFieldset() as $field) {
            $values[$field->name] = $field->value;
        }

        return $values;
    }

    /** A value of the post as text, null where it sent none. */
    private static function text(array $posted, string $name): ?string
    {
        if (!isset($posted[$name]) || is_array($posted[$name])) {
            return null;
        }

        return (string) $posted[$name];
    }

    private function member(): MemberAddressesInterface
    {
        return $this->member ?? Container::memberAddresses();
    }
}
