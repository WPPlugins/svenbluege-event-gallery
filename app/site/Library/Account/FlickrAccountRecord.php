<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Account;

use Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface;
use Svenbluege\Eventgallery\Vendor\Joomla\Database\ParameterType;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Database\KeptDelete;
use Svenbluege\Component\Eventgallery\Site\Library\FolderType;

defined('ABSPATH') || exit;

/**
 * The record of a Flickr account, as S3AccountRecord is the record of an S3 account: what both
 * platforms store and refuse. Joomla stores it through the table class of its backend
 * (Administrator\Table\FlickraccountTable, Model\FlickraccountModel), WordPress through the records
 * port, which asks this class for the table, the id and the row before the write.
 *
 * - **The texts** lose the blanks at their ends: a key or a token with a blank fails at Flickr.
 * - **A delete keeps an account which Flickr events still use** (keptDelete()): those events would
 *   read no album any more. Joomla's model says the same through Model\AccountDeleteTrait.
 *
 * concepts/accounts.md, "The Flickr accounts".
 */
final class FlickrAccountRecord
{
    /** The table of the Flickr accounts. */
    public const TABLE = '#__eventgallery_flickr_account';

    /** The key of a row. */
    public const KEY = 'id';

    /** The record of a Flickr account, by the name the application stores it under => its table. */
    public const TABLES = ['Flickraccount' => self::TABLE];

    /** The folder type of the events which use an account (Folder\FlickrFolder::ID). */
    public const SOURCE = FolderType::FLICKR;

    /** The column of an event which holds its Flickr account. */
    public const COLUMN = 'flickraccountid';

    /** The sentence of a kept account: a plural with the number of its events and its name. */
    public const KEPT = 'COM_EVENTGALLERY_ACCOUNTS_DELETE_IN_USE';

    /** The sentence when nothing was deleted: every checked account is kept for its events. */
    public const NOTHING = 'COM_EVENTGALLERY_ACCOUNTS_DELETE_NOTHING';

    /** The fields of an account which hold a secret: the form renders them empty, an empty save keeps them. */
    public const SECRETS = ['api_secret', 'auth_token', 'auth_token_secret'];

    /** The texts which lose the blanks at their ends before the write. */
    private const TRIMMED = ['api_key', 'api_secret', 'user_id', 'auth_token', 'auth_token_secret'];

    /** The table of the record of this name; null for a record which is not a Flickr account. */
    public static function table(string $name): ?string
    {
        return self::TABLES[$name] ?? null;
    }

    /** Whether a text can be the id of an account: a whole number. */
    public static function isId(string $id): bool
    {
        return ctype_digit($id);
    }

    /** The row as the table takes it, before the write. */
    public static function prepare(object $row): void
    {
        foreach (self::TRIMMED as $field) {
            $row->$field = trim((string) ($row->$field ?? ''));
        }
    }

    /**
     * The ids to delete and the sentences of the accounts which are kept because Flickr events use
     * them (Database\KeptDelete).
     *
     * @param int[] $ids
     *
     * @return array{0: int[], 1: string[]}
     */
    public static function keptDelete(array $ids): array
    {
        $ids = array_values(array_filter(array_map('intval', $ids)));

        return KeptDelete::split($ids, self::eventsPerAccount(), [self::class, 'name'], self::KEPT);
    }

    /** @return array<int, int> the Flickr events which use an account, by its id */
    public static function eventsPerAccount(): array
    {
        $db = Container::get(DatabaseInterface::class);
        $source = self::SOURCE;
        $query = $db->getQuery(true)
            ->select([$db->quoteName(self::COLUMN, 'account'), 'COUNT(1) AS ' . $db->quoteName('events')])
            ->from($db->quoteName('#__eventgallery_folder'))
            ->where($db->quoteName('foldertypeid') . ' = :type')
            ->where($db->quoteName(self::COLUMN) . ' > 0')
            ->group($db->quoteName(self::COLUMN))
            ->bind(':type', $source, ParameterType::INTEGER);

        $counts = [];
        foreach ($db->setQuery($query)->loadObjectList() as $row) {
            $counts[(int) $row->account] = (int) $row->events;
        }

        return $counts;
    }

    /** The name of an account; '' for an id nobody has. */
    public static function name(int $id): string
    {
        $db = Container::get(DatabaseInterface::class);

        return (string) $db->setQuery($db->getQuery(true)
            ->select($db->quoteName('name'))
            ->from($db->quoteName(self::TABLE))
            ->where($db->quoteName(self::KEY) . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER))
            ->loadResult();
    }
}
