<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Frontend;

use Svenbluege\Component\Eventgallery\Site\Library\Access\ImageAccess;
use Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FolderFactory;
use Svenbluege\Component\Eventgallery\Site\Library\File\File;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\Folder;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\PasswordAttemptLimit;
use Svenbluege\Component\Eventgallery\Site\Library\Page\EventPage;
use Svenbluege\Component\Eventgallery\Site\Library\Page\EventUnlock;
use Svenbluege\Component\Eventgallery\Site\Library\Page\FormAnswer;
use Svenbluege\Component\Eventgallery\Site\Library\Page\Head;
use Svenbluege\Component\Eventgallery\Site\Library\Page\NotFound;
use Svenbluege\Component\Eventgallery\Site\Library\Page\PageResult;
use Svenbluege\Component\Eventgallery\Site\Library\Page\PasswordPage;
use Svenbluege\Component\Eventgallery\Site\Library\Page\Placement;
use Svenbluege\Component\Eventgallery\Site\Library\Page\Redirect;
use Svenbluege\Component\Eventgallery\Site\Library\Page\Refused;
use Svenbluege\Component\Eventgallery\Site\Library\Page\Render;
use Svenbluege\Component\Eventgallery\Site\Library\View\Paging;
use Svenbluege\Eventgallery\WordPress\Addresses\Address;
use Svenbluege\Eventgallery\WordPress\Addresses\PageRequest;
use Svenbluege\Eventgallery\WordPress\Addresses\PlacementRegistry;
use Svenbluege\Eventgallery\WordPress\Platform\WordPressApplication;
use Svenbluege\Eventgallery\WordPress\Plugin;

defined('ABSPATH') || exit;

/**
 * The page of an event on WordPress, and its password form: what the views "event" and
 * "password" of the Joomla component are, with the controller of the event in front of them.
 *
 * An event is shown at an address below a placement page - `<page>/event/<folder>/` below a
 * list of events - or on the page which is its own placement: a page whose content holds
 * `[eventgallery event="<folder>" mode="page"]` (Shortcodes::isThePageOfAnEvent()). The page is
 * assembled by the code the plugin shares with the component (Library\Page\EventUnlock,
 * EventPage, PasswordPage, AccessGate) and printed by its templates (Pages, PageView). This
 * class is the WordPress shell around them:
 *
 * - **The answer** (answer()), registered with the request (Pages::register()) and given on
 *   `wp`, before anything is printed - the cookie of an unlocked event and a redirect need the
 *   headers:
 *
 *   | The request                                             | Answer                                   |
 *   |---------------------------------------------------------|------------------------------------------|
 *   | an event which does not exist or is not published        | NotFound: the 404 of the theme           |
 *   | the form, posted by a page of another site               | 303 to the password form, with the note  |
 *   |                                                          | `again`; nothing is compared, no cookie  |
 *   | the form, posted with a wrong password, or with no       | 303 to the password form, with the note  |
 *   | attempt left                                             | `wrong`; no cookie                       |
 *   | the form, posted with the password                       | the cookie, and 303 to the event         |
 *   | the form, posted with an empty field or for an event     | 303 to the event                         |
 *   | which is open                                            |                                          |
 *   | a link which carries a password, the event locked        | 303 to the password form, which shows it |
 *   | a locked event                                           | 303 to the password form                 |
 *   | an event for roles, a guest                              | 303 to the login, which leads back       |
 *   | an event for roles, a visitor who is not in them         | Refused (403): the page `event/noaccess` |
 *   | a page number while the event is not paged, or behind    | NotFound                                 |
 *   | the last page                                            |                                          |
 *   | the password form of an event which has none: no event,  | NotFound, one answer for all of them     |
 *   | not published, without a password - also one for roles   | (Page\PasswordPage)                      |
 *   | the password form of an event with a password, for roles | 303 to the event, which sends a guest to |
 *   | the visitor is not in                                    | the login and refuses who is outside     |
 *   | the password form of an event the visitor unlocked       | 303 to the event                         |
 *   | anything else                                            | Render: the event, or the form           |
 *
 *   The target of a redirect is never read from the request: it is the address the plugin
 *   writes for the placement page of the request and the event its address names
 *   (Addresses\Address), or the login page of WordPress.
 *
 *   The form of the plugin is a request which was posted with the field `password`. Any
 *   other form somebody posts to the address of an event - the contact form of another
 *   plugin on the page of one event - is not this class's: the request is answered as if it
 *   had asked for the page. (A form of somebody else which names a field `password` is read
 *   as the form of the event; no form of a page of an event should.)
 * - **The password**: the lock of shared code compares it and counts the attempts
 *   (Helper\FolderProtection, Helper\PasswordAttemptLimit: ten wrong passwords an hour from
 *   one address of the network, counted in a table - a visitor who drops his cookies has
 *   the same count). A wrong password sets no cookie. The form has no captcha (decision D25)
 *   and no token of WordPress: a nonce of a guest is the same for every guest, and the form
 *   of the component has none either. What a forged form could do is spend attempts of the
 *   visitor it was sent from, so the form is asked where it comes from, as the form of the
 *   event access page is (Platform\WordPressCsrf): one a page of another site sent is
 *   answered before the lock is asked.
 * - **No cache keeps an answer which depends on the visitor**: every address of an event with
 *   a password or for roles says so on `wp` (PrivatePage), and the answers to a form and the
 *   form itself say it here again.
 * - **The layouts** (LAYOUTS), the six of the component: the image list, the grid, the tiles,
 *   the squares, `pageable` - the image list whose thumbnails link the page of an image
 *   (ImageDisplay) - and `ajaxpaging`, the inline gallery: a strip of small thumbnails beside
 *   a stage with the image a visitor chose. A word which names none of them shows the image
 *   list. A thumbnail opens the lightbox, or links the page of its image where the layout or
 *   the option "Thumbnail link mode" of the site says so (configuration()).
 * - **The inline gallery pages in the browser** (PAGED_IN_THE_BROWSER): its page holds every
 *   image of the event, and the script of the bundle spreads the thumbnails over as many
 *   pages as the window has room for. It asks the server for nothing - no fragment, no
 *   route: what a visitor may see is decided once, for the page, as for every layout. So the
 *   event has one address in this layout whatever the option "Use event paging" says: a page
 *   number behind it is not found, and a size a visitor chose names the event as its
 *   canonical address. The layout asks the view context before each button of its stage
 *   (PageView::offers()): those of the cart are not built, and the share button follows the
 *   rule of the sharing - an event everybody may see, on a site which shares.
 * - **The heading** is the theme's, as on the page of a list: the page tells the document its
 *   title - the name of the event, "No access" for a refused visitor -, and the theme prints
 *   it as the H1 in place of the title of the page of the site (Platform\WordPressDocument).
 *   The heading the templates of the component print for a page of their own is left out:
 *   the view context of a page does not show the snippet of the heading of an event
 *   (PageView::THE_THEMES), and the heading of the page of a refused visitor is taken out of
 *   what was rendered (withoutItsHeading()). A page has one H1, and says its name once. The
 *   option "Event heading" of the component has no say here.
 */
final class EventDisplay implements PageType
{
    /** The shortcodes and blocks which make a page the page of one event. */
    public const SOURCES = [Shortcodes::EVENT, Blocks::EVENT];

    /**
     * The layouts of the page of an event: the six of the component. The first stands in for
     * a word which names none of them.
     */
    public const LAYOUTS = ['imagelist', 'grid', 'tiles', 'square', 'pageable', 'ajaxpaging'];

    /**
     * The layouts whose page holds every image of the event, because their script cuts them
     * into pages in the browser: such an event has one page on the server.
     */
    public const PAGED_IN_THE_BROWSER = ['ajaxpaging'];

    /** @var string|null the folder name of an event its own page could not show */
    private static ?string $noSuchEvent = null;

    /**
     * The options of the page of one event, from the attributes of its shortcode as they are
     * written (Addresses\PlacementRegistry::readWith()).
     *
     * @param array<int|string, string> $attributes
     *
     * @return array<string, string>
     */
    public static function options(array $attributes): array
    {
        [$values] = Shortcodes::attributes(Shortcodes::EVENT_PAGE, $attributes);
        unset($values['event'], $values['mode']);

        return $values;
    }

    /**
     * Whether this class answers a request: an event or its password form, below a list of
     * events, below the page of the categories or on the page of one event. The page of an
     * image is ImageDisplay's.
     */
    public static function answers(PageRequest $request): bool
    {
        if (!\in_array($request->view(), ['event', 'password'], true)) {
            return false;
        }

        return self::isBelowItsPlacement($request);
    }

    /**
     * Whether the placement of a request is one an event and its images stand below: a list of
     * events, the page of the categories (their sources count as a list), or the page of one
     * event of this class.
     */
    public static function isBelowItsPlacement(PageRequest $request): bool
    {
        $source = (string) ($request->placement['source'] ?? '');

        return \in_array($source, EventsList::SOURCES, true)
            || \in_array($source, CategoriesList::SOURCES, true)
            || ($request->placement['view'] === 'event' && \in_array($source, self::SOURCES, true));
    }

    /** The password form, or the page of the event in the layout its answer names. */
    public static function templateFor(PageRequest $request): string
    {
        return $request->view() === 'password' ? 'password/default' : 'event/' . self::LAYOUTS[0];
    }

    /**
     * The answer to a request for an event or its password form; null for every other request.
     */
    public static function answer(PageRequest $request): ?PageResult
    {
        if (!self::answers($request)) {
            return null;
        }
        self::$noSuchEvent = null;

        try {
            $result = $request->view() === 'password' ? self::passwordForm($request) : self::event($request);
        } catch (\Error $error) {
            // an event whose class has not moved into the plugin - its images lie
            // on Flickr or on a shared page - is an event the plugin does not have
            if (Plugin::notInThePlugin($error) === null) {
                throw $error;
            }
            $result = new NotFound('Event Gallery for WordPress cannot show this event yet.');
        }

        if ($result instanceof NotFound && $request->view() === 'event' && self::isItsOwnPage($request) && !$request->isBelowThePage()) {
            // The page of one event whose event is gone or withdrawn is still a page of the
            // site, with whatever else its content holds: it stays, without a gallery, and who
            // may edit it is told (showOnItsPage()). Nothing below it does, and its password
            // form does not: a form which is not found is not found on every page.
            self::$noSuchEvent = $request->folder();

            return null;
        }

        return $result;
    }

    /**
     * What the shortcode or block of a placement prints for a request this class answers: the
     * page of the request, and the notes for who may edit the page.
     *
     * @return array{0: string, 1: string[]} the markup and the notes
     */
    public static function show(PageRequest $request): array
    {
        $notes = [];
        if (self::$noSuchEvent !== null) {
            $notes[] = Notice::noSuchEvent(self::$noSuchEvent);
        }

        $result = $request->result();
        if (!self::answers($request) || !$result instanceof Render) {
            return ['', $notes];
        }

        [$html, $failure] = Pages::html($request, self::templateFor($request));
        if ($failure !== null) {
            $notes[] = Notice::failed($failure);
        }
        if ($html !== '' && $request->view() === 'password') {
            $html = self::withTheSentence($html, $request);
        }
        if ($result instanceof Refused) {
            $html = self::withoutItsHeading($html);
        }

        return [$html, $notes];
    }

    /**
     * What `[eventgallery event="..." mode="page"]` prints: the page of the request where the
     * shortcode is its placement, and nothing anywhere else - the page of an event has its
     * address, its paging and its password form on one page of the site.
     *
     * The block `eventgallery/event` with that mode prints the same (Blocks). Of a block and a
     * shortcode on one page the one which is the placement prints the page - the first in the
     * content (Addresses\PlacementRegistry) -, and the other one shows nothing.
     *
     * @param array<int|string, string> $attributes as WordPress read them
     * @param bool                      $block      whether a block prints the page
     */
    public static function showOnItsPage(array $attributes, bool $block = false): string
    {
        // no gallery in a feed: it has neither the stylesheet nor the script
        if (is_feed()) {
            return '';
        }

        [, $notes] = Shortcodes::attributes(Shortcodes::EVENT_PAGE, $attributes);
        $html = '';

        $request = PageRequest::current();
        $post = get_post();
        $isThePlacement = $request !== null
            && $post instanceof \WP_Post
            && $post->ID === $request->page
            && $request->placement['view'] === 'event'
            && ($request->placement['source'] ?? '') === ($block ? Blocks::EVENT : Shortcodes::EVENT);

        if (!$isThePlacement) {
            $notes[] = $block ? Notice::eventBlockNeedsItsPage() : Notice::eventNeedsItsPage();
        } elseif (($type = Pages::typeOf($request)) !== null) {
            // the event, its password form, or an image below the page
            [$html, $more] = $type::show($request);
            $notes = array_merge($notes, $more);
        }

        return $html . (Notice::isShown() ? Notice::of($notes) : '');
    }

    // ---- the page of an event ------------------------------------------------------------------

    private static function event(PageRequest $request): PageResult
    {
        $application = Container::application();
        $config = self::configuration($request);

        // An event which is not published has no page, whatever the request carries: the lock
        // is not asked about it, so its password cannot be tried either.
        $event = FolderFactory::getInstance()->getFolder($request->folder());
        if (!$event instanceof Folder || $event->isPublished() != 1) {
            return new NotFound(Container::translator()->t('COM_EVENTGALLERY_EVENT_NO_PUBLISHED_MESSAGE'));
        }

        // The form of the event, sent by a page of another site (Platform\WordPressCsrf): it is
        // not the visitor's own, and nothing is compared - no attempt, no cookie. The form says
        // that it has to be sent again, as the form of the event access page does.
        if ($application->method() === 'POST' && WordPressApplication::postedPassword() !== null && !Container::csrf()->check()) {
            $application->doNotCache();

            return Redirect::toUrl(add_query_arg(Address::VAR_NOTE, Address::NOTE_AGAIN, self::address($request, 1, [Address::VAR_FORM => Address::FORM_PASSWORD])));
        }

        // a password of the form, or of a link: the one place it reaches the lock
        $unlock = EventUnlock::attempt();
        $sentOn = $unlock->answer();
        if ($sentOn !== null) {
            $application->doNotCache();

            return self::toThePasswordForm($request, $sentOn);
        }
        if ($application->method() === 'POST' && WordPressApplication::postedPassword() !== null) {
            // the form is answered with a redirect, never with a page: the visitor can go back
            // and reload without sending the password again
            $application->doNotCache();

            return Redirect::toUrl(self::address($request));
        }
        if ($request->password !== '') {
            // the link of a visitor for whom the event is open: no cache keeps its redirect
            $application->doNotCache();
        }

        $placement = self::placement($request, $config);
        $result = (new EventPage(self::layout($config), new EventDisplaySource($placement->view() === 'categories' ? $placement->query('catid') : null)))
            ->assemble($placement);

        if ($result instanceof Refused || !$result instanceof Render) {
            return $result;
        }

        // the inline gallery holds every image and pages in the browser: one page here
        $onePage = \in_array(EventPage::layoutName($result->layout()), self::PAGED_IN_THE_BROWSER, true)
            || !$config->getEventsList()->doEventPaging();

        $paging = $result->property('paging');
        $current = $paging instanceof Paging ? $paging->current() : 1;
        if ($request->number > 1 && ($onePage || $current !== $request->number)) {
            // an event which is not paged has one page, and the assembler lands on the last
            // page for an address behind it
            return new NotFound('The event has no page ' . $request->number . '.');
        }

        // one address for a page: without the size a visitor chose, which counts other pages
        $result->head()->setCanonical($request->limit === null ? self::address($request, $current) : self::address($request));

        $own = self::pageOfItsOwn($request);
        if ($own !== null) {
            // One address for an event: an event which has a page of its own is that page, and
            // below a list it says so - to core and, through the document, to a plugin for
            // search engines. A later page names the same page there only where both cut the
            // event into the same pages; else the page of the event.
            $theirs = PlacementRegistry::configuration((array) PlacementRegistry::of($own))->getEventsList();
            $ours = $config->getEventsList();
            $samePages = $request->limit === null && $theirs->doEventPaging() && (int) $theirs->getMaxImagesPerPage() === (int) $ours->getMaxImagesPerPage();
            self::nameElsewhere($result->head(), Address::url($own, '', '', $samePages ? $current : 1));
        }

        // The picture of a shared link: the cover of the event, as a guest gets it
        // (SharedPicture). Shared code names a picture only where the site shows a sharing
        // button, so a site without one is not asked for its cover a second time.
        if ($config->getSocial()->doUseSocialSharingButton()) {
            $cover = $event->getFiles(0, 1, 1);
            SharedPicture::tell($result->head(), $config, \count($cover) > 0 && $cover[0] instanceof File ? $cover[0] : null);
        }

        return $result;
    }

    /**
     * Where a visitor is sent instead of the page of the event: the password form, as the
     * lock of shared code says it - with the password of a link, which the form shows, and
     * after a password which did not open the event with the note which makes the form say so.
     */
    private static function toThePasswordForm(PageRequest $request, FormAnswer $answer): Redirect
    {
        $url = $answer->redirect()->url();
        if ($url === '') {
            $url = self::address($request, 1, [Address::VAR_FORM => Address::FORM_PASSWORD]);
        }
        if (!$answer->isAccepted()) {
            $url = add_query_arg(Address::VAR_NOTE, Address::NOTE_WRONG, $url);
        }

        return Redirect::toUrl($url);
    }

    // ---- the password form ---------------------------------------------------------------------

    private static function passwordForm(PageRequest $request): PageResult
    {
        // the form of one visitor, with the sentence about his last password
        Container::application()->doNotCache();

        $config = self::configuration($request);

        // Which event has a form is the rule of shared code (Page\PasswordPage): a published
        // event with a password. Every other name - no event, one which is not published,
        // one without a password, one for roles only - is not found, with one answer.
        $result = (new PasswordPage())->assemble(self::placement($request, $config));
        if ($result instanceof Redirect) {
            // an event with a password for roles the visitor is not in: its page says what he
            // gets - the address the plugin writes for it, never a text of the request
            return Redirect::toUrl(self::address($request));
        }
        if (!$result instanceof Render) {
            return $result;
        }

        $event = FolderFactory::getInstance()->getFolder($request->folder());
        if ($event instanceof Folder && ImageAccess::getInstance()->withConfig($config)->canSee($event)->allowed) {
            // nothing to enter: the visitor unlocked the event
            return Redirect::toUrl(self::address($request));
        }

        // the form is no page of its own: the event is. It says `noindex`, as every page
        // of a protected event does - the assembler said it (Page\ProtectedEvent)
        $result->head()->setCanonical(self::address($request));

        return $result;
    }

    /**
     * The form with the sentence about the last password in front of it, inside the container
     * of the page: that no attempt is left - which every view of the form says while the limit
     * holds, so a visitor reads it before he types -, or that the password was not the one of
     * the event. The sentences are those of the component.
     */
    private static function withTheSentence(string $html, PageRequest $request): string
    {
        if (PasswordAttemptLimit::isBlocked()) {
            $sentence = Container::translator()->t('COM_EVENTGALLERY_PASSWORD_TOO_MANY_ATTEMPTS');
            $about = 'attempts';
        } elseif ($request->note === Address::NOTE_WRONG) {
            $sentence = Container::translator()->t('COM_EVENTGALLERY_PASSWORD_FORM_ERROR');
            $about = 'wrong';
        } elseif ($request->note === Address::NOTE_AGAIN) {
            $sentence = Container::translator()->t('COM_EVENTGALLERY_FORM_TOKEN_EXPIRED');
            $about = 'again';
        } else {
            return $html;
        }

        return FormNotice::inFrontOf($html, $about, $sentence);
    }

    // ---- what both share -----------------------------------------------------------------------

    /**
     * The options of the placement of the request, for the page of an event and of an image.
     * A thumbnail of the page of an event opens the lightbox or links the page of its image
     * (the option "Thumbnail link mode": `lightbox`, `singleimagepage`); the two other modes
     * of the component link the event - the page the visitor is on -, and open the lightbox
     * here.
     */
    public static function configuration(PageRequest $request): Main
    {
        $config = PlacementRegistry::configuration($request->placement);
        if (!\in_array($config->getEventsList()->getEventThumbnailLinkMode(), ['lightbox', 'singleimagepage'], true)) {
            $config->set('event_thumb_link_mode', 'lightbox');
        }

        return $config;
    }

    /**
     * The placement of the request as the assemblers ask for it: a list of events, the page of
     * the categories, which says the category it starts at, or the page of one event, which says
     * which event it shows.
     */
    public static function placement(PageRequest $request, Main $config): Placement
    {
        if ($request->placement['view'] === 'event') {
            return Placement::of($request->page, 'event', $config, ['view' => 'event', 'folder' => (string) $request->placement['folder']]);
        }
        if ($request->placement['view'] === 'categories') {
            $root = (int) CategoriesList::rootOf($request->placement);

            return Placement::of($request->page, 'categories', $config, ['view' => 'categories', 'catid' => $root === 0 ? 'root' : $root]);
        }

        return Placement::of($request->page, 'events', $config);
    }

    /**
     * The layout of the page: the option "Layout of an event" of the placement by its name
     * alone, and the image list for a word which names no layout.
     */
    private static function layout(Main $config): string
    {
        $layout = EventPage::layoutName((string) $config->getEventsList()->getEventLayout());
        if ($layout === 'simple') {
            // the name the grid had until 6.0.1
            $layout = 'grid';
        }

        return \in_array($layout, self::LAYOUTS, true) ? $layout : self::LAYOUTS[0];
    }

    /**
     * The address of the event of the request on its placement page, as the plugin writes it:
     * never a text of the request. The event of a page of its own is that page.
     *
     * @param array<string, string> $more Address::VAR_FORM and what goes with it
     */
    private static function address(PageRequest $request, int $number = 1, array $more = []): string
    {
        $event = self::isItsOwnPage($request) ? '' : $request->event;

        return Address::url($request->page, $event, '', $number, null, $more);
    }

    /**
     * The page of the site which is the page of the event of a request below a list: the
     * placement the plugin names for the event wherever no page of the request says where to
     * stay (Platform\WordPressPlacements::ofEvent()), when that is a page of this one event
     * which this class answers (SOURCES). The page of the event and the pages of its images
     * name their canonical address there.
     *
     * @return int|null the id of the page; null for an event without a page of its own, and
     *                  for a request which is not below a list or the page of the categories
     */
    public static function pageOfItsOwn(PageRequest $request): ?int
    {
        if (!\in_array($request->placement['view'], ['events', 'categories'], true) || $request->folder() === '') {
            return null;
        }
        $placement = Container::placements()->ofEvent($request->folder());

        return $placement !== null && ($placement->query['view'] ?? '') === 'event' && \in_array($placement->source ?? '', self::SOURCES, true)
            ? (int) $placement->id
            : null;
    }

    /**
     * Tells the head of a page that its address is another one than the address of the
     * request: its canonical address, and the address somebody shares (`og:url`) where the
     * page named one.
     */
    public static function nameElsewhere(Head $head, string $address): void
    {
        $head->setCanonical($address);
        foreach ($head->told() as $told) {
            if ($told[0] === 'setOpenGraph' && $told[1] === 'og:url') {
                $head->setOpenGraph('og:url', $address);

                return;
            }
        }
    }

    /** Whether the request shows the event of a page of one event. */
    private static function isItsOwnPage(PageRequest $request): bool
    {
        return $request->placement['view'] === 'event'
            && ($request->event === '' || $request->event === (string) $request->placement['folder']);
    }

    /**
     * The page of a refused visitor without the heading its snippet prints
     * (`<h1 class="eg-empty__title">`): the theme prints the title of the page, the same
     * words, as the H1. The page of an image has the same refusal (ImageDisplay).
     */
    public static function withoutItsHeading(string $html): string
    {
        return (string) preg_replace('~\s*<h1 class="eg-empty__title">.*?</h1>~s', '', $html, 1);
    }
}
