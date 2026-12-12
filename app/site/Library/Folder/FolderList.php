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
use Svenbluege\Component\Eventgallery\Site\Library\Access\ImageAccess;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FileFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FolderFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\TagsFactory;
use Svenbluege\Component\Eventgallery\Site\Library\File\File;

defined('ABSPATH') || exit;

/**
 * The lists a visitor browses: the events of the site, and the latest images of the events
 * everybody may see. One statement each, on every platform - until 2026-10-12 the two were the
 * body of Site\Model\EventsModel, the model of the Joomla shell, which now asks this class and
 * keeps the cache of Joomla around the call
 * (documentation_internal/decisions/page-assemblers.md).
 *
 * **The events** (events()). An event is listed when
 *
 *  - it is published and now lies within its publishing window - the window is stored in UTC,
 *    and now is the moment of the request in UTC, written as the database writes a date;
 *  - it has at least one published image which is not only its cover (`ismainimageonly`): an
 *    event without one is no row of the statement;
 *  - it is in the category the list is limited to - or, when the caller says so, in a category
 *    below it, which the taxonomy port names (Port\TaxonomyInterface::categoriesBelow());
 *  - the visitor of the request may see it: its user groups, or those of the options
 *    (Folder::isVisible()) - unless the caller lists the events for user groups, too;
 *  - it has one of the tags the list is limited to (Folder::checkTags()).
 *
 * The first three are the statement, the last two are asked of every event the statement
 * returned: the list is whole before a caller cuts a page out of it (part()), which is how a
 * page knows how many events there are.
 *
 * **A row without an event is left out.** The events come from FolderFactory, which answers
 * from the rows of the table it read once per request; an event which is created or deleted
 * between that moment and the statement of the list is in one of the two only, and the factory
 * answers null for it. Until 2026-10-12 the page ended there with "Call to a member function
 * isVisible() on null" (documentation_internal/decisions/frontend-lists-and-layouts.md).
 *
 * **An event with a password is listed** like any other: the list of events says that it is
 * there. What it hands out is the event - its name, its date, its texts, its images -, and it is
 * the caller which shows no more of a locked event than its page may: the snippets of the lists
 * print the locked cover in place of the first image where the options hide it or the visitor
 * would not get it from the thumbnail routes (Helper\EventCover::isLocked()). **An
 * event which is limited to user groups is not listed** for a visitor outside them, unless the
 * caller asks for it ($includeUserGroupProtectedEvents): then it is listed as an event with a password is, and its
 * page sends a guest to the login and refuses a signed-in visitor (Page\AccessGate).
 *
 * **The order.** Events which share what the list is sorted by come in the order of their
 * position, and events which share their position (rows of older versions, see FolderPosition)
 * in the order of their id, the newer one first - as the event list of the backend shows them.
 * Without the id the database decided, and not the same way for every query
 * (decisions/event-and-image-screens.md). The folder name is unique and needs no
 * second column.
 *
 * **The latest images** (latestImages()) are the images of the events everybody may see
 * (ImageAccess::canSeeAnonymously()) - never an image of an event with a password or of an
 * event for user groups, also not for a visitor who entered the password or who is in the
 * groups. The list is the same for every visitor.
 */
final class FolderList
{
    /** The order of the positions, the order of the backend list: what every other order of the events falls back to. */
    private const BY_POSITION = 'folder.ordering DESC, folder.id DESC';

    /** What a list of events can be sorted by => the ORDER BY of its statement. Anything else is `ordering`. */
    private const EVENT_ORDERS = [
        'ordering' => self::BY_POSITION,
        'date_asc' => 'folder.date ASC, ' . self::BY_POSITION,
        'date_desc' => 'folder.date DESC, ' . self::BY_POSITION,
        'name_asc' => 'folder.folder ASC',
        'name_desc' => 'folder.folder DESC',
        'hits_asc' => 'folder.hits ASC, ' . self::BY_POSITION,
        'hits_desc' => 'folder.hits DESC, ' . self::BY_POSITION,
        'random' => 'RAND()',
    ];

    /**
     * What the latest images can be sorted by => the ORDER BY of their statement. Images of the
     * same moment come by the position of their event, then by its id, then by the file name.
     * Anything else is no order at all: the images as the database returns them.
     */
    private const IMAGE_ORDERS = [
        'date_asc' => 'file.creation_date ASC, folder.date ASC, folder.ordering DESC, folder.id DESC, file.file ASC',
        'date_desc' => 'file.creation_date DESC, folder.date DESC, folder.ordering DESC, folder.id DESC, file.file ASC',
        'name_asc' => 'file.file ASC',
        'name_desc' => 'file.file DESC',
        'random' => 'RAND()',
    ];

    /** The orders by the day an image was taken: an image without that day is no latest image. */
    private const IMAGE_ORDERS_BY_DATE = ['date_asc', 'date_desc'];

    private ?\DateTimeImmutable $now;

    /** @var null|callable(string): ?Folder */
    private $eventOf;

    /**
     * @param \DateTimeImmutable|null       $now     the moment the publishing windows are compared with;
     *                                               the moment of the call unless a test names one
     * @param null|callable(string): ?Folder $eventOf the event of a folder name for the list of
     *        the events, where a platform cannot make every event: it answers null for one it
     *        cannot, and the list leaves that event out (the WordPress plugin, which does not
     *        hold the events of every storage yet). Without it the factory of the events makes
     *        each of them, as it always did
     */
    public function __construct(?\DateTimeImmutable $now = null, ?callable $eventOf = null)
    {
        $this->now = $now;
        $this->eventOf = $eventOf;
    }

    /** @return string[] what a list of events can be sorted by; the first is the order of the positions */
    public static function eventOrders(): array
    {
        return array_keys(self::EVENT_ORDERS);
    }

    /** @return string[] what the latest images can be sorted by */
    public static function imageOrders(): array
    {
        return array_keys(self::IMAGE_ORDERS);
    }

    /**
     * The events the visitor of the request may see in a list, all of them, in their order.
     *
     * @param array|null      $tags          the tags the list is limited to - ids, or tags with a
     *                                       `tag_id`; an empty value is no limit
     * @param string|null     $sortAttribute one of eventOrders(); anything else is `ordering`
     * @param int|string|null $catid         the category the list is limited to; null, 0 and ''
     *                                       are no limit ('0' and a word are the category 0)
     * @param bool            $recursive     whether the events of the categories below it are listed, too
     * @param bool            $includeUserGroupProtectedEvents whether events limited to user
     *                                       groups the visitor is not in are listed, too (the
     *                                       option *Show user group protected events in the list*)
     *
     * @return Folder[]
     */
    public function events($tags = [], $sortAttribute = 'ordering', $catid = null, $recursive = false, bool $includeUserGroupProtectedEvents = false): array
    {
        $db = $this->database();
        $query = $db->getQuery(true)
            ->select('folder.*, count(1) AS ' . $db->quoteName('overallCount'))
            ->from($db->quoteName('#__eventgallery_folder') . ' AS folder')
            ->join('', $db->quoteName('#__eventgallery_file') . ' AS file ON folder.folder = file.folder and file.published=1')
            ->where('(file.ismainimageonly IS NULL OR file.ismainimageonly=0)')
            ->where('folder.published=1')
            ->group('folder.id');

        $categories = $this->categories($catid, $recursive);
        $placeholders = [];
        foreach (array_keys($categories) as $index) {
            $placeholders[] = ':catid' . $index;
            // a parameter is bound to the variable, not to its value: each to its own element
            $query->bind(':catid' . $index, $categories[$index]);
        }
        if ($placeholders !== []) {
            $query->where('catid in (' . implode(',', $placeholders) . ') ');
        }

        $nullDate = $db->getNullDate();
        $nowDate = $this->now($db);

        $query->bind(':nulldateup', $nullDate);
        $query->bind(':nulldatedown', $nullDate);
        $query->bind(':nowdateup', $nowDate);
        $query->bind(':nowdatedown', $nowDate);

        $query->where('(folder.publish_up is null OR folder.publish_up = :nulldateup OR folder.publish_up <= :nowdateup)')
            ->where('(folder.publish_down is null OR folder.publish_down = :nulldatedown OR folder.publish_down >= :nowdatedown)');

        $query->order(\is_string($sortAttribute) && isset(self::EVENT_ORDERS[$sortAttribute]) ? self::EVENT_ORDERS[$sortAttribute] : self::BY_POSITION);

        $rows = $db->setQuery($query)->loadObjectList();
        if (empty($rows)) {
            return [];
        }

        // the tags of all events in one question of the platform, not one per event
        TagsFactory::getInstance()->prefillCache(array_map(static fn ($row) => $row->id, $rows));

        $factory = FolderFactory::getInstance();
        $events = [];
        foreach ($rows as $row) {
            $event = $this->eventOf !== null
                ? ($this->eventOf)((string) $row->folder)
                : $factory->getFolder($row->folder);
            // No event for a row: the platform cannot make it ($eventOf), or the factory does not
            // know it. The factory answers from the rows of the table it read once in this
            // request, and this statement reads the table at another moment: an event which is
            // created or deleted in between - the backend beside a visitor - is in one of the two
            // and not in the other. The list leaves it out; the next request has it, or has not.
            if ($event === null) {
                continue;
            }
            if (($includeUserGroupProtectedEvents || $event->isVisible()) && $event->checkTags($tags)) {
                $events[] = $event;
            }
        }

        return $events;
    }

    /**
     * The latest images of the events everybody may see, at most $limit of them.
     *
     * The statement has no limit: which images are left when the events for user groups and
     * the events without one of the tags are taken out is known after it, so it returns the
     * images of every event without a password, and the loop ends at the limit.
     *
     * @param int|string      $limit         how many images; the loop looks at the limit after it
     *                                       took an image, so 0 is one image, as it always was
     * @param array|null      $tags          as for events()
     * @param string|null     $sortAttribute one of imageOrders(); anything else is no order
     * @param int|string|null $catid         as for events()
     * @param bool            $recursive     as for events()
     *
     * @return File[]
     */
    public function latestImages($limit = 0, $tags = [], $sortAttribute = 'ordering', $catid = null, $recursive = false): array
    {
        $db = $this->database();
        $query = $db->getQuery(true)
            ->select('folder.*, file.file, file.creation_date')
            ->from($db->quoteName('#__eventgallery_folder') . ' AS folder')
            ->join('', $db->quoteName('#__eventgallery_file') . ' AS file ON folder.folder = file.folder and file.published=1')
            ->where('(file.ismainimageonly IS NULL OR file.ismainimageonly=0)')
            ->where('folder.published=1')
            // no event with a password; the user groups are checked below
            ->where("(folder.password IS NULL OR folder.password = '')");

        $categories = $this->categories($catid, $recursive);
        $placeholders = [];
        foreach (array_keys($categories) as $index) {
            $placeholders[] = ':imgcatid' . $index;
            // each parameter to its own element: bound to one variable of a loop, all of them
            // had the value of the last category (until 7.0.0 the latest images of a category
            // with its subcategories were those of the last subcategory)
            $query->bind(':imgcatid' . $index, $categories[$index]);
        }
        if ($placeholders !== []) {
            $query->where('catid in (' . implode(',', $placeholders) . ') ');
        }

        $nullDate = $db->getNullDate();
        $nowDate = $this->now($db);

        $query->bind(':nulldate', $nullDate);
        $query->bind(':nowdate', $nowDate);

        $query->where('(folder.publish_up is null OR folder.publish_up = :nulldate OR folder.publish_up <= :nowdate)')
            ->where('(folder.publish_down is null OR folder.publish_down = :nulldate OR folder.publish_down >= :nowdate)');

        if (\is_string($sortAttribute) && isset(self::IMAGE_ORDERS[$sortAttribute])) {
            $query->order(self::IMAGE_ORDERS[$sortAttribute]);
            if (\in_array($sortAttribute, self::IMAGE_ORDERS_BY_DATE, true)) {
                $query->where('file.creation_date is not null and file.creation_date != ""');
            }
        }

        $rows = $db->setQuery($query)->loadObjectList();
        if (empty($rows)) {
            return [];
        }

        $factory = FileFactory::getInstance();
        $access = ImageAccess::getInstance();
        $files = [];
        foreach ($rows as $row) {
            $file = $factory->getFile($row->folder, $row->file);
            if (\is_object($file) && \is_object($file->getFolder()) && $access->canSeeAnonymously($file->getFolder())->allowed && $file->getFolder()->checkTags($tags)) {
                $files[] = $file;
            }
            if (\count($files) >= $limit) {
                break;
            }
        }

        return $files;
    }

    /**
     * A part of a list, as a page or a module shows it: from $start on, at most $limit of it.
     * A start below zero or none is the beginning, a limit of zero or below is no limit - the
     * modules ask with a start of -1, and "all events" is a page size of -1.
     *
     * @param array           $list
     * @param int|string|null $start
     * @param int|string|null $limit
     */
    public static function part(array $list, $start, $limit): array
    {
        if ($start == null || $start < 0) {
            $start = 0;
        }

        return \array_slice($list, (int) $start, $limit <= 0 ? null : (int) $limit);
    }

    /**
     * The categories a list is limited to: the category itself and, when the events of the
     * categories below it are listed too, those the platform names - every depth, and only
     * the categories the visitor may see.
     *
     * @param int|string|null $catid
     * @param bool            $recursive
     *
     * @return int[] none when the list is not limited to a category
     */
    private function categories($catid, $recursive): array
    {
        // null, 0 and '' are no category; '0' and a word ('root') are the category 0, as they always were
        if (null == $catid) {
            return [];
        }

        $categories = [(int) $catid];
        if ($recursive) {
            foreach (Container::taxonomy()->categoriesBelow((int) $catid) as $below) {
                $categories[] = (int) $below;
            }
        }

        return $categories;
    }

    /** Now, in UTC, as the database writes a date: what Joomla\CMS\Date\Date::toSql() gave the model. */
    private function now(object $db): string
    {
        $utc = new \DateTimeZone('UTC');
        $now = $this->now !== null ? $this->now->setTimezone($utc) : new \DateTimeImmutable('now', $utc);

        return $now->format($db->getDateFormat());
    }

    /** @return DatabaseInterface */
    private function database(): object
    {
        return Container::get(DatabaseInterface::class);
    }
}
