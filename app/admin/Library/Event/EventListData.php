<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Administrator\Library\Event;

use Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface;
use Svenbluege\Eventgallery\Vendor\Joomla\Database\ParameterType;
use Svenbluege\Component\Eventgallery\Administrator\Library\Backend\ListFilterOptions;
use Svenbluege\Component\Eventgallery\Site\Library\Common\UserGroups;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FolderFactory;
use Svenbluege\Component\Eventgallery\Site\Library\File\File;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\FlickrFolder;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\Folder;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\FreeEditionLimit;

defined('ABSPATH') || exit;

/**
 * What the event list shows besides the columns of its rows: what each row shows (rows(), for the
 * list and the picker on every platform), the number of images and the tags of every event on the
 * page (one query each for the page, never one per row; the tags through the taxonomy store), the
 * word of a source, the publishing state with its dates as words of the platform (the dates
 * port), the names of the user groups (the groups port), the numbering of the events the ordering
 * arrows need, and the title of an event as every backend screen shows it (title(), titleOf()).
 * Shared code: it names no platform. See documentation_internal/concepts/event-screens.md.
 */
class EventListData
{
    public const STATE_PUBLISHED = 'published';
    public const STATE_PENDING = 'pending';
    public const STATE_EXPIRED = 'expired';
    public const STATE_UNPUBLISHED = 'unpublished';

    /** The icon of Joomla's icon font for each publishing state, in the event list and the picker. */
    public const STATE_ICONS = [
        self::STATE_PUBLISHED => 'publish',
        self::STATE_PENDING => 'pending',
        self::STATE_EXPIRED => 'expired',
        self::STATE_UNPUBLISHED => 'unpublish',
    ];

    /** A date before this one is no date: old rows store 0000-00-00 00:00:00 for "none". */
    private const EARLIEST_DATE = '1000-01-01 00:00:00';

    /** The width of the thumbnail a row asks for; the cell shows it at 64 x 48. */
    public const COVER_WIDTH = 104;

    /** The format of the day of an event in a row, a key of Joomla's languages (the dates port). */
    public const DAY_FORMAT = 'DATE_FORMAT_LC3';

    /** The format of the start and the finish of a publishing window, with the time. */
    public const WINDOW_FORMAT = 'DATE_FORMAT_LC5';

    /**
     * @var object|null the database (DatabaseInterface); null for the one of the container
     */
    private $db;

    public function __construct(?object $db = null)
    {
        $this->db = $db;
    }

    private function db(): DatabaseInterface
    {
        return $this->db ?? Container::get(DatabaseInterface::class);
    }

    /**
     * What each row shows, prepared once for the page: the folder object, the source, the numbers,
     * the tags, the publishing state and its window as words, the own format set and watermark,
     * the user groups. Numbers and tags come with one query for the page. The view of each
     * platform hands its rows to the template (tmpl/events/default.php, modal.php).
     *
     * The raw values stay beside the words (date, publishUp, publishDown): the template prints
     * the words, and EventListRenderingTest compares it with the template of before, which wrote
     * the words itself.
     *
     * @param array $items     the rows of the statement of the list (EventListQuery)
     * @param bool  $withCover whether to find the main image of every event (the picker has none)
     * @return array<int, array>
     */
    public function rows(array $items, bool $withCover): array
    {
        $folders = array_map(fn($item) => (string)$item->folder, $items);
        $imageCounts = $this->imageCounts($folders);
        $tags = $this->tags(array_map(fn($item) => (int)$item->id, $items));
        $translator = Container::translator();
        $dates = Container::dates();

        /** @var FolderFactory $folderFactory */
        $folderFactory = FolderFactory::getInstance();

        $rows = [];
        foreach ($items as $index => $item) {
            /** @var Folder|null $folder */
            $folder = $folderFactory->getFolder((string)$item->folder);

            $title = self::title($folder, (string)$item->folder);

            $cover = null;
            if ($withCover && $folder !== null) {
                foreach ($folder->getFiles(0, 1, 1) as $file) {
                    /** @var File $file */
                    $cover = $file->getThumbUrl(self::COVER_WIDTH);
                }
            }

            $sourceKey = self::sourceKey($item->foldertypeid);
            // a class the platform does not carry is no instance of anything (the plugin has no Flickr)
            $flickrTitle = ($folder instanceof FlickrFolder) ? trim((string)$folder->getFlickrTitle()) : '';
            $date = empty($item->date) ? '' : (string)$item->date;
            $publishUp = self::windowDate($item->publish_up);
            $publishDown = self::windowDate($item->publish_down);

            $rows[$index] = [
                'id' => (int)$item->id,
                'folder' => (string)$item->folder,
                'title' => $title,
                'flickrTitle' => $flickrTitle !== $title ? $flickrTitle : '',
                'folderObject' => $folder,
                'cover' => $cover,
                'source' => $translator->t($sourceKey ?? 'COM_EVENTGALLERY_EVENTS_SOURCE_UNKNOWN'),
                'sourceId' => (int)$item->foldertypeid,
                'upload' => $folder !== null && $folder->supportsFileUpload(),
                'images' => $imageCounts[(string)$item->folder] ?? 0,
                // what visitors see of an album the free version cuts, null where it shows all
                'imagesShown' => FreeEditionLimit::shownOf((int)$item->foldertypeid, $imageCounts[(string)$item->folder] ?? 0),
                'hits' => (int)$item->hits,
                'category' => (string)($item->category_title ?? ''),
                'tags' => $tags[(int)$item->id] ?? [],
                'state' => self::publishingState($item->published, $item->publish_up, $item->publish_down),
                'publishUp' => $publishUp,
                'publishDown' => $publishDown,
                // the window as the platform writes a moment, '' for none
                'start' => $publishUp !== null ? $dates->format($publishUp, self::WINDOW_FORMAT) : '',
                'finish' => $publishDown !== null ? $dates->format($publishDown, self::WINDOW_FORMAT) : '',
                'cartable' => (int)$item->cartable === 1,
                'password' => (string)($item->password ?? ''),
                'userGroups' => $this->userGroupNames($item->usergroupids),
                'formatSet' => ((int)$item->imagetypesetid > 0 && $item->imagetypeset_name !== null)
                    ? ['id' => (int)$item->imagetypesetid, 'name' => (string)$item->imagetypeset_name, 'published' => (int)$item->imagetypeset_published === 1]
                    : null,
                'watermark' => ((int)$item->watermarkid > 0 && $item->watermark_name !== null)
                    ? ['id' => (int)$item->watermarkid, 'name' => (string)$item->watermark_name]
                    : null,
                'date' => $date,
                // the day of the event as the platform writes it, '' for none
                'day' => $date !== '' ? $dates->format($date, self::DAY_FORMAT) : '',
            ];
        }

        return $rows;
    }

    /**
     * The window of a row as the state toggle of the platform shows it
     * (BackendViewContextInterface::showPublished()): the state, and the start and the finish as
     * words, '' for none.
     *
     * @param array $row a row of rows()
     * @return array{state: string, start: string, finish: string}
     */
    public static function window(array $row): array
    {
        return ['state' => (string)$row['state'], 'start' => (string)($row['start'] ?? ''), 'finish' => (string)($row['finish'] ?? '')];
    }

    /**
     * A translated sentence with one place for a link ("Format set: %s"), as the words before and
     * after the place: the template prints the words through its context and the link as its own
     * markup, where the sentence used to take the markup as its value. A sentence without a place
     * is the words before it.
     *
     * @return array{0: string, 1: string}
     */
    public static function around(string $sentence): array
    {
        foreach (['%s', '%1$s'] as $place) {
            $at = strpos($sentence, $place);
            if ($at !== false) {
                return [substr($sentence, 0, $at), substr($sentence, $at + strlen($place))];
            }
        }

        return [$sentence, ''];
    }

    /**
     * The word of every source, by folder type id, in the order of the filter: the words of the
     * badges, not the names of the folder types ("Local Images", "Google Photos - Shared Page
     * (Experimental)"), which are not translated. The source filter of the list has the same words
     * (Backend\ListFilterOptions).
     *
     * @return array<int, string> language keys
     */
    public static function sourceKeys(): array
    {
        return ListFilterOptions::SOURCES;
    }

    /**
     * @return string|null the language key of the source, null for a folder type the list does not know
     */
    public static function sourceKey($folderTypeId): ?string
    {
        return self::sourceKeys()[(int)$folderTypeId] ?? null;
    }

    /**
     * The title of an event as every backend screen shows it: its title in the language of the
     * backend without tags, else $fallback - its folder name.
     */
    public static function title(?Folder $folder, string $fallback): string
    {
        // without its markup, as the platform takes it away (Joomla strip_tags(), WordPress wp_strip_all_tags())
        $title = $folder !== null ? trim(Container::textFilter()->withoutTags((string)$folder->getDisplayName())) : '';

        return $title !== '' ? $title : $fallback;
    }

    /**
     * The title of the event of a folder name (see title()); the folder name while the event is
     * gone - a download, a report or an order can outlive its event.
     */
    public static function titleOf(string $folder): string
    {
        try {
            $event = FolderFactory::getInstance()->getFolder($folder);
        } catch (\Throwable $e) {
            $event = null;
        }

        return self::title($event, $folder);
    }

    /**
     * What keeps a published event from some of its visitors, for the dialog and the cards of the
     * content tags, where a tag of such an event shows nothing to them: 'password' for an event
     * with a password (until the visitor entered it), 'usergroups' for an event the public user
     * group does not see, '' for none (or no event). The inputs of the access policy
     * (ImageAccess::canSeeAnonymously()), named for an editor.
     */
    public static function protection(?Folder $folder): string
    {
        if ($folder === null) {
            return '';
        }
        if ($folder->hasPassword()) {
            return 'password';
        }

        return $folder->isPublicVisible() ? '' : 'usergroups';
    }

    /**
     * The publishing state of one event as the list shows it (publishingState()), from its row:
     * Folder::isPublished() folds the window into a bool and cannot tell a scheduled event from
     * an unpublished one. 'unpublished' for an event which has no row.
     */
    public function stateOf(Folder $folder): string
    {
        $db = $this->db();
        $id = (int)$folder->getId();
        $query = $db->getQuery(true)
            ->select($db->quoteName(['published', 'publish_up', 'publish_down']))
            ->from($db->quoteName('#__eventgallery_folder'))
            ->where($db->quoteName('id') . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER);
        $row = $db->setQuery($query)->loadObject();

        return $row ? self::publishingState($row->published, $row->publish_up, $row->publish_down) : 'unpublished';
    }

    /**
     * A date of a publishing window, or null for none: NULL, empty and the zero date of older rows.
     */
    public static function windowDate($value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string)$value);

        return ($value === '' || $value < self::EARLIEST_DATE) ? null : $value;
    }

    /**
     * The state the list shows for an event, by the rules of Joomla's jgrid.published: a published
     * event is pending before its start and expired after its finish; an unpublished one is
     * unpublished whatever its dates say.
     *
     * @param mixed       $published   the column published
     * @param string|null $publishUp   UTC, as stored
     * @param string|null $publishDown UTC, as stored
     * @param int|null    $now         a unix time, for tests; now when null
     */
    public static function publishingState($published, $publishUp, $publishDown, ?int $now = null): string
    {
        if ((int)$published !== 1) {
            return self::STATE_UNPUBLISHED;
        }

        $now = $now ?? time();
        $up = self::windowDate($publishUp);
        $down = self::windowDate($publishDown);

        if ($up !== null && $now < self::unixOf($up)) {
            return self::STATE_PENDING;
        }

        if ($down !== null && $now > self::unixOf($down)) {
            return self::STATE_EXPIRED;
        }

        return self::STATE_PUBLISHED;
    }

    /** A moment as the database holds it, in UTC, as a unix time. */
    private static function unixOf(string $moment): int
    {
        return (new \DateTimeImmutable($moment, new \DateTimeZone('UTC')))->getTimestamp();
    }

    /**
     * Whether the events have to be numbered before an arrow can move one: Joomla's move swaps the
     * ordering of two neighbours, which does nothing for two events with the same number, and an
     * event with the number 0 cannot go lower - the column is unsigned.
     *
     * @param array<int, object> $sequence rows with id and ordering, see EventsModel::getOrderingSequence()
     */
    public static function needsNumbering(array $sequence): bool
    {
        $seen = [];
        foreach ($sequence as $row) {
            if ($row->ordering === null || (int)$row->ordering < 1) {
                return true;
            }
            $ordering = (int)$row->ordering;
            if (isset($seen[$ordering])) {
                return true;
            }
            $seen[$ordering] = true;
        }

        return false;
    }

    /**
     * The numbers 1..n for the events in the order the list shows them: the first event of a list
     * sorted descending gets the highest number, of an ascending list the lowest. The order the
     * site owner saw stays as it was.
     *
     * @param array<int, object> $sequence rows with id and ordering, in the order of the list
     * @return array<int, int> id => new ordering
     */
    public static function numbering(array $sequence, string $direction): array
    {
        $count = count($sequence);
        $ascending = strtoupper($direction) === 'ASC';
        $numbers = [];

        foreach (array_values($sequence) as $index => $row) {
            $numbers[(int)$row->id] = $ascending ? $index + 1 : $count - $index;
        }

        return $numbers;
    }

    /**
     * The number of images of every folder, as the list and the frontend count them: published
     * images, without those which only serve as the main image.
     *
     * @param string[] $folders folder names
     * @return array<string, int> folder => number of images, 0 for a folder without any
     */
    public function imageCounts(array $folders): array
    {
        $counts = array_fill_keys($folders, 0);
        if ($folders === []) {
            return $counts;
        }

        $db = $this->db();
        $query = $db->getQuery(true)
            ->select([$db->quoteName('folder'), 'COUNT(1) AS ' . $db->quoteName('images')])
            ->from($db->quoteName('#__eventgallery_file'))
            ->whereIn($db->quoteName('folder'), array_values($folders), ParameterType::STRING)
            ->where($db->quoteName('published') . ' = 1')
            ->where('(' . $db->quoteName('ismainimageonly') . ' IS NULL OR ' . $db->quoteName('ismainimageonly') . ' = 0)')
            ->group($db->quoteName('folder'));

        foreach ($db->setQuery($query)->loadObjectList() as $row) {
            $counts[$row->folder] = (int)$row->images;
        }

        return $counts;
    }

    /**
     * The published tags of every event, in the order of the tag tree (the taxonomy store).
     *
     * @param int[] $eventIds
     * @return array<int, string[]> event id => tag titles
     */
    public function tags(array $eventIds): array
    {
        return Container::taxonomyStore()->tagsOfEvents($eventIds);
    }

    /**
     * The names of the user groups an event is restricted to, in the order of the groups of the
     * platform (the groups port); none for an event every visitor sees (no group, or the group of
     * everybody among them, as the access decides: Common\UserGroups). The keys are read as the
     * access reads them, so the badge says what the access decides: a part which is no key of a
     * group (" 2", a role nobody has) names nobody and is left out.
     *
     * @param string|null $userGroupIds the column usergroupids, comma separated
     * @return string[]
     */
    public function userGroupNames($userGroupIds): array
    {
        $keys = array_values(array_filter(explode(',', (string)$userGroupIds)));
        if ($keys === [] || UserGroups::includesEverybody($keys)) {
            return [];
        }

        $names = [];
        foreach (Container::groups()->all() as $group) {
            if (in_array((string)$group['id'], $keys, true)) {
                $names[] = $group['title'];
            }
        }

        return $names;
    }
}
