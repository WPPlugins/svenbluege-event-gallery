<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Page;

use Svenbluege\Component\Eventgallery\Site\Library\Cart;
use Svenbluege\Component\Eventgallery\Site\Library\Checkout\CheckoutForms;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\PaymentMethodFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\ShippingMethodFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Form\SiteFormsInterface;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\Route;
use Svenbluege\Component\Eventgallery\Site\Library\Manager\CartManager;

defined('ABSPATH') || exit;

/**
 * The pages of the checkout: which step the visitor sees, and what that step reads. It is the
 * data preparation of Site\View\Checkout\HtmlView of the Joomla component as a class which
 * names no platform (PageResult says what a page assembler is).
 *
 * | The request                                                       | Answer                    |
 * |-------------------------------------------------------------------|---------------------------|
 * | the layout `default`                                              | the layout `review`       |
 * | not the confirmation, and the cart is empty or there is none      | Redirect to the cart      |
 * | not the confirmation, and the cart lacks a method or an address   | the layout `change`       |
 * | otherwise                                                         | the layout of the request |
 *
 * The confirmation (`confirm`) is the page after the order: it needs no cart, so it checks
 * nothing. A cart lacks something when it has no shipping or no payment method, or - unless the
 * shipping method needs no address - no shipping or no billing address.
 *
 * Every answer is kept out of every cache, the redirect included: the page is this visitor's
 * (ApplicationInterface::doNotCache()). A Render says `noindex, nofollow`: nothing of it is for
 * a search engine, whatever the placement says about robots.
 *
 * The properties are what `tmpl/checkout/*.php` reads: `config` and `cart`; on the layout
 * `change` also the forms - `userdataform` (email, phone, message, for a shipping which needs an
 * address), `userdataformwithname` (the same with the name, for one which needs none),
 * `billingform` and `shippingform` - filled from the cart and then from what the visitor posted,
 * so a refused form shows what he typed. The login form of the platform is the shell's.
 *
 * The cart comes from where the shell says: on Joomla the cart of the session, which a visit
 * makes; shared code reads the cart the visitor already has and makes none
 * (CartManager::cartOfTheVisitor()).
 */
final class CheckoutPage
{
    public const REVIEW = 'review';
    public const CHANGE = 'change';
    public const CONFIRM = 'confirm';

    /** @var callable(): ?Cart */
    private $cart;

    private CheckoutForms $forms;

    /**
     * @param null|callable(): ?Cart  $cart  the cart of the visitor, null when there is none; without
     *                                       it the cart a visitor already has
     * @param SiteFormsInterface|null $forms where the forms come from; without it the engine
     */
    public function __construct(?callable $cart = null, ?SiteFormsInterface $forms = null)
    {
        $this->cart = $cart ?? static fn (): ?Cart => CartManager::getInstance()->cartOfTheVisitor();
        $this->forms = new CheckoutForms($forms);
    }

    /**
     * @param string               $layout the step the request asked for (`default`, `review`, `change`, `confirm`)
     * @param array<string, mixed> $posted what the visitor posted, as the forms take it; empty for a page which is only looked at
     */
    public function assemble(Placement $placement, string $layout, array $posted = []): PageResult
    {
        Container::application()->doNotCache();

        $config = $placement->configuration();
        $cart = ($this->cart)();

        if ($layout === 'default') {
            $layout = self::REVIEW;
        }

        if ($layout !== self::CONFIRM) {
            if ($cart === null || $cart->getLineItemsCount() == 0) {
                return Redirect::to(Route::createCartRoute());
            }

            if (self::lacksSomething($cart)) {
                $layout = self::CHANGE;
            }
        }

        $properties = ['config' => $config, 'cart' => $cart];
        if ($layout === self::CHANGE) {
            $properties += $this->changeForms($cart, $posted);
        }

        $head = new Head();
        $name = Container::translator()->t('COM_EVENTGALLERY_CART_CHECKOUT_PATH');
        if (!($placement->isOwn() && $placement->view() === 'checkout')) {
            $head->addBreadcrumb($name);
        }
        $head->setTitle($config->getMenuItem()->getPageTitle() . ' - ' . $name);
        $head->setMeta('robots', 'noindex, nofollow');

        return new Render($layout, $properties, $head);
    }

    /**
     * Whether the shop can deliver the cart at all: a published shipping method and a published
     * payment method take its basket - prints, downloads or both (decision M6 of #2152). Where
     * none does, the change page has no method to offer and no save gets past it: the buyer is
     * sent back to the cart with a sentence instead. A new site, whose starting methods take
     * prints only, cannot deliver a download.
     */
    public static function canBeDelivered(Cart $cart): bool
    {
        foreach ([ShippingMethodFactory::getInstance(), PaymentMethodFactory::getInstance()] as $factory) {
            $eligible = array_filter($factory->getMethods(true), static fn ($method): bool => $method->isEligible($cart));
            if ($eligible === []) {
                return false;
            }
        }

        return true;
    }

    /** Whether the change page has to be shown before the review. */
    private static function lacksSomething(Cart $cart): bool
    {
        $skipAddressForms = $cart->getShippingMethod() != null && !$cart->getShippingMethod()->needsAddressData();

        return $cart->getShippingMethodServiceLineItem() == null
            || $cart->getPaymentMethodServiceLineItem() == null
            || ($cart->getShippingAddress() == null && !$skipAddressForms)
            || ($cart->getBillingAddress() == null && !$skipAddressForms);
    }

    /**
     * @param array<string, mixed> $posted
     * @return array<string, object>
     */
    private function changeForms(Cart $cart, array $posted): array
    {
        $userData = $this->forms->userData();
        $userData->reset();
        $userData->bind(['message' => $cart->getMessage(), 'email' => $cart->getEMail(), 'phone' => $cart->getPhone()]);
        $userData->bind($posted);

        $withName = $this->forms->userDataWithName();
        $withName->reset();
        $withName->bind([
            'firstname' => $cart->getFirstname(),
            'lastname' => $cart->getLastname(),
            'message' => $cart->getMessage(),
            'email' => $cart->getEMail(),
            'phone' => $cart->getPhone(),
        ]);
        $withName->bind($posted);

        $billing = $this->forms->billingAddress(self::country($posted, 'billing'));
        $billing->reset();
        if ($cart->getBillingAddress() != null) {
            $billing->bind($cart->getBillingAddress()->_getData('billing_'));
        }
        $billing->bind($posted);

        $shipping = $this->forms->shippingAddress(self::country($posted, 'shipping'));
        if ($cart->getShippingAddress() != null) {
            $shipping->bind($cart->getShippingAddress()->_getData('shipping_'));
        }
        $shipping->bind($posted);

        return [
            'userdataform' => $userData,
            'userdataformwithname' => $withName,
            'billingform' => $billing,
            'shippingform' => $shipping,
        ];
    }

    /** The country the request sent for an address; '' when the page is only looked at. */
    private static function country(array $posted, string $type): string
    {
        $country = $posted[$type . '_country'] ?? '';

        return is_scalar($country) ? (string) $country : '';
    }
}
