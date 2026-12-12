<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Administrator\Library\Order;

use Svenbluege\Component\Eventgallery\Site\Library\Container;

defined('ABSPATH') || exit;

/**
 * What a row of the order list shows (tmpl/orders/default.php and the snippet orders/lineitems), the
 * same on every platform: the views of Joomla and of the WordPress plugin hand the rows to the
 * template. See documentation_internal/concepts/order-screens.md, "The rows of the list".
 */
final class OrderListData
{
    /** The image line items the items cell shows; the rest is "+ n more". */
    public const ITEMS_SHOWN = 3;

    /**
     * The rows of the orders of a page of the list.
     *
     * - `name`: the name on the billing address, or the one of the order when it has none;
     *   `company` the company of the billing address;
     * - `user`: the account of the user who placed the order (the users port, with `editUrl`), only
     *   when it has an email address; null for an order of a guest - the hex owner of the cart of a
     *   guest is nobody (LineitemContainer::getRegisteredUserId());
     * - `created`: the date of the order in the language and the time zone of the user, '' for none;
     * - `items`: the first ITEMS_SHOWN image line items (quantity, file, event, the name of the image
     *   type or null), `count` all of them;
     * - `total` and `promotions`: the total, and each promotion with its name, its id (null for a
     *   promotion deleted meanwhile, which keeps the name stored with the order) and its amount.
     *
     * @param iterable<\Svenbluege\Component\Eventgallery\Site\Library\Order> $orders
     *
     * @return array<int, array<string, mixed>>
     */
    public static function rows(iterable $orders): array
    {
        $rows = [];
        foreach ($orders as $order) {
            $rows[] = self::row($order);
        }

        return $rows;
    }

    /**
     * @param \Svenbluege\Component\Eventgallery\Site\Library\Order $order
     *
     * @return array<string, mixed>
     */
    public static function row(object $order): array
    {
        $address = $order->getBillingAddress() ?: null;
        $userId = $order->getRegisteredUserId();
        $user = $userId === null ? null : Container::users()->user($userId);
        $created = $order->getCreationDate();

        $lineitems = array_values((array) $order->getLineItems());
        $items = [];
        foreach (\array_slice($lineitems, 0, self::ITEMS_SHOWN) as $lineitem) {
            $imageType = $lineitem->getImageType();
            $items[] = [
                'quantity' => (int) $lineitem->getQuantity(),
                'file' => (string) $lineitem->getFileName(),
                'folder' => (string) $lineitem->getFolderName(),
                'imagetype' => $imageType !== null ? (string) $imageType->getName() : null,
            ];
        }

        $promotions = [];
        foreach ($order->getPromotionServiceLineItems() as $lineitem) {
            $promotion = $lineitem->getMethod();
            $promotions[] = [
                'name' => (string) ($promotion !== null ? $promotion->getDisplayName() : $lineitem->getName()),
                'id' => $promotion !== null ? (int) $promotion->getId() : null,
                'amount' => (string) $lineitem->getPrice(),
            ];
        }

        return [
            'order' => $order,
            'id' => (string) $order->getId(),
            'number' => (string) $order->getDocumentNumber(),
            'created' => empty($created) ? '' : Container::dates()->format((string) $created, 'DATE_FORMAT_LC5'),
            'name' => $address !== null ? trim($address->getFirstName() . ' ' . $address->getLastName()) : trim($order->getFirstName() . ' ' . $order->getLastName()),
            'company' => $address !== null ? (string) $address->getCompanyName() : '',
            'email' => (string) $order->getEMail(),
            'phone' => (string) $order->getPhone(),
            'user' => $user !== null && $user['email'] !== '' ? $user : null,
            'newsletter' => (bool) $order->isNewsletterOptIn(),
            'items' => $items,
            'count' => \count($lineitems),
            'total' => (string) $order->getTotal(),
            'promotions' => $promotions,
        ];
    }
}
