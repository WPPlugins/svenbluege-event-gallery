<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Sitemap;

use Svenbluege\Eventgallery\Vendor\Joomla\Database\ParameterType;
use Svenbluege\Component\Eventgallery\Site\Library\Common\UserGroups;
use Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FolderTypeFactory;
use Svenbluege\Eventgallery\WordPress\Addresses\Address;
use Svenbluege\Eventgallery\WordPress\Addresses\PlacementRegistry;
use Svenbluege\Eventgallery\WordPress\Plugin;

defined('ABSPATH') || exit;

/**
 * The events a sitemap lists, each with its one address: what core's sitemap, Yoast SEO's and
 * Rank Math's are made of (Sitemaps;
 * source/documentation_internal/decisions/wordpress-seo-and-sitemaps.md).
 *
 * **Which events.** An event is listed when everybody may see it, and it has an address of
 * its own below a list:
 *
 *  1. it is published, and now lies within its publishing window;
 *  2. it has no password (decision D17: a protected event is in no sitemap);
 *  3. everybody is among its user groups - or it names none and everybody is among the
 *     default groups of the options, or those name none either. An event for some roles, or
 *     for everybody who is signed in, is not listed;
 *  4. it has at least one published image which is not only its cover: a list of events shows
 *     no other event (Folder\FolderList);
 *  5. its images lie in a storage whose class the plugin holds: a list leaves an event on
 *     Amazon S3, on Flickr or on a shared page out (Frontend\EventsList), and its address
 *     answers 404;
 *  6. a page of the site shows it: a list of events, or a page of the categories which starts
 *     at the category of the event or above it - every list shows every event; a list of the
 *     plugin is limited to no category and no tags (decision D22), and the page of a category is
 *     no page of its own in a sitemap: an event keeps its one address, without the category. An
 *     event access page is no list: nothing has an address below it -, and
 *  7. no page of the site is the page of this one event.
 *
 * 1 to 3 are what the shared code calls "may everybody see this event"
 * (Access\ImageAccess::canSeeAnonymously()), 4 and 5 what a list of the plugin shows. They
 * are asked of the table in **one statement** which reads three columns of every event that
 * passes 1, 2, 4 and 5 - not of an object per event: a sitemap of 2000 events would be 2000
 * objects, each with statements of its own. Only the user groups (3) are compared here, by
 * the rule of the shared code (Common\UserGroups::includesEverybody(): the key of everybody
 * is compared as PHP compares it, which no statement says the same way). `SitemapTestCase`
 * holds this list against the objects: for every event of the test site the answer here is
 * the answer of `canSeeAnonymously()` and of the list.
 *
 * **Which address.** The one the plugin names wherever it links an event without a page of
 * the request to stay on - a tag in a text, a block, a mail: the address of the placement
 * which shows the event (Platform\WordPressPlacements::ofEvent(), asked with the category of the
 * event: the page of the categories which starts at a category below the root gives the address
 * the canonical address of the event names). That is the page "Galleries" of the site while it
 * shows the event, else the oldest page with a list - and for an event with a page of its own,
 * that page. Such a page is a page of the site: whoever lists the
 * pages lists it, with what its owner said about it to a plugin for search engines, and the
 * sitemap of the events leaves the event out (7) rather than name one address in two
 * sitemaps. An event below two lists has one address here, the first of the rule.
 *
 * **What is not listed**: the later pages of a list and of an event (core, Yoast SEO and Rank
 * Math list an archive once, never its pages), the password form, the pages of the images -
 * an event has hundreds, and none of the three lists the page of an attachment by default;
 * part() is where their addresses would be added -, and no picture of an event (the record
 * says why). Every address which is listed answers a guest with 200 and names itself as its
 * canonical address.
 *
 * The answer is kept for the request: the index of a sitemap and each of its pages ask for
 * the same list. Nothing is kept between two requests.
 */
final class Events
{
    /** @var array<int, array{folder: string, modified: string, page: int}>|null the events of the request, in the order of their ids */
    private static ?array $listed = null;

    /** @var int[]|null the pages of one event which is protected, of the request */
    private static ?array $protectedPages = null;

    /**
     * The events a sitemap lists, the oldest first: a new event is the last entry of the last
     * page, and the pages in front of it stay as they are.
     *
     * @return array<int, array{folder: string, modified: string, page: int}> `modified`: the
     *         moment the event was stored last, in UTC as the database writes a date; '' for
     *         none. `page`: the id of the page the address of the event lies below
     */
    public static function listed(): array
    {
        if (self::$listed !== null) {
            return self::$listed;
        }
        if (!self::hasAList()) {
            // no list of events and no page of the categories: no event has an address of its own
            return self::$listed = [];
        }

        $database = Plugin::database();
        $query = $database->getQuery(true)
            ->select('folder.folder, folder.modified, folder.usergroupids, folder.catid')
            ->from($database->quoteName('#__eventgallery_folder') . ' AS folder')
            ->where('folder.published = 1')
            ->where("(folder.password IS NULL OR folder.password = '')")
            ->where(self::withinItsWindow($database))
            ->where('EXISTS (SELECT 1 FROM ' . $database->quoteName('#__eventgallery_file') . ' AS file'
                . ' WHERE file.folder = folder.folder AND file.published = 1'
                . ' AND (file.ismainimageonly IS NULL OR file.ismainimageonly = 0))')
            ->order('folder.id ASC');

        $notShown = self::storagesNotInThePlugin();
        if ($notShown !== []) {
            $query->where('folder.foldertypeid NOT IN (' . implode(',', $notShown) . ')');
        }

        $defaultGroups = (array) Main::getInstance()->getGeneral()->getDefaultUsergroup();
        $withAPageOfTheirOwn = self::eventsWithAPage();

        $listed = [];
        $pageOf = [];
        foreach ((array) $database->setQuery($query)->loadObjectList() as $row) {
            $folder = (string) $row->folder;
            if (isset($withAPageOfTheirOwn[$folder]) || !self::isForEverybody($row->usergroupids, $defaultGroups)) {
                continue;
            }
            // the page is asked once per category: on most sites one answer for all events
            $category = max(0, (int) $row->catid);
            $page = $pageOf[$category] ??= self::listPage($category);
            if ($page === 0) {
                // no page shows the category of the event: it has no address
                continue;
            }
            $listed[] = ['folder' => $folder, 'modified' => self::moment($row->modified), 'page' => $page];
        }

        return self::$listed = $listed;
    }

    /** How many events a sitemap lists. */
    public static function count(): int
    {
        return \count(self::listed());
    }

    /**
     * One page of the sitemap.
     *
     * @param int $number the page, from 1
     * @param int $size   the entries of a page
     *
     * @return array<int, array{folder: string, loc: string, modified: string}> none for a page
     *         which does not exist
     */
    public static function part(int $number, int $size): array
    {
        $size = max(1, $size);
        if ($number < 1) {
            return [];
        }

        $part = [];
        foreach (\array_slice(self::listed(), ($number - 1) * $size, $size) as $event) {
            $address = Address::url($event['page'], $event['folder']);
            if ($address !== '') {
                // The addresses of the pages of the images would be added here; they are
                // left out on purpose (the record: hundreds per event, thin pages).
                $part[] = ['folder' => $event['folder'], 'modified' => $event['modified'], 'loc' => $address];
            }
        }

        return $part;
    }

    /**
     * The moment the newest of some events was stored, in UTC as the database writes a date;
     * '' when none of them says one.
     *
     * @param array<int, array{modified: string}> $events
     */
    public static function lastModified(array $events): string
    {
        $last = '';
        foreach ($events as $event) {
            if ($event['modified'] > $last) {
                $last = $event['modified'];
            }
        }

        return $last;
    }

    /**
     * A moment of the database as a sitemap writes it: W3C, in UTC. '' for none.
     *
     * @param string $moment in UTC, as the database writes a date
     */
    public static function w3c(string $moment): string
    {
        if ($moment === '') {
            return '';
        }

        try {
            return (new \DateTimeImmutable($moment, new \DateTimeZone('UTC')))->format(DATE_W3C);
        } catch (\Exception $unreadable) {
            return '';
        }
    }

    /**
     * The pages of the site which are the page of one event while that event is protected -
     * by a password, or because not everybody is in its groups. Such a page says "noindex"
     * and no cache keeps it (Frontend\PrivatePage); it is a page of the site, so the sitemaps
     * of core and of the plugins for search engines would list it. A protected event is in no
     * sitemap (decision D17), so they are told to leave these pages out (Sitemaps).
     *
     * A page whose event is gone or not published stays: it is a page of the site without a
     * gallery, and not protected.
     *
     * @return int[] the ids of the pages
     */
    public static function protectedPages(): array
    {
        if (self::$protectedPages !== null) {
            return self::$protectedPages;
        }

        $pagesOf = [];
        foreach (PlacementRegistry::pages() as $pageId => $placement) {
            if ($placement['view'] === 'event' && $placement['folder'] !== '') {
                $pagesOf[(string) $placement['folder']][] = (int) $pageId;
            }
        }
        if ($pagesOf === []) {
            return self::$protectedPages = [];
        }

        $database = Plugin::database();
        $query = $database->getQuery(true)
            ->select('folder.folder, folder.password, folder.usergroupids')
            ->from($database->quoteName('#__eventgallery_folder') . ' AS folder')
            ->whereIn('folder.folder', array_map('strval', array_keys($pagesOf)), ParameterType::STRING);

        $defaultGroups = (array) Main::getInstance()->getGeneral()->getDefaultUsergroup();
        $pages = [];
        foreach ((array) $database->setQuery($query)->loadObjectList() as $row) {
            if ((string) $row->password !== '' || !self::isForEverybody($row->usergroupids, $defaultGroups)) {
                $pages = array_merge($pages, $pagesOf[(string) $row->folder] ?? []);
            }
        }
        sort($pages);

        return self::$protectedPages = $pages;
    }

    /**
     * The next moment the list changes by itself, because the publishing window of an event
     * opens or closes: nobody stores an event then, so nobody tells a plugin which keeps its
     * sitemap (Sitemaps::expire()).
     *
     * @return int a moment as time() counts it; 0 when no window opens or closes any more
     */
    public static function nextChange(): int
    {
        $database = Plugin::database();
        $now = $database->quote(self::now($database));
        $table = $database->quoteName('#__eventgallery_folder');

        $row = $database->setQuery(
            'SELECT (SELECT MIN(publish_up) FROM ' . $table . ' WHERE published = 1 AND publish_up > ' . $now . ') AS opens,'
            . ' (SELECT MIN(publish_down) FROM ' . $table . ' WHERE published = 1 AND publish_down >= ' . $now . ') AS closes'
        )->loadObject();

        $utc = new \DateTimeZone('UTC');
        $moments = [];
        foreach (['opens' => 0, 'closes' => 1] as $column => $later) {
            $moment = (string) ($row->$column ?? '');
            if ($moment === '' || str_starts_with($moment, '0000')) {
                continue;
            }
            try {
                // an event is shown up to the second its window closes at, and from the one it opens at
                $moments[] = (new \DateTimeImmutable($moment, $utc))->getTimestamp() + $later;
            } catch (\Exception $unreadable) {
                continue;
            }
        }

        return $moments === [] ? 0 : min($moments);
    }

    /**
     * The pages of the site the sitemap of the pages leaves out, because they say `noindex`
     * themselves: the page of one event which is protected (protectedPages()), and every
     * event access page - a form which takes a password, and nothing a search result could
     * lead to (Library\Page\EventAccessPage says `noindex, nofollow`) - and every cart page,
     * checkout page and orders page (Frontend\CartDisplay, CheckoutDisplay and OrdersDisplay say the same). Core, Yoast SEO and Rank Math would list all of
     * them: they are published pages (Sitemaps).
     *
     * @return int[] the ids of the pages
     */
    public static function pagesOutOfTheSitemap(): array
    {
        $pages = self::protectedPages();
        foreach (PlacementRegistry::pages() as $pageId => $placement) {
            if (in_array($placement['view'], ['eventaccess', 'cart', 'checkout', 'orders'], true)) {
                $pages[] = (int) $pageId;
            }
        }
        sort($pages);

        return $pages;
    }

    /** The list is read anew: an event or a page changed within this request. */
    public static function forget(): void
    {
        self::$listed = null;
        self::$protectedPages = null;
    }

    /**
     * The page whose list gives the events of a category their address: the placement the
     * plugin names for an event of the category which has no page of its own
     * (Platform\WordPressPlacements::ofEvent()) - the one its canonical address names.
     *
     * @param int $category the category of the event; 0 for none
     *
     * @return int the id of the page; 0 where no list of events and no page of the categories
     *             shows the category
     */
    private static function listPage(int $category): int
    {
        $placement = Container::placements()->ofEvent('', null, $category);

        return $placement !== null && \in_array($placement->query['view'] ?? '', ['events', 'categories'], true) ? (int) $placement->id : 0;
    }

    /** Whether a page of the site holds a list of events or the page of the categories. */
    private static function hasAList(): bool
    {
        foreach (PlacementRegistry::pages() as $placement) {
            if (\in_array($placement['view'], ['events', 'categories'], true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * The events which have a page of their own, as the placements name them: the address of
     * such an event is that page.
     *
     * @return array<string, true> by the folder name
     */
    private static function eventsWithAPage(): array
    {
        $events = [];
        foreach (PlacementRegistry::pages() as $placement) {
            if ($placement['view'] === 'event' && $placement['folder'] !== '') {
                $events[(string) $placement['folder']] = true;
            }
        }

        return $events;
    }

    /**
     * Whether everybody is among the groups of an event - the rule of Folder::isPublicVisible()
     * for the stored value of a row.
     *
     * @param mixed   $stored        the column `usergroupids`: keys of groups, comma separated
     * @param mixed[] $defaultGroups the default groups of the options
     */
    private static function isForEverybody($stored, array $defaultGroups): bool
    {
        if (empty($stored)) {
            return $defaultGroups === [] || UserGroups::includesEverybody($defaultGroups);
        }

        return UserGroups::includesEverybody(explode(',', (string) $stored));
    }

    /**
     * The ids of the kinds of storage whose class has not moved into the plugin: an event of
     * such a kind is shown nowhere (Plugin::notInThePlugin()).
     *
     * @return int[]
     */
    private static function storagesNotInThePlugin(): array
    {
        $missing = [];
        foreach ((array) FolderTypeFactory::getInstance()->getFolderTypes(false) as $type) {
            if (!class_exists((string) $type->getFolderHandlerClassname())) {
                $missing[] = (int) $type->getId();
            }
        }

        return $missing;
    }

    /** The publishing window of the statement: the one of the list of events (Folder\FolderList). */
    private static function withinItsWindow(object $database): string
    {
        $none = $database->quote($database->getNullDate());
        $now = $database->quote(self::now($database));

        return '(folder.publish_up IS NULL OR folder.publish_up = ' . $none . ' OR folder.publish_up <= ' . $now . ')'
            . ' AND (folder.publish_down IS NULL OR folder.publish_down = ' . $none . ' OR folder.publish_down >= ' . $now . ')';
    }

    /** Now, in UTC, as the database writes a date. */
    private static function now(object $database): string
    {
        return (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format($database->getDateFormat());
    }

    /** The moment of a row as the database wrote it; '' for none. */
    private static function moment($stored): string
    {
        $stored = (string) $stored;

        return $stored === '' || str_starts_with($stored, '0000') ? '' : $stored;
    }
}
