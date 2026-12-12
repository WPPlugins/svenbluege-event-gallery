<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Port;

defined('ABSPATH') || exit;

/**
 * The user accounts of the platform, as the backend shows them: a user by his id (the owner of an
 * order, the user of a row of the download log), the users of an email address with what their
 * accounts keep for Event Gallery (the GDPR export), and the table and columns of the accounts for
 * a list which joins them.
 *
 * The visitor of the request is not asked here: that is the identity port. A user is a plain array,
 * as the groups port answers; every text is plain, the editUrl a plain URL the caller escapes.
 */
interface UsersInterface
{
    /**
     * The fields of an account which withEmail() hands out, by the end of the language key of the
     * GDPR export which names them (COM_EVENTGALLERY_GDPR_USERS_USER_<field>), in the order of the
     * export. An adapter gives the fields its platform keeps, in this order.
     */
    public const FIELDS = ['SENDEMAIL', 'EG_FIRSTNAME', 'EG_LASTNAME', 'EG_EMAIL', 'EG_MESSAGE', 'EG_PHONE', 'EG_BILLING', 'EG_SHIPPING'];

    /**
     * @param int $id the id of the account
     *
     * @return array{id: int, name: string, username: string, email: string, editUrl: string}|null
     *         the account; editUrl is the page of the backend which edits it, empty where the
     *         visitor may not open it. Null for 0 and for an id the platform does not know
     */
    public function user(int $id): ?array;

    /**
     * The accounts with this email address, for the GDPR export.
     *
     * @return array<int, array{id: int, name: string, username: string, email: string, editUrl: string, fields: array<string, mixed>}>
     *         each as user() gives it, plus `fields`: what the account keeps beside its name and
     *         address, by the keys of FIELDS, as the platform keeps it (null where nothing is
     *         kept). Empty when no account has the address
     */
    public function withEmail(string $email): array;

    /**
     * The table of the accounts and its columns, for a statement which joins the accounts to its
     * rows (the user of a row of the download log).
     *
     * @return array{table: string, id: string, name: string, username: string, email: string} the
     *         name of the table as the query builder takes it (with the prefix "#__" or the full
     *         name), and the names of the columns of the id, the name, the username and the email
     */
    public function columns(): array;
}
