<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Order;

defined('ABSPATH') || exit;

/**
 * Somebody the order service wants told about what a store of an order set off, and what: a
 * warning, in the language of the request. The service decides who; the platform decides whether
 * that person is there to read it (OrderService::afterStore()).
 *
 *  - ADMIN: the admin who changed the order in the back end. A failed mail, a failed automatic
 *    shipping.
 *  - BUYER: the buyer whose browser made the change on the site - the return from a payment
 *    provider -, when the order confirmation could not be sent. Never with the reason.
 */
final class OrderNotice
{
    public const ADMIN = 'admin';
    public const BUYER = 'buyer';

    public function __construct(
        public readonly string $audience,
        public readonly string $message
    ) {
    }
}
