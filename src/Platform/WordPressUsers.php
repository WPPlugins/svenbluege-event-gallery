<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Platform;

use Svenbluege\Component\Eventgallery\Site\Library\Port\UsersInterface;
use Svenbluege\Eventgallery\WordPress\Plugin;

defined('ABSPATH') || exit;

/**
 * The user accounts of WordPress: the table of the users ($wpdb->users), a user as get_userdata()
 * reads him, and the address of his last checkout, which WordPressMemberAddresses keeps as user
 * meta. The name of a user is his display name, the username his login.
 *
 * An email address names one account at most: WordPress keeps it unique. An account keeps no
 * option for system mails and no message of the checkout, so withEmail() hands out no SENDEMAIL
 * and no EG_MESSAGE.
 */
final class WordPressUsers implements UsersInterface
{
    public function user(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        $user = get_userdata($id);

        return $user instanceof \WP_User ? self::describe($user) : null;
    }

    /**
     * The account with the address and its fields: the four values of the basic part of its
     * address (null where none is kept), and the billing and the shipping address as the JSON
     * the user meta keeps (null where none is kept).
     */
    public function withEmail(string $email): array
    {
        if ($email === '') {
            return [];
        }
        $user = get_user_by('email', $email);
        if (!$user instanceof \WP_User) {
            return [];
        }

        $basic = json_decode((string) get_user_meta($user->ID, WordPressMemberAddresses::META[WordPressMemberAddresses::BASIC], true), true);
        $value = static function (string $name) use ($basic): ?string {
            $kept = \is_array($basic) ? ($basic[$name] ?? null) : null;

            return \is_scalar($kept) ? (string) $kept : null;
        };
        $address = static function (string $part) use ($user): ?string {
            $kept = (string) get_user_meta($user->ID, WordPressMemberAddresses::META[$part], true);

            return $kept === '' ? null : $kept;
        };

        return [self::describe($user) + ['fields' => [
            'EG_FIRSTNAME' => $value('firstname'),
            'EG_LASTNAME' => $value('lastname'),
            'EG_EMAIL' => $value('email'),
            'EG_PHONE' => $value('phone'),
            'EG_BILLING' => $address(WordPressMemberAddresses::BILLING),
            'EG_SHIPPING' => $address(WordPressMemberAddresses::SHIPPING),
        ]]];
    }

    public function columns(): array
    {
        return ['table' => Plugin::database()->usersTable(), 'id' => 'ID', 'name' => 'display_name', 'username' => 'user_login', 'email' => 'user_email'];
    }

    /**
     * The link to the profile of the account: get_edit_user_link(), a plain URL, empty where the
     * visitor may not edit him.
     *
     * @return array{id: int, name: string, username: string, email: string, editUrl: string}
     */
    private static function describe(\WP_User $user): array
    {
        return [
            'id' => (int) $user->ID,
            'name' => (string) $user->display_name,
            'username' => (string) $user->user_login,
            'email' => (string) $user->user_email,
            'editUrl' => (string) get_edit_user_link($user->ID),
        ];
    }
}
