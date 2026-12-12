<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Frontend;

use Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FolderFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\Folder;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\FolderList;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\EventCover;
use Svenbluege\Component\Eventgallery\Site\Library\Page\EventsPage;
use Svenbluege\Component\Eventgallery\Site\Library\Page\NotFound;
use Svenbluege\Component\Eventgallery\Site\Library\Page\PageResult;
use Svenbluege\Component\Eventgallery\Site\Library\Page\Placement;
use Svenbluege\Component\Eventgallery\Site\Library\Page\Render;
use Svenbluege\Component\Eventgallery\Site\Library\View\Paging;
use Svenbluege\Eventgallery\WordPress\Addresses\Address;
use Svenbluege\Eventgallery\WordPress\Addresses\PageRequest;
use Svenbluege\Eventgallery\WordPress\Addresses\PlacementRegistry;
use Svenbluege\Eventgallery\WordPress\Plugin;

defined('ABSPATH') || exit;

/**
 * The list of the events of the site on a page of WordPress: what `[eventgallery-events]`
 * shows - the page of the events of the Joomla component, with the page which holds the
 * shortcode in the place of the menu item.
 *
 * The page is assembled by the code the plugin shares with the component
 * (Library\Page\EventsPage) and printed by its templates (Pages, PageView). This class is the
 * WordPress shell around the assembler:
 *
 * - **The options** (options()): the attributes of the shortcode, read by the rules of every
 *   shortcode of the plugin (Shortcodes), laid over the options of the site. The heading of
 *   the page is the theme's - it prints the title of the page -, so the list prints none.
 * - **The answer** (answer()): registered with the request (Pages::register()). It hands the
 *   assembler the list and the paging of WordPress. The list is the one of shared code
 *   (Folder\FolderList) without a category and without tags - a list of the plugin is limited
 *   to neither; the page of the categories shows the events of a category (CategoriesList) -,
 *   and **without the events the plugin cannot show yet** (events()). The
 *   paging counts pages: `.../page/3/`, written by Addresses\Address; a page behind the last
 *   one does not exist, so its address is a 404 and not a copy of the last page. The
 *   canonical address of the page is the address the plugin writes for it.
 * - **Where it is shown** (showOnItsPage()): where the shortcode stands, on the page of the request.
 *   Anywhere else - in a post, a widget, a list of pages - the shortcode shows nothing: the
 *   events have their addresses below a page (decision D12), and a list somewhere else would
 *   page and link through a page which is not the one a visitor reads. The block
 *   `eventgallery/events` (Blocks) is the same list for the block editor: the same options
 *   under the same names, the same placement, printed by showOnItsPage() as well. Of a block and a
 *   shortcode on one page the one which is the placement prints the list. Below the list it
 *   prints the page of the request, whichever kind of page answers it (Pages::typeOf()): an
 *   event, its password form, an image.
 * - **The preview of the editor** (preview()): the list for the attributes of a block which
 *   is being edited, on a page which need not be a placement.
 *
 * **Everybody sees the same list of a placement** but for the events which are limited to
 * roles, which only their roles find in it. An event with a password is listed for everybody,
 * and when the placement hides the cover of such an event, everybody sees the locked cover -
 * also who entered the password (Pages::asEverybody(), decision D17): a page cache may keep
 * the list, and a list never tells the request "do not cache" - the page of a protected
 * event does (PrivatePage).
 */
final class EventsList implements PageType
{
    /** The shortcodes and blocks whose page this class answers. */
    public const SOURCES = [Shortcodes::EVENTS, Blocks::EVENTS];

    /** The page of the events among the templates of the plugin (PageView::PAGES). */
    private const PAGE = 'events/default';

    /** @var string[] the folder names of the events the list of this request left out */
    private static array $leftOut = [];

    /** Whether the events a list leaves out are remembered for the note an editor reads (events()). */
    private static bool $noting = true;

    /**
     * The options of a placement, from the attributes of the shortcode as they are written:
     * the values the shortcode keeps (an attribute it does not know and a value an attribute
     * does not take are no option), and what is WordPress's own - no heading of the list: the
     * title of the page is the H1, and the theme prints it.
     *
     * @param array<int|string, string> $attributes
     *
     * The options of the events below the list are among them (`event_layout`,
     * `use_event_paging`, `max_images_per_page`, `use_back_button`): the page of an event
     * below a list is a page of this placement (EventDisplay).
     *
     * @return array<string, string>
     */
    public static function options(array $attributes): array
    {
        [$values] = Shortcodes::attributes(Shortcodes::EVENTS, $attributes);

        return ['show_page_heading' => '0'] + $values;
    }

    /**
     * Whether this class answers a request: the list of a placement of this class - not an
     * event or an image below the page, not the placement of somebody else.
     */
    public static function answers(PageRequest $request): bool
    {
        return $request->view() === 'events' && \in_array($request->placement['source'] ?? '', self::SOURCES, true);
    }

    public static function templateFor(PageRequest $request): string
    {
        return self::PAGE;
    }

    /**
     * The answer to a request for the list of a placement of this class; null for every other
     * request.
     */
    public static function answer(PageRequest $request): ?PageResult
    {
        if (!self::answers($request)) {
            return null;
        }

        self::$leftOut = [];

        $placement = Placement::of($request->page, 'events', PlacementRegistry::configuration($request->placement));
        $result = Pages::asEverybody(static fn (): PageResult => (new EventsPage(new EventsListSource($request->number, $request->page)))->assemble($placement));

        if (!$result instanceof Render) {
            return $result;
        }
        $shown = $result->property('paging');
        if ($request->number > 1 && (!$shown instanceof Paging || $shown->current() !== $request->number)) {
            // the assembler lands on the last page for an address behind it
            return new NotFound('The list of events has no page ' . $request->number . '.');
        }

        // one address for the page: without a size, which a list does not take from its address
        $result->head()->setCanonical(Address::url($request->page, '', '', $request->number));

        return $result;
    }

    /**
     * The events of a placement in its order: the list of shared code, without the events the
     * plugin cannot show yet - of every category, or of one category (the page of the
     * categories, CategoriesList), with the categories below it where asked. The events left out
     * are remembered for the note an editor reads (leftOut()), unless $noted says no (the cover of
     * a subcategory, whose own page names them):
     * an event whose class is not in the plugin - its images lie on Flickr or on
     * a shared page. The list asks every event what each of its cards asks before it prints
     * the cover, so an event whose card would end at a class the plugin lacks is left out
     * too, and the list stays. It is a class of the application which has not moved into the
     * plugin (Plugin::notInThePlugin()); any other error is one.
     *
     * @param int|string|null $catid     the category: `root` for the events without one, null
     *                                    for every event (Folder\FolderList::events())
     * @param bool            $recursive with the events of the categories below it
     *
     * @return Folder[]
     */
    public static function events(Main $config, int|string|null $catid = null, bool $recursive = false, bool $noted = true): array
    {
        $options = $config->getEventsList();
        $noting = self::$noting;
        self::$noting = $noting && $noted;
        try {
            $events = (new FolderList(null, [self::class, 'eventOf']))->events([], $options->getSortByEvents(), $catid, $recursive, $config->getGeneral()->doShowUserGroupProtectedEventsInList());

            $shown = [];
            foreach ($events as $event) {
                try {
                    // what every card asks of the event before it prints its cover (the cover itself
                    // is the card's to read: no image is looked up here)
                    EventCover::isLocked($event, $options, null);
                    $shown[] = $event;
                } catch (\Error $error) {
                    if (Plugin::notInThePlugin($error) === null) {
                        throw $error;
                    }
                    self::leaveOut((string) $event->getFolderName());
                }
            }
        } finally {
            self::$noting = $noting;
        }

        return $shown;
    }

    /**
     * Runs the assembly of a page whose lists note the events they leave out: what was noted
     * before is forgotten first.
     *
     * @template T
     *
     * @param callable(): T $call
     *
     * @return T
     */
    public static function noting(callable $call)
    {
        self::$leftOut = [];

        return $call();
    }

    private static function leaveOut(string $folder): void
    {
        if (self::$noting) {
            self::$leftOut[] = $folder;
        }
    }

    /**
     * The event of a folder name for the list; null for an event whose class the plugin does
     * not hold.
     */
    public static function eventOf(string $folder): ?Folder
    {
        try {
            $event = FolderFactory::getInstance()->getFolder($folder);
        } catch (\Error $error) {
            if (Plugin::notInThePlugin($error) === null) {
                throw $error;
            }
            self::leaveOut($folder);

            return null;
        }

        return $event instanceof Folder ? $event : null;
    }

    /** @return string[] the folder names of the events the list of this request left out */
    public static function leftOut(): array
    {
        return array_values(array_unique(self::$leftOut));
    }

    /**
     * What the shortcode - or the block (Blocks) - prints: the list of the request where it is
     * the placement of the page, and nothing anywhere else. Who may edit the page reads below it what the
     * shortcode did not take of its attributes, which events the list left out, and why
     * nothing is shown where nothing is.
     *
     * @param array<int|string, string> $attributes as WordPress read them
     * @param bool                      $block      whether a block prints the list: the note
     *                                              which says where a list is shown names
     *                                              no shortcode then
     */
    public static function showOnItsPage(array $attributes, bool $block = false): string
    {
        // no gallery in a feed: it has neither the stylesheet nor the script
        if (is_feed()) {
            return '';
        }

        [, $notes] = Shortcodes::attributes(Shortcodes::EVENTS, $attributes);
        $html = '';

        // The list of the request is printed by what made the page its placement: of a block
        // and a shortcode on one page the first in its content (PlacementRegistry), and the
        // other one shows nothing.
        $request = PageRequest::current();
        $post = get_post();
        $isThePlacement = $request !== null
            && $post instanceof \WP_Post
            && $post->ID === $request->page
            && ($request->placement['source'] ?? '') === ($block ? Blocks::EVENTS : Shortcodes::EVENTS);

        if (!$isThePlacement) {
            $notes[] = $block ? Notice::listBlockNeedsItsPage() : Notice::listNeedsItsPage();
        } elseif (($type = Pages::typeOf($request)) !== null) {
            // the list, or what stands below it: an event, its password form, an image
            [$html, $more] = $type::show($request);
            $notes = array_merge($notes, $more);
        }

        return $html . (Notice::isShown() ? Notice::of($notes) : '');
    }

    /**
     * What the placement prints for the list of the request: the list, and the notes for who
     * may edit the page - which events the list left out.
     *
     * @return array{0: string, 1: string[]} the markup and the notes
     */
    public static function show(PageRequest $request): array
    {
        if (!self::answers($request) || !$request->result() instanceof Render) {
            return ['', []];
        }

        $notes = [];
        [$html, $failure] = Pages::html($request, self::PAGE);
        if ($failure !== null) {
            $notes[] = Notice::failed($failure);
        }
        if (self::leftOut() !== []) {
            $notes[] = Notice::leftOut(self::leftOut());
        }

        return [$html, $notes];
    }

    /**
     * The list as the editor shows it while a block is edited (Blocks::events()): the first
     * page of the list these attributes would show on a page - assembled and printed by the
     * code of the page, for the reader of the preview and, as every list, as for a visitor who
     * unlocked nothing. No request leads to a placement here, and the page which is edited
     * may not be one yet (a draft, a page whose block was added a moment ago): the preview
     * asks neither. The addresses of its cards and of its paging are those of the page as it
     * is saved now - the editor lets nobody follow a link of a preview.
     *
     * @param array<int|string, string> $attributes as a shortcode would carry them
     * @param int                       $pageId     the page which is edited; 0 where the block
     *                                              stands in none (a widget, a template)
     */
    public static function preview(array $attributes, int $pageId): string
    {
        [, $notes] = Shortcodes::attributes(Shortcodes::EVENTS, $attributes);
        self::$leftOut = [];
        $html = '';

        try {
            $placement = Placement::of($pageId, 'events', PlacementRegistry::configuration(['source' => Shortcodes::EVENTS, 'attributes' => $attributes]));
            // the sprite of the icons, whose address the icons learn with the bundle
            Assets::register();
            $html = Pages::asEverybody(static function () use ($pageId, $placement): string {
                $result = (new EventsPage(new EventsListSource(1, $pageId)))->assemble($placement);

                return $result instanceof Render ? (new PageView($result->properties()))->render(self::PAGE) : '';
            });
            if (self::leftOut() !== []) {
                $notes[] = Notice::leftOut(self::leftOut());
            }
        } catch (\Throwable $error) {
            $html = '';
            $notes[] = Notice::failed($error->getMessage() !== '' ? $error->getMessage() : \get_class($error));
        }

        return $html . (Notice::isShown() ? Notice::of($notes) : '');
    }
}
