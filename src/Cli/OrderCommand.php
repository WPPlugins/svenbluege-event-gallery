<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Cli;

use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\OrderStatusFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Manager\OrderManager;
use Svenbluege\Component\Eventgallery\Site\Library\Order;
use Svenbluege\Component\Eventgallery\Site\Library\OrderStatus;
use Svenbluege\Eventgallery\WordPress\Plugin;

defined('ABSPATH') || exit;

/**
 * Lists, shows and changes the orders of the shop.
 *
 * `wp eventgallery order`: what a site owner does with an order until the screens of the
 * backend (slice 6) - sets it paid, sets it shipped. A change goes through the order service
 * as the backend of Joomla does, so the status hooks of the methods run and the paid and the
 * shipped mail go out. An order is named by its number, the one the buyer reads in his mail.
 * The texts are English and not translated, as those of WP-CLI itself.
 */
final class OrderCommand
{
    /** The kinds of status, by the option which sets them. */
    private const KINDS = [
        'order' => ['type' => OrderStatus::TYPE_ORDER, 'label' => 'order status'],
        'payment' => ['type' => OrderStatus::TYPE_PAYMENT, 'label' => 'payment status'],
        'shipping' => ['type' => OrderStatus::TYPE_SHIPPING, 'label' => 'shipping status'],
    ];

    /**
     * Lists the orders, the newest first.
     *
     * Every order with its number, its buyer's e-mail address, who owns it (the login of a
     * member, "guest" for a visitor), when it was made, what it holds (physical, digital or
     * mixed), its total and its three statuses.
     *
     * ## OPTIONS
     *
     * [--email=<email>]
     * : Only the orders of this e-mail address.
     *
     * [--payment=<status>]
     * : Only the orders with this payment status, by its name or its id: "wp eventgallery order
     * status" names them.
     *
     * [--shipping=<status>]
     * : Only the orders with this shipping status.
     *
     * [--order=<status>]
     * : Only the orders with this order status.
     *
     * [--format=<format>]
     * : How to print the orders.
     * ---
     * default: table
     * options:
     *   - table
     *   - json
     *   - csv
     *   - yaml
     * ---
     *
     * ## EXAMPLES
     *
     *     wp eventgallery order list
     *     wp eventgallery order list --payment=paid --shipping="not shipped"
     *     wp eventgallery order list --email=buyer@example.org --format=json
     *
     * @subcommand list
     *
     * @param string[]              $args
     * @param array<string, string> $assoc
     */
    public function list_(array $args, array $assoc): void
    {
        $database = Plugin::database();
        $query = $database->getQuery(true)
            ->select($database->quoteName('id'))
            ->from($database->quoteName('#__eventgallery_order'))
            ->order($database->quoteName('created') . ' DESC')
            // a number in a text column: as text "9" sorts before "10" (OrderListQuery does the same)
            ->order('CAST(' . $database->quoteName('documentno') . ' AS UNSIGNED) DESC');

        if (isset($assoc['email']) && $assoc['email'] !== '') {
            $query->where($database->quoteName('email') . ' = :email')->bind(':email', $assoc['email']);
        }
        foreach (self::KINDS as $option => $kind) {
            if (isset($assoc[$option]) && $assoc[$option] !== '') {
                $id = (int) self::statusNamed($option, (string) $assoc[$option])->getId();
                $query->where($database->quoteName($option . 'statusid') . ' = ' . $id);
            }
        }

        $manager = Container::get(OrderManager::class);
        $rows = [];
        foreach ($database->setQuery($query)->loadColumn() as $id) {
            $order = $manager->getOrderById($id);
            if ($order instanceof Order) {
                $rows[] = self::row($order);
            }
        }

        \WP_CLI\Utils\format_items($assoc['format'] ?? 'table', $rows, ['number', 'email', 'owner', 'created', 'kind', 'total', 'order', 'payment', 'shipping']);
    }

    /**
     * Shows one order.
     *
     * Its number, buyer, owner, methods, statuses, total, the token of its downloads and its
     * lines. The token is the secret of the address of a purchased file: do not print it where
     * others read.
     *
     * ## OPTIONS
     *
     * <number>
     * : The number of the order, as "wp eventgallery order list" lists it.
     *
     * [--field=<field>]
     * : Print the value of this field and nothing else.
     *
     * [--format=<format>]
     * : How to print the order.
     * ---
     * default: table
     * options:
     *   - table
     *   - json
     *   - yaml
     * ---
     *
     * ## EXAMPLES
     *
     *     wp eventgallery order get 12
     *     wp eventgallery order get 12 --field=token
     *     wp eventgallery order get 12 --format=json
     *
     * @param string[]              $args
     * @param array<string, string> $assoc
     */
    public function get(array $args, array $assoc): void
    {
        $order = self::find((string) ($args[0] ?? ''));
        $fields = self::row($order) + [
            'id' => (string) $order->getId(),
            'name' => trim($order->getFirstname() . ' ' . $order->getLastname()),
            'language' => (string) $order->getLanguage(),
            'subtotal' => sprintf('%.2f', $order->getSubTotal()->getAmount()),
            'currency' => (string) $order->getTotal()->getCurrencyCode(),
            'payment method' => (string) $order->getPaymentMethod()?->getName(),
            'shipping method' => (string) $order->getShippingMethod()?->getName(),
            'token' => (string) $order->getToken(),
        ];
        $lines = [];
        foreach ($order->getLineItems() as $line) {
            $format = $line->getImageType();
            $lines[] = [
                'event' => (string) $line->getFolderName(),
                'file' => (string) $line->getFileName(),
                'quantity' => (int) $line->getQuantity(),
                'format' => (string) $format->getName(),
                'digital' => $format->isDigital(),
            ];
        }

        if (isset($assoc['field'])) {
            if (!\array_key_exists($assoc['field'], $fields)) {
                \WP_CLI::error('There is no field "' . $assoc['field'] . '". The fields are: ' . implode(', ', array_keys($fields)) . '.');
            }
            \WP_CLI::line((string) $fields[$assoc['field']]);

            return;
        }

        $format = $assoc['format'] ?? 'table';
        if ($format === 'table') {
            $rows = [];
            foreach ($fields as $field => $value) {
                $rows[] = ['field' => $field, 'value' => $value];
            }
            foreach ($lines as $line) {
                $rows[] = ['field' => 'line', 'value' => $line['event'] . '/' . $line['file'] . ' x ' . $line['quantity'] . ', ' . $line['format'] . ($line['digital'] ? ' (digital)' : '')];
            }
            \WP_CLI\Utils\format_items('table', $rows, ['field', 'value']);

            return;
        }
        \WP_CLI::print_value($fields + ['lines' => $lines], ['format' => $format]);
    }

    /**
     * Sets the statuses of an order.
     *
     * The change is stored through the order service, as the backend of Joomla stores it: the
     * methods of the order are told, the buyer gets the mail of the new status - the mail about
     * the payment for paid, the one about the dispatch for shipped - and an order which is paid
     * and ships by itself is shipped. A status the order has is no change and sends nothing. The
     * payment is set first, then the shipping, then the order.
     *
     * A status is named by its name - "paid", "not paid", "shipped", "not shipped", "new",
     * "in progress", "completed", "canceled", "refused" - or its id. The statuses of a site are
     * those of the install, and the ones the owner added.
     *
     * ## OPTIONS
     *
     * <number>
     * : The number of the order.
     *
     * [--payment=<status>]
     * : The new payment status.
     *
     * [--shipping=<status>]
     * : The new shipping status.
     *
     * [--order=<status>]
     * : The new order status.
     *
     * ## EXAMPLES
     *
     *     wp eventgallery order status 12 --payment=paid
     *     wp eventgallery order status 12 --payment=paid --shipping=shipped
     *     wp eventgallery order status 12 --order=completed
     *
     * @param string[]              $args
     * @param array<string, string> $assoc
     */
    public function status(array $args, array $assoc): void
    {
        $order = self::find((string) ($args[0] ?? ''));

        $wanted = [];
        foreach (self::KINDS as $option => $kind) {
            if (isset($assoc[$option]) && $assoc[$option] !== '') {
                $wanted[$option] = self::statusNamed($option, (string) $assoc[$option]);
            }
        }
        if ($wanted === []) {
            \WP_CLI::error('Say which status to set: --payment, --shipping or --order.');
        }

        foreach (['payment', 'shipping', 'order'] as $option) {
            if (!isset($wanted[$option])) {
                continue;
            }
            $before = self::current($order, $option);
            $new = $wanted[$option];
            if ($before === $new->getName()) {
                \WP_CLI::success('Order ' . $order->getDocumentNumber() . ': the ' . self::KINDS[$option]['label'] . ' is ' . $new->getName() . ', as it was.');
                continue;
            }
            match ($option) {
                'payment' => $order->setPaymentStatus($new),
                'shipping' => $order->setShippingStatus($new),
                default => $order->setOrderStatus($new),
            };
            if (self::current($order, $option) !== $new->getName()) {
                \WP_CLI::error('Order ' . $order->getDocumentNumber() . ': the ' . self::KINDS[$option]['label'] . ' could not be set to ' . $new->getName() . ': the order was not written. "wp eventgallery log order" says why.');
            }
            \WP_CLI::success('Order ' . $order->getDocumentNumber() . ': the ' . self::KINDS[$option]['label'] . ' is ' . $new->getName() . ' (it was ' . $before . ').');
        }
    }

    /** @return array<string, string> the columns of a row of the list */
    private static function row(Order $order): array
    {
        $owner = (string) $order->getUserId();
        $user = ctype_digit($owner) && (int) $owner > 0 ? get_userdata((int) $owner) : false;
        $total = $order->getTotal();

        return [
            'number' => (string) $order->getDocumentNumber(),
            'email' => (string) $order->getEMail(),
            'owner' => $user instanceof \WP_User ? $user->user_login : 'guest',
            'created' => (string) $order->getCreationDate(),
            'kind' => strtolower((string) $order->getType()),
            'total' => sprintf('%.2f', $total->getAmount()) . ' ' . $total->getCurrencyCode(),
            'order' => (string) $order->getOrderStatus()?->getName(),
            'payment' => (string) $order->getPaymentStatus()?->getName(),
            'shipping' => (string) $order->getShippingStatus()?->getName(),
        ];
    }

    /** The order of a number; ends the command for a number which names none. */
    private static function find(string $number): Order
    {
        if (!ctype_digit($number)) {
            \WP_CLI::error('"' . $number . '" is no order number: it is the number the buyer reads in his mail, "wp eventgallery order list" lists them.');
        }
        $order = Container::get(OrderManager::class)->getOrderByDocumentNo($number);
        if (!$order instanceof Order) {
            \WP_CLI::error('There is no order ' . $number . '. "wp eventgallery order list" lists the orders.');
        }

        return $order;
    }

    /** The name of the status an order has now. */
    private static function current(Order $order, string $option): string
    {
        $status = match ($option) {
            'payment' => $order->getPaymentStatus(),
            'shipping' => $order->getShippingStatus(),
            default => $order->getOrderStatus(),
        };

        return (string) $status?->getName();
    }

    /**
     * The status a text names: by its name - capitals, blanks, hyphens and underscores do not
     * matter - or by its id. Ends the command for one the site does not have.
     */
    private static function statusNamed(string $option, string $given): OrderStatus
    {
        $statuses = OrderStatusFactory::getInstance()->getOrderStatuses(self::KINDS[$option]['type']) ?? [];
        $same = static fn (string $text): string => strtolower(trim((string) preg_replace('/[\s_-]+/', ' ', $text)));
        foreach ($statuses as $status) {
            if ((ctype_digit($given) && (string) $status->getId() === $given) || $same((string) $status->getName()) === $same($given)) {
                return $status;
            }
        }

        \WP_CLI::error('There is no ' . self::KINDS[$option]['label'] . ' "' . $given . '". The site has: ' . implode(', ', array_map(static fn (OrderStatus $status): string => $status->getName(), $statuses)) . '.');
    }
}
