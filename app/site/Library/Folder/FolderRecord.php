<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Folder;

use Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface;
use Svenbluege\Eventgallery\Vendor\Joomla\Database\ParameterType;
use Svenbluege\Eventgallery\Vendor\Joomla\Registry\Registry;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FileFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FolderFactory;
use Svenbluege\Component\Eventgallery\Site\Library\File\FileRecord;
use Svenbluege\Component\Eventgallery\Site\Library\FolderType;

defined('ABSPATH') || exit;

/**
 * The rules of the record of an event: what its row in #__eventgallery_folder gets whoever
 * stores it - the form of the backend, the sync, a command -, on every platform.
 *
 * A platform stores a record its own way (Port\RecordsInterface): Joomla through the table
 * class of its backend (Administrator\Table\FolderTable), WordPress through the query builder
 * (Platform\WordPressRecords of the plugin). Until 2026-10-12 the rules of the event were code
 * of the Joomla table, so a platform without that table had none of them. They are here now,
 * and both adapters ask them: an event which the sync makes on WordPress is the row the sync
 * makes on Joomla (documentation_internal/decisions/folder-sync.md).
 *
 * The rules:
 *
 *  - `modified` is the moment the row is stored; a new row which names no `created` gets the
 *    same moment. Both in the time zone PHP runs in, as the table wrote them with date().
 *  - A new row which names no position goes behind the last event (`ordering`), and after it
 *    is stored it makes sure that it shares its position with no other event
 *    (FolderPosition, concepts/event-screens.md "The position of a new event").
 *  - `watermarkid`, `flickraccountid`, `s3accountid` and `catid` are whole numbers: a row
 *    which names none has 0, not NULL.
 *  - A publishing window which was left empty is NULL, not an empty text.
 *  - `attribs` and `metadata` are JSON: a set of values handed over as an array is written as
 *    the registry writes it.
 *
 * Around the write, as hooks which both platforms run (store(), protectAround()):
 *
 *  - before it, **the owner**: `userid` is the visitor of the request when he is signed in
 *    (Port\IdentityInterface). A guest - also the console, where there is no visitor - leaves
 *    what the data say: the sync hands the id of who runs it, a command 0;
 *  - after it, **the protection files** of the folder of the event follow what the event allows
 *    now (Folder::updateVideoProtection()): an event which got a password or groups or was
 *    unpublished denies its videos as well as its images, one everybody may see again hands its
 *    videos out - at once, not with the next sync. An event whose kind of storage the platform
 *    does not carry (its class is not there: an event on S3 in the WordPress plugin) is stored
 *    and its files are left alone.
 *
 * And after the delete of an event, what goes with it (deleteImagesOf()): the folder of its
 * originals (only for a local event), the folder of its thumbnails, and the rows of its images.
 */
final class FolderRecord
{
    /** The table of the events. */
    public const TABLE = '#__eventgallery_folder';

    /** The key of a row. */
    public const KEY = 'id';

    /** The columns which hold a set of values as JSON. */
    private const SETS = ['attribs', 'metadata'];

    /** The columns which are a whole number also where nobody named one. */
    private const WHOLE_NUMBERS = ['watermarkid', 'flickraccountid', 's3accountid', 'catid'];

    /**
     * The data of an event as its row takes them: a set of values which came as an array is
     * the JSON the registry writes.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public static function bind(array $data): array
    {
        foreach (self::SETS as $column) {
            if (isset($data[$column]) && \is_array($data[$column])) {
                $registry = new Registry();
                $registry->loadArray($data[$column]);
                $data[$column] = (string) $registry;
            }
        }

        return $data;
    }

    /**
     * A publishing window which was left empty is no date: NULL.
     */
    public static function check(object $row): void
    {
        foreach (['publish_up', 'publish_down'] as $column) {
            if (empty($row->$column)) {
                $row->$column = null;
            }
        }
    }

    /**
     * What a row gets before it is written: its dates, the position of a new event, its whole
     * numbers. The row is new when it has no id.
     *
     * @param object      $row  the row: a table object of Joomla, or a plain object
     * @param callable    $next fn (): int - the position behind the last event; asked for a
     *                          new row which names no position, and for no other
     * @param string|null $now  the moment, `Y-m-d H:i:s`; now when left out
     *
     * @return bool whether the row is new
     */
    public static function prepare(object $row, callable $next, ?string $now = null): bool
    {
        $now ??= (new \DateTimeImmutable())->format('Y-m-d H:i:s');
        $new = empty($row->{self::KEY});

        self::check($row);

        $row->modified = $now;
        if ($new) {
            if (empty($row->created)) {
                $row->created = $now;
            }
            // behind the last event, if the caller named no position
            if (empty($row->ordering)) {
                $row->ordering = (int) $next();
            }
        }

        foreach (self::WHOLE_NUMBERS as $column) {
            $row->$column = (int) ($row->$column ?? 0);
        }

        return $new;
    }

    /**
     * Stores the row of an event by its rules. Every way to an event ends here - the form, the
     * sync, a command, on Joomla and on WordPress -, so the position of a new event is taken
     * here and nowhere else, and so do the hooks around the write: the owner before it, the
     * protection files after it. In that order: owner, write, position, protection.
     *
     * @param object         $row      the row; it has its id and its position afterwards
     * @param FolderPosition $position the positions of the events
     * @param callable       $write    fn (): bool - writes $row as the platform writes a row,
     *                                 and gives a new row its id
     *
     * @return bool what $write answered: false when the platform did not store the row
     */
    public static function store(object $row, FolderPosition $position, callable $write): bool
    {
        self::own($row);
        $wasPublic = self::publicStates(empty($row->{self::KEY}) ? [] : [$row->{self::KEY}]);

        $new = self::prepare($row, static fn (): int => $position->next());

        if (!$write()) {
            return false;
        }

        if ($new && !empty($row->{self::KEY})) {
            // another request may have read the same last position: the one which stored later gives way
            $row->ordering = $position->claim((int) $row->{self::KEY});
        }

        self::protect([$row->{self::KEY}], $wasPublic);

        return true;
    }

    /**
     * The hook of the protection files for a write which changes several events at once -
     * Publish and Unpublish of the list of events: reads whether each event is public, runs the
     * write, then brings the protection files of each in line with what it is now. They follow
     * also when the write answers false: a write of several rows may have changed some of them.
     *
     * @param array<int|string> $ids   the ids of the events the write changes
     * @param callable          $write fn (): bool - the write
     *
     * @return bool what $write answered
     */
    public static function protectAround(array $ids, callable $write): bool
    {
        $wasPublic = self::publicStates($ids);
        $result = (bool) $write();
        self::protect($ids, $wasPublic);

        return $result;
    }

    /**
     * Deletes an event and what goes with it, for a platform without the model of the Joomla
     * backend: its row through the records port, and when the row is gone deleteImagesOf().
     *
     * @return bool false when the platform refused to delete the row; true also for an id no
     *         event has
     */
    public static function delete(int $id): bool
    {
        $event = self::eventOf($id);
        if (!Container::records()->delete('Folder', $id)) {
            return false;
        }
        if ($event !== null && self::eventOf($id) === null) {
            self::deleteImagesOf((string) $event->folder, (int) $event->foldertypeid);
        }

        return true;
    }

    /**
     * What goes with an event which is deleted, on every platform: the folder of its originals
     * below the folder of the images (only for a local event: for an event of another kind a
     * folder of that name holds other files, for example a local copy of its originals) and the
     * folder of its thumbnails below the folder of the thumbnails - each only when it lies
     * directly below, has a plain name and is no link (FolderName::directlyBelow()); a link
     * inside one is removed and never followed (the disk port) -, then the rows of its images, in one statement. Called after the row of the event
     * is gone: on Joomla Smart Search hears of the delete of the event first, and its plugin of
     * the images still finds their rows.
     *
     * @param string $folder       the folder name of the deleted event
     * @param int    $foldertypeid the kind of storage of the deleted event (FolderType)
     */
    public static function deleteImagesOf(string $folder, int $foldertypeid): void
    {
        $paths = Container::paths();
        $bases = $foldertypeid === FolderType::LOCAL ? [$paths->images(), $paths->thumbnails()] : [$paths->thumbnails()];
        foreach ($bases as $base) {
            $path = FolderName::directlyBelow($base, $folder);
            if ($path !== null) {
                Container::disk()->removeFolder($path);
            }
        }

        $db = Container::get(DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->delete($db->quoteName(FileRecord::TABLE))
            ->where($db->quoteName('folder') . ' = :folder')
            ->bind(':folder', $folder);
        $db->setQuery($query)->execute();

        FileFactory::clear();
    }

    /** The folder name and the kind of storage of the event of an id, null when no event has it. */
    private static function eventOf(int $id): ?object
    {
        $db = Container::get(DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->select($db->quoteName(['folder', 'foldertypeid']))
            ->from($db->quoteName(self::TABLE))
            ->where($db->quoteName(self::KEY) . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER);
        $event = $db->setQuery($query)->loadObject();

        return $event ?: null;
    }

    /**
     * The hook before the write: the owner of the event is the visitor of the request when he is
     * signed in. A guest leaves what the row says.
     */
    public static function own(object $row): void
    {
        $visitor = Container::identity()->current();
        if (!$visitor->isGuest()) {
            $row->userid = $visitor->id();
        }
    }

    /**
     * Whether each event is public before the write, as the application reads it.
     *
     * @param array<int|string> $ids
     *
     * @return array<int, bool> by id; an event which is not there, or whose kind of storage the
     *         platform does not carry, is missing
     */
    private static function publicStates(array $ids): array
    {
        $states = [];
        if ($ids === []) {
            return $states;
        }

        // the factory after clear(): clear() drops the instance, so an older one keeps stale rows
        FolderFactory::clear();
        $factory = FolderFactory::getInstance();
        foreach ($ids as $id) {
            $event = $factory->getCarriedFolderById((int) $id);
            if ($event !== null) {
                $states[(int) $id] = (bool) $event->isPublic();
            }
        }

        return $states;
    }

    /**
     * Brings the protection files of each event in line with what it is now, read anew after the
     * write.
     *
     * @param array<int|string> $ids
     * @param array<int, bool>  $wasPublic by id, as publicStates() answered before the write; null
     *                                     for a new event
     */
    private static function protect(array $ids, array $wasPublic): void
    {
        FolderFactory::clear();
        $factory = FolderFactory::getInstance();
        foreach ($ids as $id) {
            if ((int) $id <= 0) {
                continue;
            }
            // the password, the user groups, the publishing state or window may have changed
            $factory->getCarriedFolderById((int) $id)?->updateVideoProtection($wasPublic[(int) $id] ?? null);
        }
    }
}
