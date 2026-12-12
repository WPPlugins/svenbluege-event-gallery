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
use Svenbluege\Component\Eventgallery\Site\Library\Common\Money;
use Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\CartFactory;
use Svenbluege\Component\Eventgallery\Site\Library\ImageLineitem;
use Svenbluege\Component\Eventgallery\Site\Library\ImageType;
use Svenbluege\Component\Eventgallery\Site\Library\Pricing\ScalePriceState;
use Svenbluege\Component\Eventgallery\Site\Library\ServiceLineitem;

defined('ABSPATH') || exit;

class CartManager extends AbstractManager
{

    protected $_carts = array();

    function __construct()
    {

    }


    /**
     * Updates line item quantities, formats and comments from the fields the cart page posted.
     *
     * The fields, by the id of the line item:
     *  - quantity_[lineitemid]: the quantity; 0 or less removes the line item
     *  - type_[lineitemid]: the id of the format
     *  - comment_[lineitemid]: the comment of the buyer; a line item without the field gets none
     *
     * The values are texts as the platform filters a posted text (markup stripped); the shell
     * reads them, so the manager knows no request.
     *
     * A format the file may not be ordered in is not taken (see
     * ImageLineitem::setImageType()): the line item keeps its format, or gets
     * the fallback format when its own one can no longer be ordered either.
     *
     * @param array<string, string|null> $posted the fields above, by their names
     * @param Cart|null                   $cart   the cart of the visitor when none is given
     *
     * @return bool true when a posted format was not taken; the cart page tells the buyer
     */
    public function updateLineItems(array $posted, ?Cart $cart = NULL): bool
    {
        $formatNotTaken = false;

        if ($cart == NULL) {
            $cart = $this->getCart();
        }

        /* @var ImageLineitem $lineitem */
        foreach ($cart->getLineItems() as $lineitem) {

            /* Quantity Update*/
            $quantity = $posted['quantity_' . $lineitem->getId()] ?? NULL;
            $buyernote = $posted['comment_' . $lineitem->getId()] ?? "";
            if ($quantity != NULL) {

                if ($quantity > 0) {
                    // above the maximum, or not digits: the line keeps its quantity
                    if (is_scalar($quantity) && ctype_digit((string) $quantity) && (int) $quantity <= Cart::MAX_QUANTITY) {
                        $lineitem->setQuantity($quantity);
                    }
                } else {
                    $cart->deleteLineItem($lineitem->getId());
                }
            }

            $lineitem->setBuyerNote($buyernote);

            /* type update */

            $imagetypeid = $posted['type_' . $lineitem->getId()] ?? NULL;

            if (NULL != $imagetypeid && !$lineitem->setImageType($imagetypeid)) {
                $formatNotTaken = true;
            }

        }

        $cart->_updateLineItemContainer();

        return $formatNotTaken;
    }

    /**
     * The cart of the visitor from the database: the one of the owner the state of the visitor
     * names (Port\VisitorStateInterface::cartOwner(), in the cookie the visitor carries), made
     * when the visitor has none.
     *
     * @return Cart
     */
    public function getCart()
    {
        // whatever shows or changes the cart of the visitor is no page for a page cache: the
        // cart page, the checkout, the format dialog with the quantities, the cart JSON
        Container::application()->doNotCache();

        /**
         * @var CartFactory $cartFactory
         */

        $cartFactory = CartFactory::getInstance();
        $user_id = Container::visitorState()->cartOwner();
        /** @noinspection PhpUndefinedMethodInspection */
        if (!isset($this->_carts[$user_id]) || $this->_carts[$user_id]->getStatus()!=0) {

            $cart = $cartFactory->getCartByUserId($user_id);
            if (null == $cart) {
                $config = Main::getInstance();
                if ($config->getCart()->doUseCart()) {
                    $cart = $cartFactory->createCart($user_id);
                }
            }
            $this->_carts[$user_id] = $cart;
        }
        return $this->_carts[$user_id];
    }

    /**
     * The cart of the visitor when he has one, without making anything: no owner, no cookie, no
     * row (Port\VisitorStateInterface::knownCartOwner()). What only reads the cart asks this, so
     * that a guest who only looks leaves nothing behind; getCart() is for whatever puts something
     * into the cart.
     *
     * The answer is kept out of every cache also for a visitor without a cart: a page cache does
     * not know the cookie, and would hand his empty cart to the next visitor, who has one.
     *
     * @return Cart|null null for a visitor without an owner, or whose owner has no open cart
     */
    public function cartOfTheVisitor(): ?Cart
    {
        // the answer is this visitor's: never a page for a page cache
        Container::application()->doNotCache();

        $owner = Container::visitorState()->knownCartOwner();
        if ($owner === null) {
            return null;
        }

        if (!isset($this->_carts[$owner]) || $this->_carts[$owner]->getStatus() != 0) {
            $this->_carts[$owner] = CartFactory::getInstance()->getCartByUserId($owner);
        }

        return $this->_carts[$owner];
    }

    /**
     * Forgets the carts this request read: after the sign-out the visitor has another owner.
     */
    public function forgetCarts(): void
    {
        $this->_carts = [];
    }

    /**
     * Calculates the current cart,
     * removes invalue shipping/payment methods
     */
    public function calculateCart()
    {
        $cart = $this->getCart();

        // check shipping and payment methods and remove them if they are invalid.
        if ($cart->getShippingMethod() && $cart->getShippingMethod()->isEligible($cart)==false) {
            $cart->setShippingMethod(null);
        }

        if ($cart->getPaymentMethod() && $cart->getPaymentMethod()->isEligible($cart)==false) {
            $cart->setPaymentMethod(null);
        }


        /**
         * @var  Money() $subtotal
         */
        $subtotal = $this->_calculateSubTotal($cart);
        $cart->setSubTotal($subtotal);

        // update the price and tax for the shipping/payment/surcharge
        /**
         * @var ServiceLineitem $servicelineitem
         */
        foreach ($cart->getServiceLineItems() as $servicelineitem) {
            // The promotion line items are rebuilt from scratch further down
            // once all other prices are known, so there is nothing to
            // recalculate for them here.
            if ($servicelineitem->isPromotion()) {
                continue;
            }
            $servicelineitem->recalculate($cart);
        }

        /**
         * @var SurchargeManager $surchargeMgr
         */
        $surchargeMgr = SurchargeManager::getInstance();
        $cart->setSurcharge($surchargeMgr->calculateSurcharge($cart));

        /**
         * Promotions come last because a free shipping promotion has to know the
         * shipping costs and because the discount is capped by everything the
         * customer would otherwise pay.
         *
         * @var PromotionManager $promotionMgr
         */
        $promotionMgr = PromotionManager::getInstance();
        $promotionMgr->calculatePromotions($cart);

        /**
         * @var  float $total
         */
        $total = $subtotal->getAmount();
        if ($cart->getSurcharge() != NULL) {
            $total += $cart->getSurchargeServiceLineItem()->getPrice()->getAmount();
        }
        if ($cart->getShippingMethod() != NULL) {
            $total += $cart->getShippingMethodServiceLineItem()->getPrice()->getAmount();
        }
        if ($cart->getPaymentMethod() != NULL) {
            $total += $cart->getPaymentMethodServiceLineItem()->getPrice()->getAmount();
        }

        // the promotion line items hold a negative price
        $total += $cart->getPromotionDiscount()->getAmount();

        $cart->setTotal(new Money($total, $subtotal->getCurrency()));

    }

    /**
     * @param $cart Cart
     * @return Money()
     */
    private function _calculateSubTotal($cart) {

        /**
         * Update quantities if necessary and reset the included flag
         */

        $lineitems = $cart->getLineItems();
        foreach($lineitems as $lineitem) {
            /**
             * @var ImageLineitem $lineitem
             */
            if ($lineitem->getImageType() != null) {
                $maxOrderQuantity = $lineitem->getImageType()->getMaxOrderQuantity();
                if ($maxOrderQuantity != 0 && $maxOrderQuantity < $lineitem->getQuantity()) {
                    $lineitem->setQuantity($lineitem->getImageType()->getMaxOrderQuantity());
                }
            }

            $lineitem->setPriceIncluded(false);
        }

        /**
         * @var  float $subtotal
         */
        $subtotal = 0;
        /**
         * @var ImageType $imagetype
         */
        $imagetypes = $cart->getUsedImageTypes();

        foreach($imagetypes as $imagetype) {
            [$type, $scope] = ScalePriceState::kindOf($imagetype);
            $lineitems = $cart->getLineItemsByImageType($imagetype);

            foreach (self::rowsWhichCountTogether($imagetype, $scope, $lineitems) as $rows) {
                self::priceRows($imagetype, $type, $scope, $rows);
            }
        }

        // now apply flat prices if configure
        foreach ($imagetypes as $imagetype) {
            $flatprice = $imagetype->getFlatPrice();
            if ($flatprice->getAmount()>0) {

                $lineitems = $cart->getLineItemsByImageType($imagetype);
                $total = 0;

                foreach ($lineitems as $lineitem) {
                    $total += $lineitem->getPrice()->getAmount();
                }

                if ($total > $flatprice->getAmount()) {

                    $zeroPrice = new Money(0, $flatprice->getCurrencyCode());

                    foreach ($lineitems as $lineitem) {
                        $lineitem->setPrice($zeroPrice);
                    }

                    $lineitems[0]->setPrice($flatprice);
                }
            }
        }


        $subtotalCurrency = "";

        foreach ($cart->getLineItems() as $lineitem) {
            $subtotal += $lineitem->getPrice()->getAmount();
            $subtotalCurrency = $lineitem->getPrice()->getCurrency();
        }

        return new Money($subtotal, $subtotalCurrency);
    }

    /**
     * The rows of a format which count together, in the order of the cart: per format all of
     * them; per row the rows of one image (folder and file), so a second row of the same image
     * and format (Add another format, a format changed in the cart) gets no second free quantity
     * and no tier of its own. A format without a free quantity and without scale prices costs the
     * same either way and keeps a price in every row.
     *
     * @param ImageLineitem[] $lineitems
     *
     * @return ImageLineitem[][]
     */
    private static function rowsWhichCountTogether(ImageType $imagetype, string $scope, array $lineitems): array
    {
        if ($scope == ImageType::SCALEPRICE_SCOPE_IMAGETYPE) {
            return [array_values($lineitems)];
        }

        $plain = count($imagetype->getScalePrices()) == 0 && $imagetype->getFreeQuantity() <= 0;
        $groups = [];
        foreach (array_values($lineitems) as $i => $lineitem) {
            $groups[$plain ? $i : $lineitem->getFolderName() . '/' . $lineitem->getFileName()][] = $lineitem;
        }

        return array_values($groups);
    }

    /**
     * Prices the rows which count together - all rows of a format, or the rows of one image: the
     * free quantity and the scale prices apply once to the sum of their items.
     *
     * - discount: the price per item of the tier, for all items of the format with the free ones
     *   (per format) or for the items without them (per row); the free items are taken from the
     *   first rows and cost nothing;
     * - package and single package: the price of the packages of the items without the free ones
     *   stands in the first row, the other rows are included in it.
     *
     * @param ImageLineitem[] $rows
     */
    private static function priceRows(ImageType $imagetype, string $type, string $scope, array $rows): void
    {
        $quantity = 0;
        foreach ($rows as $lineitem) {
            $quantity += $lineitem->getQuantity();
        }
        $freeQuantity = $imagetype->getFreeQuantity();
        $charged = max($quantity - $freeQuantity, 0);

        if ($type == ImageType::SCALEPRICE_TYPE_DISCOUNT) {
            $price = $imagetype->getPrice($scope == ImageType::SCALEPRICE_SCOPE_IMAGETYPE ? $quantity : $charged);

            foreach ($rows as $lineitem) {
                $paid = max($lineitem->getQuantity() - $freeQuantity, 0);
                $freeQuantity = max($freeQuantity - ($lineitem->getQuantity() - $paid), 0);
                $lineitem->setPrice(new Money($price->getAmount() * $paid, $price->getCurrencyCode()));
            }

            return;
        }

        $price = $type == ImageType::SCALEPRICE_TYPE_SINGLEPACKAGE
            ? $imagetype->getSinglePackagePrice($charged)
            : $imagetype->getPackagePrice($charged);
        $zeroPrice = new Money(0, $price->getCurrencyCode());

        // every row was set to "not included" before; a setter stores the row
        $rows[0]->setPrice($price);
        foreach (array_slice($rows, 1) as $lineitem) {
            $lineitem->setPrice($zeroPrice);
            $lineitem->setPriceIncluded(true);
        }
    }

}
