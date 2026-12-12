<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Platform;

use Svenbluege\Component\Eventgallery\Site\Library\Port\MemberAddressesInterface;

defined('ABSPATH') || exit;

/**
 * The address a member left at his last checkout, on WordPress: user meta of his account, one
 * key per part (eventgallery_address_basic, _billing, _shipping), each the JSON Joomla keeps in
 * the parameters of the user. A guest has none and keeps none (decision M5 of #2152).
 */
final class WordPressMemberAddresses implements MemberAddressesInterface
{
    /** The user meta of each part. */
    public const META = [
        self::BASIC => 'eventgallery_address_basic',
        self::BILLING => 'eventgallery_address_billing',
        self::SHIPPING => 'eventgallery_address_shipping',
    ];

    /** The four values of the buyer, which `basic` always names. */
    private const BASIC_NAMES = ['firstname', 'lastname', 'email', 'phone'];

    private ?int $user;

    /**
     * @param int|null $user the user to read and keep for; null: the user of the request
     */
    public function __construct(?int $user = null)
    {
        $this->user = $user;
    }

    public function address(string $part): ?array
    {
        $user = $this->user();
        if ($user === 0 || !isset(self::META[$part])) {
            return null;
        }

        $kept = json_decode((string) get_user_meta($user, self::META[$part], true), true);
        if ($part === self::BASIC) {
            $basic = [];
            foreach (self::BASIC_NAMES as $name) {
                $value = \is_array($kept) ? ($kept[$name] ?? null) : null;
                $basic[$name] = \is_scalar($value) ? (string) $value : null;
            }

            return $basic;
        }

        // what is no object, an empty list among them, is no address
        return \is_array($kept) && $kept !== [] && !array_is_list($kept) ? $kept : null;
    }

    public function remember(array $parts): void
    {
        $user = $this->user();
        if ($user === 0) {
            return;
        }

        foreach ($parts as $part => $values) {
            if (!isset(self::META[$part]) || !\is_array($values)) {
                continue;
            }
            if ($part === self::BASIC) {
                $basic = [];
                foreach (self::BASIC_NAMES as $name) {
                    $basic[$name] = $values[$name] ?? null;
                }
                $values = $basic;
            }
            // update_user_meta() takes the slashes off what it stores
            update_user_meta($user, self::META[$part], wp_slash((string) wp_json_encode($values)));
        }
    }

    /** @return int the member, 0 for a guest */
    private function user(): int
    {
        if ($this->user !== null) {
            return get_userdata($this->user) instanceof \WP_User ? $this->user : 0;
        }

        return \function_exists('get_current_user_id') ? get_current_user_id() : 0;
    }
}
