<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Port;

defined('ABSPATH') || exit;

/**
 * The address a member left at his last checkout, which the platform keeps with his account: the
 * change page of the checkout starts from it when the option *Use address data from user* is on.
 * A part of the identity of the visitor - a guest has none, and nothing is kept for one.
 *
 * Three parts: `basic` (firstname, lastname, email, phone), `billing` and `shipping` (the fields of
 * the address form by their names, `billing_firstname` ..., and the id of the address it was
 * stored as).
 */
interface MemberAddressesInterface
{
    public const BASIC = 'basic';
    public const BILLING = 'billing';
    public const SHIPPING = 'shipping';

    /**
     * @param string $part one of the constants
     *
     * @return array<string, mixed>|null the part as kept; `basic` names its four values, null where
     *         nothing is kept; null for a guest, and for a billing or shipping part never kept
     */
    public function address(string $part): ?array;

    /**
     * Keeps the parts given, in place of what was kept; the parts not given stay. Nothing for a
     * guest.
     *
     * @param array<string, array<string, mixed>> $parts by the constants
     */
    public function remember(array $parts): void;
}
