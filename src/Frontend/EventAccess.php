<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Frontend;

use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FolderFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\Folder;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\FolderProtection;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\PasswordAttemptLimit;
use Svenbluege\Component\Eventgallery\Site\Library\Page\EventAccessEntry;
use Svenbluege\Component\Eventgallery\Site\Library\Page\EventAccessPage;
use Svenbluege\Component\Eventgallery\Site\Library\Page\NotFound;
use Svenbluege\Component\Eventgallery\Site\Library\Page\PageResult;
use Svenbluege\Component\Eventgallery\Site\Library\Page\Placement;
use Svenbluege\Component\Eventgallery\Site\Library\Page\Redirect;
use Svenbluege\Component\Eventgallery\Site\Library\Page\Render;
use Svenbluege\Eventgallery\WordPress\Addresses\Address;
use Svenbluege\Eventgallery\WordPress\Addresses\PageRequest;
use Svenbluege\Eventgallery\WordPress\Addresses\PlacementRegistry;
use Svenbluege\Eventgallery\WordPress\Platform\WordPressApplication;
use Svenbluege\Eventgallery\WordPress\Plugin;

defined('ABSPATH') || exit;

/**
 * The event access page on WordPress: the page a photographer hands out together with a
 * password. A visitor enters the password and is taken to the event it belongs to, without
 * knowing its address - what the view "eventaccess" of the Joomla component is, with its
 * controller in front of it.
 *
 * The page is a page of the site which holds `[eventgallery-access]` or the block
 * `eventgallery/access` (a placement which shows no event, Addresses\PlacementRegistry). What
 * a password opens and where the visitor goes with it is decided by the code the plugin shares
 * with the component (Library\Page\EventAccessEntry, EventAccessPage), and the page is printed
 * by its templates (`eventaccess/default`, `eventaccess/choose`; Pages, PageView). This class
 * is the WordPress shell around them:
 *
 * - **The answer** (answer()), registered with the request (Pages::register()) and given on
 *   `wp`, before anything is printed - a cookie and a redirect need the headers:
 *
 *   | The request                                           | Answer                                        |
 *   |-------------------------------------------------------|-----------------------------------------------|
 *   | the page                                              | Render: the form                              |
 *   | the form, posted from another site                    | 303 to the form, note `again`; nothing is     |
 *   |                                                       | compared, no attempt, no cookie               |
 *   | the form, posted with an empty field                  | 303 to the form, note `empty`; no attempt     |
 *   | the form, posted with a password which opens nothing, | 303 to the form, note `wrong`; no cookie      |
 *   | or with no attempt left                               |                                               |
 *   | the form, posted with a password which opens one event | the cookie, and 303 to the page of the event |
 *   | ... which opens several events                        | the cookie, and 303 to the chooser            |
 *   | the chooser (`?eventgallery_form=choose`)             | Render: the events the cookie proves; without |
 *   |                                                       | one, 303 to the form                          |
 *   | anything below the page (an event, a page number)     | NotFound                                      |
 *   | the page behind a password of WordPress, not entered  | nothing: WordPress shows its own form         |
 *
 *   The target of a redirect is never read from the request: it is the address of the page
 *   of the request, or the address the plugin writes for an event the password opened
 *   (Platform\WordPressUrlBuilder).
 * - **Where an event is shown** is the rule every address of an event follows
 *   (Platform\WordPressPlacements::ofEvent()): the page of that one event, else the page
 *   "Galleries", else the oldest page with a list. **An event which no page of the site shows
 *   cannot be opened here**: it is no candidate for a password (candidates()), so its
 *   password is answered as a wrong one and unlocks nothing, and the chooser never offers it.
 *   Neither is an event the plugin cannot show - its images lie on Flickr or
 *   on a shared page. Who may edit the page is told when no page of the site shows events.
 * - **The password** is taken as it was typed (WordPressApplication::postedPassword()) and
 *   compared by shared code with every candidate, each asked first whether the visitor may
 *   see it at all - an event which is not published, outside its publishing window or for
 *   other roles is never compared. The attempts are those of the password form of an event:
 *   one budget, counted by the address of the visitor in a table.
 * - **A form another site forged** is refused by what the browser says about the request
 *   (Platform\WordPressCsrf); the form carries no token and no captcha (decision D25).
 * - **The page cache.** The page with the empty form is the same for every visitor and may be
 *   kept. Everything else says "do not keep me": the answer to a form, the form with a note,
 *   the form of a visitor who has no attempt left, and the chooser.
 * - **The heading** is the theme's: the title of the page of the site. The templates print
 *   none (`show_page_heading` is off, options()).
 * - **Search engines** are told not to index the page or the chooser (Page\EventAccessPage
 *   says so to the document, which hands it to WordPress and to a plugin for search engines).
 */
final class EventAccess implements PageType
{
    /** The shortcode and the block which make a page the event access page. */
    public const SOURCES = [Shortcodes::ACCESS, Blocks::ACCESS];

    /** The internal address of the event access page, as shared code names it. */
    private const LANDING_PAGE = 'index.php?option=com_eventgallery&view=eventaccess';

    /** @var bool|null whether the visitor of the request has no attempt left; null: not asked yet */
    private static ?bool $blocked = null;

    /**
     * The options of the page, from the attributes of its shortcode as they are written: the
     * values the shortcode keeps, and no heading - the title of the page is the H1, and the
     * theme prints it.
     *
     * @param array<int|string, string> $attributes
     *
     * @return array<string, string>
     */
    public static function options(array $attributes): array
    {
        [$values] = Shortcodes::attributes(Shortcodes::ACCESS, $attributes);

        return ['show_page_heading' => '0'] + $values;
    }

    /** Whether this class answers a request: one which leads to an event access page. */
    public static function answers(PageRequest $request): bool
    {
        return $request->placement['view'] === 'eventaccess' && \in_array($request->placement['source'] ?? '', self::SOURCES, true);
    }

    /** The form, or the chooser. */
    public static function templateFor(PageRequest $request): string
    {
        return $request->form === Address::FORM_CHOOSE ? 'eventaccess/choose' : 'eventaccess/default';
    }

    /**
     * The answer to a request for the event access page; null for every other request.
     */
    public static function answer(PageRequest $request): ?PageResult
    {
        if (!self::answers($request)) {
            return null;
        }
        self::$blocked = null;
        if (post_password_required($request->page)) {
            // A page of WordPress behind a password shows its own form in place of its
            // content: the visitor has not reached the form of the plugin, and it takes nothing
            return null;
        }
        if ($request->isBelowThePage()) {
            // nothing stands below an event access page, whatever the variables of a request say
            return new NotFound('Nothing stands below an event access page.');
        }

        $application = Container::application();
        if ($application->method() === 'POST' && WordPressApplication::postedPassword() !== null) {
            // the form of the plugin; a form of somebody else on the page is not this class's
            return self::entry($request);
        }

        $placement = Placement::of($request->page, 'eventaccess', PlacementRegistry::configuration($request->placement));

        if ($request->form === Address::FORM_CHOOSE) {
            // what one visitor unlocked a moment ago
            $application->doNotCache();
            $result = (new EventAccessPage(EventAccessPage::CHOOSE, [self::class, 'eventOf']))->assemble($placement);
            if (!$result instanceof Render) {
                // nothing to choose from: the form
                return Redirect::toUrl(self::address($request));
            }
        } else {
            if ($request->note !== '' || self::isBlocked()) {
                // the form with a sentence for one visitor
                $application->doNotCache();
            }
            $result = (new EventAccessPage('default'))->assemble($placement);
        }

        if ($result instanceof Render) {
            // one address for a search engine which looks anyway: the page, without what a form left behind
            $result->head()->setCanonical(self::address($request));
        }

        return $result;
    }

    /**
     * What the shortcode - or the block (Blocks) - prints: the page of the request where it is
     * the placement of the page, and nothing anywhere else. Who may edit the page reads below
     * it what the shortcode did not take of its attributes, and that a password leads nowhere
     * while no page of the site shows events.
     *
     * @param array<int|string, string> $attributes as WordPress read them
     * @param bool                      $block      whether a block prints the page
     */
    public static function showOnItsPage(array $attributes, bool $block = false): string
    {
        // no form in a feed: it has neither the stylesheet nor an address to be sent from
        if (is_feed()) {
            return '';
        }

        [, $notes] = Shortcodes::attributes(Shortcodes::ACCESS, $attributes);
        $html = '';

        $request = PageRequest::current();
        $post = get_post();
        $isThePlacement = $request !== null
            && $post instanceof \WP_Post
            && $post->ID === $request->page
            && $request->placement['view'] === 'eventaccess'
            && ($request->placement['source'] ?? '') === ($block ? Blocks::ACCESS : Shortcodes::ACCESS);

        if (!$isThePlacement) {
            $notes[] = $block ? Notice::accessBlockNeedsItsPage() : Notice::accessNeedsItsPage();
        } elseif (($type = Pages::typeOf($request)) !== null) {
            [$html, $more] = $type::show($request);
            $notes = array_merge($notes, $more);
        }

        return $html . (Notice::isShown() ? Notice::of($notes) : '');
    }

    /**
     * What the placement prints for the page of the request: the form or the chooser, and the
     * note for who may edit the page that a password leads nowhere while no page of the site
     * shows events.
     *
     * @return array{0: string, 1: string[]} the markup and the notes
     */
    public static function show(PageRequest $request): array
    {
        if (!self::answers($request) || !$request->result() instanceof Render) {
            return ['', []];
        }

        $notes = [];
        [$html, $failure] = Pages::html($request, self::templateFor($request));
        if ($failure !== null) {
            $notes[] = Notice::failed($failure);
        }
        if ($html !== '' && $request->form !== Address::FORM_CHOOSE) {
            $html = self::withTheSentence($html, $request);
        }
        if (!self::aPageShowsEvents()) {
            $notes[] = Notice::accessLeadsNowhere();
        }

        return [$html, $notes];
    }

    /**
     * The form as the editor shows it while the block is edited (Blocks): assembled and
     * printed by the code of the page, for the attributes of the block. No request leads to
     * the page here, and the page which is edited may be no placement yet.
     *
     * @param array<int|string, string> $attributes as a shortcode would carry them
     */
    public static function preview(array $attributes): string
    {
        [, $notes] = Shortcodes::attributes(Shortcodes::ACCESS, $attributes);
        $html = '';

        try {
            $post = get_post();
            $config = PlacementRegistry::configuration(['source' => Shortcodes::ACCESS, 'attributes' => $attributes]);
            $result = (new EventAccessPage('default'))->assemble(Placement::of($post instanceof \WP_Post ? $post->ID : 0, 'eventaccess', $config));
            // the sprite of the icons, whose address the icons learn with the bundle
            Assets::register();
            $html = $result instanceof Render ? (new PageView($result->properties()))->render('eventaccess/default') : '';
            if (!self::aPageShowsEvents()) {
                $notes[] = Notice::accessLeadsNowhere();
            }
        } catch (\Throwable $error) {
            $html = '';
            $notes[] = Notice::failed($error->getMessage() !== '' ? $error->getMessage() : \get_class($error));
        }

        return $html . (Notice::isShown() ? Notice::of($notes) : '');
    }

    // ---- the form which was sent -----------------------------------------------------------------

    /**
     * The answer to the form: always a redirect, never a page - the visitor can go back and
     * reload without sending the password again -, and never one a cache keeps.
     */
    private static function entry(PageRequest $request): PageResult
    {
        Container::application()->doNotCache();

        // 1. a form which a page of another site sent is not the visitor's own: nothing is compared
        if (!Container::csrf()->check()) {
            return self::backToTheForm($request, Address::NOTE_AGAIN);
        }

        // 2. the visitor starts over: a chooser he had offers nothing any more
        $entry = new EventAccessEntry([self::class, 'eventsOf']);
        $entry->startOver();

        // 3. an empty field never reached the password, and costs no attempt (`0` is a password)
        $password = WordPressApplication::postedPassword();
        if (!FolderProtection::isPasswordEntered($password)) {
            return self::backToTheForm($request, Address::NOTE_EMPTY);
        }

        // 4. the limit of the attempts, the events of the password, the unlocking, the chooser
        $answer = $entry->enter($password, self::LANDING_PAGE . '&Itemid=' . $request->page);
        if (!$answer->isAccepted()) {
            // the form says which it was: a wrong password, or no attempt left (withTheSentence())
            return self::backToTheForm($request, Address::NOTE_WRONG);
        }

        // the page of the one event, or the chooser of this page: an address the plugin writes
        $url = $answer->redirect()->url();

        return Redirect::toUrl($url !== '' ? $url : self::address($request));
    }

    /**
     * The events a password opens: those of shared code among the events this site can lead
     * a visitor to (candidates()).
     *
     * @param mixed $password what the form held
     *
     * @return Folder[]
     */
    public static function eventsOf(mixed $password): array
    {
        return EventAccessEntry::eventsOf($password, self::candidates());
    }

    /**
     * The events a password is compared with: every event with a password which the plugin
     * holds the class of and which a page of the site shows. Shared code asks each of them
     * whether the visitor may see it - published, inside its publishing window, for his roles
     * - before it compares anything.
     *
     * Read one by one and only when a password is compared (a generator): an event whose
     * images lie in a storage the plugin does not hold - Flickr, a shared page -
     * is a class the plugin lacks (Plugin::notInThePlugin()), and the list of all events of
     * shared code would end at the first of them.
     *
     * @return \Generator<int, Folder>
     */
    private static function candidates(): \Generator
    {
        $database = Plugin::database();
        $query = $database->getQuery(true)
            ->select($database->quoteName('folder'))
            ->from($database->quoteName('#__eventgallery_folder'))
            ->where($database->quoteName('password') . ' IS NOT NULL')
            ->where($database->quoteName('password') . " <> ''")
            ->order($database->quoteName('id'));

        foreach ((array) $database->setQuery($query)->loadColumn() as $name) {
            $event = self::eventOf($name);
            if ($event !== null) {
                yield $event;
            }
        }
    }

    /**
     * The event of a name, when the site can lead a visitor to it: an event of a class the
     * plugin holds, which a page of the site shows. Null for every other - also what the
     * chooser asks before it offers an event (Page\EventAccessPage).
     *
     * @param mixed $name the folder name
     */
    public static function eventOf(mixed $name): ?Folder
    {
        if (!\is_string($name) || $name === '') {
            return null;
        }

        try {
            $event = FolderFactory::getInstance()->getFolder($name);
        } catch (\Error $error) {
            if (Plugin::notInThePlugin($error) === null) {
                throw $error;
            }

            return null;
        }

        return $event instanceof Folder && Container::placements()->ofEvent($name) !== null ? $event : null;
    }

    // ---- what the form says ----------------------------------------------------------------------

    private static function backToTheForm(PageRequest $request, string $note): Redirect
    {
        return Redirect::toUrl(add_query_arg(Address::VAR_NOTE, $note, self::address($request)));
    }

    /**
     * The form with the sentence about the last time it was sent in front of it: that no
     * attempt is left - which every view of the form says while the limit holds and the
     * request reaches the plugin, so a visitor reads it before he types -, that the password
     * opened nothing, that the field was empty, or that the form has to be sent again. The
     * sentences are those of the component.
     */
    private static function withTheSentence(string $html, PageRequest $request): string
    {
        $sentences = [
            Address::NOTE_WRONG => 'COM_EVENTGALLERY_PASSWORD_FORM_ERROR',
            Address::NOTE_EMPTY => 'COM_EVENTGALLERY_EVENTACCESS_PASSWORD_REQUIRED',
            Address::NOTE_AGAIN => 'COM_EVENTGALLERY_FORM_TOKEN_EXPIRED',
        ];

        if (self::isBlocked()) {
            return FormNotice::inFrontOf($html, 'attempts', Container::translator()->t('COM_EVENTGALLERY_PASSWORD_TOO_MANY_ATTEMPTS'));
        }
        if (isset($sentences[$request->note])) {
            return FormNotice::inFrontOf($html, $request->note, Container::translator()->t($sentences[$request->note]));
        }

        return $html;
    }

    /** Whether the visitor of the request has no attempt left: one look at the table per request. */
    private static function isBlocked(): bool
    {
        return self::$blocked ??= (bool) PasswordAttemptLimit::isBlocked();
    }

    /** The address of the event access page of the request, as the plugin writes it. */
    private static function address(PageRequest $request): string
    {
        return Address::url($request->page);
    }

    /** Whether a page of the site shows events: a list, or the page of one event. */
    private static function aPageShowsEvents(): bool
    {
        foreach (PlacementRegistry::pages() as $placement) {
            if (PlacementRegistry::hasAddressesBelow($placement)) {
                return true;
            }
        }

        return false;
    }
}
