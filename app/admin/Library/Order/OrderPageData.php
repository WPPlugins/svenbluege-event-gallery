<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Administrator\Library\Order;

use Svenbluege\Component\Eventgallery\Site\Library\Common\GeoObjects;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\ImageLineitem;

defined('ABSPATH') || exit;

/**
 * What the page of one order shows (tmpl/order/default.php and its snippets order/overview, items,
 * totals, customer, postal, lablist and methoddata), the same on every platform: the views of
 * Joomla and of the WordPress plugin hand it to the template. Every value is plain text; the
 * template prints it through its context. See documentation_internal/concepts/order-screens.md,
 * "The order page".
 */
final class OrderPageData
{
    /** The flags of a value of the method data which is no scalar, printed as JSON. */
    private const JSON_FLAGS = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE;

    /**
     * The page of an order.
     *
     * - `versionConflict`: the form holds the input of a refused save, and its version is not the
     *   one of the order - the order was saved meanwhile;
     * - `overview`, `customer`: the tiles at the top and the card of the buyer; the account of the
     *   buyer through the users port (with `editUrl`), only when it has an email address;
     * - `billing`, `shipping`: the parts of each address (null for none), the state and the country
     *   by their names; `sameAddress` when the shipping address says what the billing one says;
     * - `items`: the image line items, `totals` the sums and the methods, `lablist` the list for
     *   the photo lab, `methods` the data each method stored with the order; surcharge, shipping
     *   and payment are null in `totals.methods` and `methods` where the order has not the method.
     *
     * @param \Svenbluege\Component\Eventgallery\Site\Library\Order $order
     * @param string   $formVersion the version the form holds; '' for none
     * @param callable $countryName fn(string $code): string, the name of a country in the language
     *                              of the user - the platform knows where the names are
     *
     * @return array<string, mixed>
     */
    public static function of(object $order, string $formVersion, callable $countryName): array
    {
        $billing = $order->getBillingAddress() ?: null;
        $shipping = $order->getShippingAddress() ?: null;
        $userId = $order->getRegisteredUserId();
        $user = $userId === null ? null : Container::users()->user($userId);
        $name = self::customerName($order);

        return [
            'id' => (string) $order->getId(),
            'number' => (string) $order->getDocumentNumber(),
            'versionConflict' => $formVersion !== '' && $formVersion !== (string) $order->getVersion(),
            'overview' => [
                'placed' => self::date($order->getCreationDate()),
                'changed' => !empty($order->getModificationDate()) && $order->getModificationDate() !== $order->getCreationDate()
                    ? self::date($order->getModificationDate()) : '',
                'name' => $name,
                'email' => (string) $order->getEMail(),
                'pieces' => (int) $order->getLineItemsTotalCount(),
                'positions' => (int) $order->getLineItemsCount(),
                'total' => (string) $order->getTotal(),
                'tax' => (string) $order->getTax(),
            ],
            'customer' => [
                'name' => $name,
                'email' => (string) $order->getEMail(),
                'phone' => (string) $order->getPhone(),
                'user' => $user !== null && $user['email'] !== '' ? $user : null,
                'newsletter' => (bool) $order->isNewsletterOptIn(),
                'taxId' => $billing !== null ? (string) $billing->getTaxId() : '',
                'message' => (string) $order->getMessage(),
            ],
            'billing' => $billing !== null ? self::address($billing, $countryName) : null,
            'shipping' => $shipping !== null ? self::address($shipping, $countryName) : null,
            'sameAddress' => $billing !== null && $shipping !== null && self::isSameAddress($billing, $shipping),
            'positions' => (int) $order->getLineItemsCount(),
            'items' => self::items($order),
            'totals' => self::totals($order),
            'lablist' => self::lablist($order),
            'methods' => self::methods($order),
        ];
    }

    /**
     * The name of the buyer: the one on the billing address, or the one of the order when it has
     * no address.
     *
     * @param \Svenbluege\Component\Eventgallery\Site\Library\Order $order
     */
    public static function customerName(object $order): string
    {
        $address = $order->getBillingAddress();
        if ($address !== null) {
            return trim($address->getFirstName() . ' ' . $address->getLastName());
        }

        return trim($order->getFirstName() . ' ' . $order->getLastName());
    }

    /**
     * Whether the shipping address says the same as the billing address, so that the page does
     * not print it twice.
     *
     * @param \Svenbluege\Component\Eventgallery\Site\Library\Address $billing
     * @param \Svenbluege\Component\Eventgallery\Site\Library\Address $shipping
     */
    public static function isSameAddress(object $billing, object $shipping): bool
    {
        $parts = static fn($address) => [
            $address->getCompanyName(), $address->getFirstName(), $address->getLastName(),
            $address->getAddress1(), $address->getAddress2(), $address->getAddress3(),
            $address->getZip(), $address->getCity(), $address->getState(), $address->getCountry(),
        ];

        return array_map('trim', array_map('strval', $parts($billing))) === array_map('trim', array_map('strval', $parts($shipping)));
    }

    /** A date of the order in the language and the time zone of the user; '' for none. */
    private static function date(mixed $date): string
    {
        return empty($date) ? '' : Container::dates()->format((string) $date, 'DATE_FORMAT_LC5');
    }

    /**
     * @param \Svenbluege\Component\Eventgallery\Site\Library\Address $address
     *
     * @return array<string, string>
     */
    private static function address(object $address, callable $countryName): array
    {
        $state = (string) $address->getState();
        $country = (string) $address->getCountry();

        return [
            'company' => (string) $address->getCompanyName(),
            'firstName' => (string) $address->getFirstName(),
            'lastName' => (string) $address->getLastName(),
            'address1' => (string) $address->getAddress1(),
            'address2' => (string) $address->getAddress2(),
            'address3' => (string) $address->getAddress3(),
            'zip' => (string) $address->getZip(),
            'city' => (string) $address->getCity(),
            'state' => $state !== '' ? (string) GeoObjects::getStateName($state) : '',
            'country' => $country !== '' ? (string) $countryName($country) : '',
        ];
    }

    /**
     * The image line items. The unit price is the one the buyer paid, stored with the line item -
     * not the current price of the image type; null for a package, a free item or a capped price.
     *
     * @param \Svenbluege\Component\Eventgallery\Site\Library\Order $order
     *
     * @return array<int, array<string, mixed>>
     */
    private static function items(object $order): array
    {
        $items = [];
        foreach ($order->getLineItems() as $lineitem) {
            /** @var ImageLineitem $lineitem */
            $file = $lineitem->getFile();
            $folder = $file !== null ? $file->getFolder() : null;
            $imageType = $lineitem->getImageType();
            $original = (string) $lineitem->getOriginalFilename();
            $pricePerItem = $lineitem->getPricePerItem();
            $items[] = [
                'lineitemId' => (string) $lineitem->getId(),
                // the anchor of the lightbox: the file, and the name of its format in the title
                'file' => $file,
                'format' => $imageType !== null ? (string) $imageType->getDisplayName() : 'n/a',
                'fileName' => (string) $lineitem->getFileName(),
                'originalFileName' => $original !== '' && $original != $lineitem->getFileName() ? $original : '',
                'folderName' => (string) $lineitem->getFolderName(),
                'folderId' => $folder !== null ? (int) $folder->getId() : null,
                'imageType' => $imageType !== null ? [
                    'name' => (string) $imageType->getDisplayName(),
                    'description' => (string) $imageType->getDescription(),
                ] : null,
                'pricePerItem' => $pricePerItem !== null ? (string) $pricePerItem : null,
                'quantity' => (int) $lineitem->getQuantity(),
                'price' => (string) $lineitem->getPrice(),
                'buyerNote' => (string) $lineitem->getBuyerNote(),
            ];
        }

        return $items;
    }

    /**
     * The sums below the items: subtotal, the promotions (a promotion deleted meanwhile keeps the
     * name stored with the order and has no id), surcharge, shipping and payment by the name of
     * their method, the total and its VAT.
     *
     * @param \Svenbluege\Component\Eventgallery\Site\Library\Order $order
     *
     * @return array<string, mixed>
     */
    private static function totals(object $order): array
    {
        $promotions = [];
        foreach ($order->getPromotionServiceLineItems() as $lineitem) {
            $promotion = $lineitem->getMethod();
            $promotions[] = [
                'name' => (string) ($promotion !== null ? $promotion->getDisplayName() : $lineitem->getName()),
                'id' => $promotion !== null ? (int) $promotion->getId() : null,
                'code' => (string) $order->getRedeemedPromotionCode($promotion),
                'amount' => (string) $lineitem->getPrice(),
            ];
        }

        $methods = [];
        foreach (self::methodLineitems($order) as [$label, $lineitem, $class]) {
            $methods[] = $lineitem === null ? null : ['label' => $label, 'class' => $class, 'name' => (string) $lineitem->getDisplayName(), 'amount' => (string) $lineitem->getPrice()];
        }

        return [
            'subtotal' => (string) $order->getSubTotal(),
            'promotions' => $promotions,
            'methods' => $methods,
            'total' => (string) $order->getTotal(),
            'tax' => (string) $order->getTax(),
        ];
    }

    /**
     * The list for the photo lab: one line per image line item - document number, quantity, size
     * of the image type, event|file and the original file name when it differs - separated by
     * tabs, so that it can be pasted into a spreadsheet or the order form of a lab.
     *
     * @param \Svenbluege\Component\Eventgallery\Site\Library\Order $order
     */
    private static function lablist(object $order): string
    {
        $lines = [];
        foreach ($order->getLineItems() as $item) {
            /** @var ImageLineitem $item */
            $line = $order->getDocumentNumber() . "\t" . $item->getQuantity() . "\t"
                . ($item->getImageType() ? $item->getImageType()->getSize() : '') . "\t"
                . $item->getFolderName() . '|' . $item->getFileName();
            if (!empty($item->getOriginalFilename()) && $item->getFileName() != $item->getOriginalFilename()) {
                $line .= '|' . $item->getOriginalFilename();
            }
            $lines[] = $line;
        }

        return implode("\n", $lines);
    }

    /**
     * The data the surcharge, shipping and payment method stored with the order - the Stripe
     * payment intent or the PayPal capture id, say -, one list of name and value per method; a
     * value which is no scalar as JSON.
     *
     * @param \Svenbluege\Component\Eventgallery\Site\Library\Order $order
     *
     * @return array<int, array{label: string, name: string, data: array<int, array{0: string, 1: string}>}|null>
     */
    private static function methods(object $order): array
    {
        $methods = [];
        foreach (self::methodLineitems($order) as [$label, $lineitem]) {
            if ($lineitem === null) {
                $methods[] = null;
                continue;
            }
            $data = [];
            foreach ((array) $lineitem->getData() as $name => $value) {
                $data[] = [(string) $name, \is_scalar($value) || $value === null ? (string) $value : (string) json_encode($value, self::JSON_FLAGS)];
            }
            $methods[] = ['label' => $label, 'name' => (string) $lineitem->getDisplayName(), 'data' => $data];
        }

        return $methods;
    }

    /**
     * Surcharge, shipping and payment: the key of the label, the line item (null for a method the
     * order has not) and the class of its row. The page keeps the place of a method it has not.
     *
     * @param \Svenbluege\Component\Eventgallery\Site\Library\Order $order
     *
     * @return array<int, array{0: string, 1: ?object, 2: string}>
     */
    private static function methodLineitems(object $order): array
    {
        return [
            ['COM_EVENTGALLERY_ORDER_TOTALS_SURCHARGE', $order->getSurchargeServiceLineItem() ?: null, 'surcharge'],
            ['COM_EVENTGALLERY_ORDER_TOTALS_SHIPPING', $order->getShippingMethodServiceLineItem() ?: null, 'shipping'],
            ['COM_EVENTGALLERY_ORDER_TOTALS_PAYMENT', $order->getPaymentMethodServiceLineItem() ?: null, 'payment'],
        ];
    }
}
