<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Addresses;

use Svenbluege\Component\Eventgallery\Site\Library\Common\FileNameInAddress;

defined('ABSPATH') || exit;

/**
 * The shape of an address of Event Gallery on WordPress: what stands below the page of a
 * placement, and under which names a request carries it.
 *
 * An event has no page of its own. It is shown below a real page of the site which holds a
 * list of events or one event - the placement, what a menu item is on Joomla -, and its
 * address is the address of that page with fixed English markers behind it (decisions D12
 * and D13 of the WordPress plan):
 *
 *   <page>/                                       the placement: a list of events, or its event
 *   <page>/page/3/                                the third page of it
 *   <page>/event/<folder>/                        an event
 *   <page>/event/<folder>/page/3/                 the third page of its images
 *   <page>/event/<folder>/image/<file>-jpg/       an image (FileNameInAddress::encode())
 *
 * Below the page of the categories a category has its address, and what is shown below it -
 * its pages, an event opened in it with its pages and images - stands below that:
 *
 *   <page>/category/<path>/                       a category (`landscapes/islands`: the slugs from the top)
 *   <page>/category/<path>/page/3/                the third page of its events
 *   <page>/category/<path>/event/<folder>/...     an event opened in the category, as below a page
 *
 * The category in the address of an event is the way the visitor came, as `catid` on Joomla:
 * the back button and the breadcrumbs follow it, and the canonical address of the event and
 * of its images is the one without it.
 *
 * Where the site has plain permalinks, the same is said with query variables:
 *
 *   ?page_id=<id>&eventgallery_category=<path>&eventgallery_event=<folder>&eventgallery_image=<file>-jpg&eventgallery_page=3
 *
 * The size of a page is a query variable in both (`?eventgallery_limit=50`): it is a choice
 * of the visitor and no page of its own. So is what the address of an event says besides:
 * `?eventgallery_form=password` shows the password form of the event in its place,
 * `eventgallery_password` is the password a link carries, and `eventgallery_note` why the
 * form is shown again (Frontend\EventDisplay).
 *
 * The event access page (Frontend\EventAccess) is a page of the site and has nothing below
 * it: its form is the page, its chooser the page with `?eventgallery_form=choose`, and what
 * the form says after it was sent the page with `?eventgallery_note=<word>`. Variables and no
 * markers in the path, as for the password form of an event: nobody keeps or links the address
 * of a chooser - it shows what one visitor unlocked a moment ago -, a marker would be one more
 * rewrite rule per page and one more path a page of the site could hide, and the page cache
 * plugins leave an address with a query alone by default.
 *
 * The names of the variables are public - they stand in addresses people keep - and carry
 * the prefix of the plugin: WordPress has one list of query variables for all plugins.
 */
final class Address
{
    /** The marker in front of the folder name of an event. */
    public const EVENT = 'event';

    /** The marker in front of the name of a file. */
    public const IMAGE = 'image';

    /** The marker in front of the number of a page, the word WordPress uses for it. */
    public const PAGE = 'page';

    /** The marker in front of the path of a category, below the page of the categories. */
    public const CATEGORY = 'category';

    /**
     * The pattern of the path of a category in a rule: segments joined by `/`, the shortest which
     * a marker follows. Not `(.+?)`: a page of the categories on the front page would write the
     * pattern of the archive of the categories of posts of core, `category/(.+?)/?$`, and core
     * writes its rule over a rule of the same pattern.
     */
    private const CATEGORY_PATH = '((?:[^/]+/)*?[^/]+)';

    /** The query variable which carries the folder name of an event. */
    public const VAR_EVENT = 'eventgallery_event';

    /** The query variable which carries the name of a file, encoded for an address. */
    public const VAR_IMAGE = 'eventgallery_image';

    /**
     * The query variable which carries the path of a category below the page of the categories:
     * the slugs of the categories from the top, joined by `/`.
     */
    public const VAR_CATEGORY = 'eventgallery_category';

    /** The query variable which carries the number of a page of a list or of an event, from 1. */
    public const VAR_PAGE = 'eventgallery_page';

    /** The query variable which carries the size of a page a visitor chose; 0 for everything. */
    public const VAR_LIMIT = 'eventgallery_limit';

    /**
     * The query variable which says that the address of an event shows something else than
     * the event: `password`, its password form (FORM_PASSWORD). No page of its own in the
     * path - nobody keeps or links the address of a form.
     */
    public const VAR_FORM = 'eventgallery_form';

    /** The value of VAR_FORM for the password form of an event. */
    public const FORM_PASSWORD = 'password';

    /**
     * The value of VAR_FORM for the chooser of an event access page: the events the password
     * opened which a visitor entered there, when it opened more than one.
     */
    public const FORM_CHOOSE = 'choose';

    /**
     * The query variable which carries the password of an event in a link a site owner hands
     * out. It unlocks nothing: the password form shows it, and the visitor sends the form
     * (Library\Page\EventUnlock).
     */
    public const VAR_PASSWORD = 'eventgallery_password';

    /**
     * The query variable which says why the password form is shown again: `wrong` (NOTE_WRONG)
     * for a password which did not open the event. One of the words the plugin knows, never a
     * text: the sentence is the plugin's.
     */
    public const VAR_NOTE = 'eventgallery_note';

    /** The value of VAR_NOTE behind a password which was not the one of the event. */
    public const NOTE_WRONG = 'wrong';

    /** The value of VAR_NOTE behind a form of an event access page which was sent with an empty field. */
    public const NOTE_EMPTY = 'empty';

    /**
     * The value of VAR_NOTE behind a form of an event access page which a browser says was sent
     * from another site (Platform\WordPressCsrf): nothing was compared, the visitor sends it again.
     */
    public const NOTE_AGAIN = 'again';

    /** @var string[] the words VAR_NOTE takes on the password forms; any other value is no note there */
    public const NOTES = [self::NOTE_WRONG, self::NOTE_EMPTY, self::NOTE_AGAIN];

    /**
     * The value of VAR_FORM for the promotion code field of the cart page once it was sent
     * (Frontend\CartDisplay): the page of the cart is the address the field posts to, and the
     * answer to it is a redirect to the page with a note (CODE_NOTES). Never the address of
     * something somebody keeps.
     */
    public const FORM_CODE = 'code';

    /** The value of VAR_FORM for the remove button of an applied promotion code. */
    public const FORM_CODE_REMOVE = 'removecode';

    /**
     * What a code field of the cart page said the last time it was sent, by the word VAR_NOTE
     * carries - one of the words of the plugin, never a text; the sentence is the component's
     * (Frontend\CartDisplay::SENTENCES). `applied` is the one which is no refusal. The word
     * `again` (NOTE_AGAIN) of the password forms is one of them as well: the form was posted
     * from another site.
     *
     * @var string[]
     */
    public const CODE_NOTES = ['applied', 'empty', 'already', 'same', 'attempts', 'expired', 'exhausted', 'conditions', 'invalid', self::NOTE_AGAIN];

    /**
     * The value of VAR_NOTE on the cart page behind a checkout which no published shipping or
     * payment method can deliver (decision M6 of #2152): the checkout sends the buyer back to
     * the cart, and the cart page says why (Frontend\CheckoutDisplay).
     */
    public const NOTE_NO_DELIVERY = 'nodelivery';

    /** @var string[] the words VAR_NOTE takes on the cart page: the code field, and the checkout which cannot deliver */
    public const CART_NOTES = [...self::CODE_NOTES, self::NOTE_NO_DELIVERY];

    /**
     * The query variable which names the step of the checkout page (Frontend\CheckoutDisplay):
     * STEP_CHANGE, STEP_REVIEW or STEP_CONFIRM. The page without it is the review, as the view
     * `checkout` of Joomla without a layout is.
     */
    public const VAR_STEP = 'eventgallery_step';

    /** The change page of the checkout: the methods, the buyer and his addresses. */
    public const STEP_CHANGE = 'change';

    /** The review of the order, where it is made; the checkout page without a step is this one. */
    public const STEP_REVIEW = 'review';

    /** The confirmation of the order the visitor made last. */
    public const STEP_CONFIRM = 'confirm';

    /** @var string[] the words VAR_STEP takes; any other value is the review */
    public const STEPS = [self::STEP_CHANGE, self::STEP_REVIEW, self::STEP_CONFIRM];

    /** The value of VAR_FORM for the change page of the checkout once it was sent: `saveChanges` of Joomla. */
    public const FORM_SAVE = 'save';

    /** The value of VAR_FORM for the review page of the checkout once it was sent: `createOrder` of Joomla. */
    public const FORM_ORDER = 'order';

    /** The value of VAR_NOTE behind a change page which was stored without going on to the review. */
    public const NOTE_STORED = 'stored';

    /**
     * What the checkout page says after one of its forms, by the word VAR_NOTE carries: STORED,
     * the words of the submit of an order whose sentence takes no value of the address
     * (Library\Checkout\SubmitAnswer: `terms`, `method`, `verification`, `mailfailed`) and
     * NOTE_AGAIN for a form another site sent, and the words of the code field of the review
     * (CODE_NOTES), whose answer comes back to the checkout page. A refused submit whose sentence
     * has values (the totals, the promotion which ran out) has no word: the review itself is the
     * answer to the POST (Frontend\CheckoutDisplay); so `exhausted` is the code's word here. The
     * return of a payment provider says `paid` or `payfailed` on the confirmation
     * (Library\Methods\PaymentMethod::PAID, PAYMENT_FAILED; Frontend\PaymentReturnAddress).
     *
     * @var string[]
     */
    public const CHECKOUT_NOTES = [self::NOTE_STORED, 'terms', 'method', 'verification', 'mailfailed', 'paid', 'payfailed', ...self::CODE_NOTES];

    /**
     * The value of VAR_FORM for the tracking form of the orders page (Frontend\OrdersDisplay), the
     * page a guest finds his order by its number and his e-mail address on: the form is posted to the
     * page itself, and the answer to a form which finds nothing is a redirect with a note (ORDER_NOTES).
     */
    public const FORM_TRACK = 'track';

    /**
     * The query variable of the orders page which names the order of a member by its id, from the
     * list of *My orders*. Read from the request by the page itself, and meant for a member: the
     * order of somebody else is "not found" (Library\Page\OrderPage).
     */
    public const VAR_ORDER = 'eventgallery_order';

    /**
     * The name of the query variable which carries the number of an order on the orders page, the
     * one of the link of an order mail (`view=trackorder&orderid=`): it fills the tracking form, and
     * is the name the application has always used for it.
     */
    public const VAR_ORDER_NUMBER = 'orderid';

    /** The value of VAR_NOTE behind a tracking form which found no order. */
    public const NOTE_NOT_FOUND = 'notfound';

    /** The value of VAR_NOTE behind a tracking form of a visitor who used up his attempts. */
    public const NOTE_ATTEMPTS = 'attempts';

    /** The value of VAR_NOTE behind a tracking form whose captcha was not solved (Captcha\Captcha). */
    public const NOTE_CAPTCHA = 'captcha';

    /**
     * What the tracking form of the orders page said the last time it was sent, by the word VAR_NOTE
     * carries - one of the words of the plugin, never a text; the sentence is the component's
     * (Frontend\OrdersDisplay::SENTENCES). `again` (NOTE_AGAIN) is the form posted from another site.
     *
     * @var string[]
     */
    public const ORDER_NOTES = [self::NOTE_NOT_FOUND, self::NOTE_ATTEMPTS, self::NOTE_CAPTCHA, self::NOTE_AGAIN];

    /**
     * The value of VAR_FORM for the page a shared link opens, on the address of an image: the
     * small page a network reads - the tags of the image and its picture -, which leads a
     * visitor on to the image in the gallery or to its event (Frontend\ImageDisplay). A
     * variable on the address of the image and no marker in the path: no rule more per
     * placement page, and the page caches leave an address with a query alone by default.
     */
    public const FORM_SHARE = 'share';

    /**
     * The value of VAR_FORM for the form which sends an image by mail, on the address of the
     * image (Frontend\ImageForms): the page with the form, and the address the form posts to.
     */
    public const FORM_SHAREMAIL = 'sharemail';

    /** The value of VAR_FORM for the form which reports an image, on the address of the image. */
    public const FORM_REPORT = 'report';

    /**
     * What a form about an image said the last time it was sent, by the word VAR_NOTE carries -
     * one of the words of the plugin, never a text; the sentence is the component's
     * (Frontend\ImageForms::SENTENCES). `sent` and `reported` are the two which are no refusal.
     *
     * @var string[]
     */
    public const IMAGE_FORM_NOTES = ['sent', 'reported', 'recipient', 'toolarge', 'failed', 'reportfailed', 'mails', 'attempts', self::NOTE_AGAIN];

    /** What ofInternal() says as `layout` for the page a shared link opens (`layout=minipage`). */
    public const LAYOUT_MINIPAGE = 'minipage';

    /** What ofInternal() says as `layout` for the share dialog (`layout=share&format=raw`). */
    public const LAYOUT_SHARE = 'share';

    /** What ofInternal() says as `layout` for the picture of a shared link (`view=download&is_for_sharing=true`). */
    public const LAYOUT_PICTURE = 'picture';

    /** @var string[] the query variables WordPress has to let through */
    public const VARIABLES = [self::VAR_EVENT, self::VAR_IMAGE, self::VAR_PAGE, self::VAR_LIMIT, self::VAR_FORM, self::VAR_PASSWORD, self::VAR_NOTE, self::VAR_STEP, self::VAR_CATEGORY];

    /**
     * The rewrite rules of one placement page: the pattern of a path => what WordPress reads
     * from it. The page is named by its id, never by its path - a rule which named the path
     * would send the front page to the list of posts.
     *
     * The page of the categories has five rules more ($categories): a category, a page of its
     * events, and an event opened in it with its pages and images. The path of a category is
     * the shortest part in front of a marker which follows it, so a category is never read as
     * an event of its parent.
     *
     * @param string $path the path of the page below the home address (get_page_uri()), ''
     *                     for the front page
     *
     * @return array<string, string>
     */
    public static function rules(string $path, int $pageId, bool $categories = false): array
    {
        $below = $path === '' ? '' : preg_quote($path, '#') . '/';
        $page = 'index.php?page_id=' . $pageId;
        $event = $below . self::EVENT . '/([^/]+)';

        $ofCategories = [];
        if ($categories) {
            $category = $below . self::CATEGORY . '/' . self::CATEGORY_PATH;
            $inIt = $page . '&' . self::VAR_CATEGORY . '=$matches[1]';
            $ofCategories = [
                $category . '/' . self::EVENT . '/([^/]+)/' . self::IMAGE . '/([^/]+)/?$' => $inIt . '&' . self::VAR_EVENT . '=$matches[2]&' . self::VAR_IMAGE . '=$matches[3]',
                $category . '/' . self::EVENT . '/([^/]+)/' . self::PAGE . '/([0-9]+)/?$' => $inIt . '&' . self::VAR_EVENT . '=$matches[2]&' . self::VAR_PAGE . '=$matches[3]',
                $category . '/' . self::EVENT . '/([^/]+)/?$' => $inIt . '&' . self::VAR_EVENT . '=$matches[2]',
                $category . '/' . self::PAGE . '/([0-9]+)/?$' => $inIt . '&' . self::VAR_PAGE . '=$matches[2]',
                $category . '/?$' => $inIt,
            ];
        }

        return $ofCategories + [
            $event . '/' . self::IMAGE . '/([^/]+)/?$' => $page . '&' . self::VAR_EVENT . '=$matches[1]&' . self::VAR_IMAGE . '=$matches[2]',
            $event . '/' . self::PAGE . '/([0-9]+)/?$' => $page . '&' . self::VAR_EVENT . '=$matches[1]&' . self::VAR_PAGE . '=$matches[2]',
            $event . '/?$' => $page . '&' . self::VAR_EVENT . '=$matches[1]',
            // WordPress has a rule for <page>/page/3/ of its own, and reads it two ways: as
            // `paged` below a page, as `page` on the front page - where it then answers 404 for
            // a page whose content has no page break. One variable of ours for both.
            $below . self::PAGE . '/([0-9]+)/?$' => $page . '&' . self::VAR_PAGE . '=$matches[1]',
        ];
    }

    /**
     * The address of a placement page, or of what is shown below it.
     *
     * @param int      $pageId the page of the placement
     * @param string   $event  the folder name of an event; '' for the placement itself
     * @param string   $file   the name of a file of the event, as it is on the disk; '' for the event
     * @param int      $number the number of the page, 1 for the first; an image has none
     * @param int|null $limit  the size of a page the address carries; none for the size of the placement
     * @param array<string, string> $more what the address says besides, by the name of its
     *                         variable: VAR_STEP, VAR_FORM, VAR_PASSWORD, VAR_NOTE - of an event its
     *                         password form, of an event access page its chooser and the note of its
     *                         form, of the checkout page its step
     * @param string   $category the path of a category below the page of the categories, as
     *                         WordPressTaxonomy::path() writes it; '' for none
     *
     * @return string a full URL, plain (`&` not escaped); '' for a page which does not exist
     */
    public static function url(int $pageId, string $event = '', string $file = '', int $number = 1, ?int $limit = null, array $more = [], string $category = ''): string
    {
        $page = get_permalink($pageId);
        if (!\is_string($page) || $page === '') {
            return '';
        }
        if ($event === '') {
            $file = '';
        }
        if ($file !== '') {
            $number = 1;
        }
        $sized = $limit === null ? [] : [self::VAR_LIMIT => max(0, $limit)];
        foreach ([self::VAR_STEP, self::VAR_FORM, self::VAR_PASSWORD, self::VAR_NOTE] as $name) {
            if (isset($more[$name]) && (string) $more[$name] !== '') {
                // behind the size: add_query_arg() takes a value as it is
                $sized[$name] = rawurlencode((string) $more[$name]);
            }
        }

        if ((string) get_option('permalink_structure') === '') {
            $variables = [];
            if ($category !== '') {
                $variables[self::VAR_CATEGORY] = rawurlencode($category);
            }
            if ($event !== '') {
                $variables[self::VAR_EVENT] = rawurlencode($event);
            }
            if ($file !== '') {
                $variables[self::VAR_IMAGE] = rawurlencode(FileNameInAddress::encode($file));
            }
            if ($number > 1) {
                $variables[self::VAR_PAGE] = $number;
            }
            $variables += $sized;

            // Never the permalink of the page with variables behind it: the permalink of the
            // front page is "/", and "/?eventgallery_event=x" is the list of posts - WordPress
            // takes "/" for the front page only while the address carries nothing else.
            return $variables === [] ? $page : add_query_arg(['page_id' => $pageId] + $variables, home_url('/'));
        }

        // a slug is safe in a path as WordPress stores it: its characters beyond ASCII are escapes
        $below = $category !== '' ? self::CATEGORY . '/' . $category . '/' : '';
        if ($event !== '') {
            $below .= self::EVENT . '/' . rawurlencode($event) . '/';
        }
        if ($file !== '') {
            $below .= self::IMAGE . '/' . rawurlencode(FileNameInAddress::encode($file)) . '/';
        } elseif ($number > 1) {
            $below .= self::PAGE . '/' . $number . '/';
        }

        // a plugin for several languages may hang a parameter on the permalink of a page
        [$path, $query] = array_pad(explode('?', $page, 2), 2, '');
        $url = $below === '' ? $path : user_trailingslashit(trailingslashit($path) . $below);
        $url .= $query === '' ? '' : '?' . $query;

        return $sized === [] ? $url : add_query_arg($sized, $url);
    }

    /**
     * Reads an internal address of the application - the one shared code builds for every
     * platform, `index.php?option=com_eventgallery&view=event&folder=x&Itemid=7&limitstart=40`
     * - into its parts.
     *
     * What the plugin has no page for gives null: another component, a view but the list of
     * events, the page of the categories, the event, its password form, the image, the event
     * access page and the cart page, a task, an answer which is no page (`format=raw`) but the
     * share dialog, a layout of its own but the three of the sharing and the two forms about an
     * image. The category of an address (`catid`) is read as `category`: the page of the
     * categories shows it, and an event or an image is opened in it. A parameter the plugin does
     * not know is not read.
     *
     * The sharing has three addresses of its own, each named by `layout` in the answer: the
     * page a shared link opens (`view=singleimage&layout=minipage`, LAYOUT_MINIPAGE), the
     * share dialog a script asks for (`view=singleimage&layout=share&format=raw`,
     * LAYOUT_SHARE) and the picture a network loads (`view=download&is_for_sharing=true`,
     * LAYOUT_PICTURE; the answer has the view `singleimage`). The downloads themselves
     * (`view=download` without it) are Frontend\DownloadAddress's, below no placement.
     *
     * The two forms about an image - the image by mail and the report - are the layouts
     * `sharemail` and `report` of the view `singleimage`, with the task their form is sent to
     * (`sendImageMail`, `saveReport`); the answer names them as `layout` (FORM_SHAREMAIL,
     * FORM_REPORT), and the task is the address of the form itself.
     *
     * The event access page (`view=eventaccess`) has one layout of its own and one task: its
     * chooser (`layout=choose`), and the task its form is sent to (`task=eventaccess.submit`),
     * which on WordPress is the page itself.
     *
     * The cart page (`view=cart`) has the task of its form (`task=updateCart`, the page itself)
     * and the two tasks of the promotion code field: `applyPromotionCode` and
     * `removePromotionCode` say FORM_CODE and FORM_CODE_REMOVE as `layout`.
     *
     * The checkout page (`view=checkout`) says its step or its form as `layout`: STEP_CHANGE,
     * STEP_CONFIRM, FORM_SAVE, FORM_ORDER, or '' for the review (checkoutStepOf()).
     *
     * @return array{view: string, folder: string, file: string, page: int, start: int, limit: int|null, password: string, layout: string, category: int}|null
     *         `view` is '' for an address which names none (the placement says what it shows),
     *         `layout` is `choose` for the chooser of an event access page, one of the three
     *         LAYOUT_ words for an address of the sharing and '' for everything else,
     *         `password` the password a link to an event or to its password form carries,
     *         `page` 0 for one which names no placement (`Itemid`), `start` the first entry of
     *         the page (`limitstart`, or `start` as Joomla writes it into an address)
     */
    public static function ofInternal(string $internal): ?array
    {
        $query = (string) substr($internal, (int) strcspn($internal, '?&') + 1);
        $read = [];
        $written = [];
        // not parse_str(): it rewrites the names of parameters (a dot becomes an underscore)
        foreach (explode('&', str_replace('&amp;', '&', $query)) as $pair) {
            [$name, $value] = array_pad(explode('=', $pair, 2), 2, '');
            if ($name !== '') {
                // a password is written into an internal address as a form writes a value
                // (urlencode(), Page\EventUnlock): a blank is a plus there
                $read[$name] = $name === 'password' ? urldecode($value) : rawurldecode($value);
                $written[$name] = $value;
            }
        }

        $view = (string) ($read['view'] ?? '');
        $access = $view === 'eventaccess';
        $cart = $view === 'cart';
        $checkout = $view === 'checkout';
        $sharing = self::ofTheSharing($read);
        if ($sharing === self::LAYOUT_PICTURE) {
            // the sharing route names its file as a form writes a value (File::downloadRoute())
            $view = 'singleimage';
            $read['file'] = urldecode($written['file'] ?? '');
        }
        $tasks = match (true) {
            $access => ['', 'eventaccess.submit'],
            $cart => ['', 'updateCart', 'applyPromotionCode', 'removePromotionCode'],
            $checkout => ['', 'change', 'confirm', 'saveChanges', 'createOrder'],
            \in_array($sharing, [self::FORM_SHAREMAIL, self::FORM_REPORT], true) => ['', 'sendImageMail', 'saveReport'],
            default => [''],
        };
        $layouts = match (true) {
            $access => ['', 'default', self::FORM_CHOOSE],
            $checkout => ['', 'default', self::STEP_REVIEW, self::STEP_CHANGE, self::STEP_CONFIRM],
            default => ['', 'default'],
        };
        if (($read['option'] ?? 'com_eventgallery') !== 'com_eventgallery'
            || !\in_array($view, ['', 'events', 'categories', 'event', 'singleimage', 'password', 'eventaccess', 'cart', 'checkout'], true)
            || !\in_array($read['task'] ?? '', $tasks, true)
            || ($sharing === '' && !\in_array($read['format'] ?? 'html', ['', 'html'], true))
            || ($sharing === '' && !\in_array($read['layout'] ?? 'default', $layouts, true))) {
            return null;
        }
        if ($checkout) {
            $read['layout'] = self::checkoutStepOf((string) ($read['task'] ?? ''), (string) ($read['layout'] ?? ''));
        }

        $start = $read['limitstart'] ?? $read['start'] ?? 0;
        $limit = $read['limit'] ?? null;

        return [
            'view' => $view,
            'folder' => (string) ($read['folder'] ?? ''),
            'file' => (string) ($read['file'] ?? ''),
            'page' => max(0, (int) ($read['Itemid'] ?? 0)),
            'start' => max(0, (int) $start),
            'limit' => $limit === null || !is_numeric($limit) ? null : max(0, (int) $limit),
            'password' => (string) ($read['password'] ?? ''),
            'layout' => $sharing !== '' ? $sharing : ($cart ? self::codeFormOf((string) ($read['task'] ?? '')) : ($checkout ? (string) $read['layout'] : ($access && ($read['layout'] ?? '') === self::FORM_CHOOSE ? self::FORM_CHOOSE : ''))),
            'category' => max(0, (int) ($read['catid'] ?? 0)),
        ];
    }

    /**
     * What the task and the layout of an address of the checkout say: the two forms are the
     * page with FORM_SAVE (`task=saveChanges`) or FORM_ORDER (`task=createOrder`), the change
     * page and the confirmation are STEP_CHANGE and STEP_CONFIRM (`task=change`, `layout=change`,
     * ...), and everything else is the review: ''.
     */
    private static function checkoutStepOf(string $task, string $layout): string
    {
        return match (true) {
            $task === 'saveChanges' => self::FORM_SAVE,
            $task === 'createOrder' => self::FORM_ORDER,
            $task === self::STEP_CHANGE, $task === '' && $layout === self::STEP_CHANGE => self::STEP_CHANGE,
            $task === self::STEP_CONFIRM, $task === '' && $layout === self::STEP_CONFIRM => self::STEP_CONFIRM,
            default => '',
        };
    }

    /**
     * Reads an internal address of the orders page - `view=orders` (*My orders*), `view=order&id=`
     * (the page of one order of a member) and `view=trackorder` (the tracking page, with the number of
     * an order, `orderid=`, and `task=order` for its form) - into its parts. All three are the one
     * page of the site which holds `[eventgallery-orders]`.
     *
     * @return array{view: string, page: int, number: string, order: string, form: bool}|null null for an
     *         address which is none of these: another component, another view, a layout or an answer
     *         which is no page. `number` and `order` are '' for none, `page` is 0 for an address which
     *         names no page (`Itemid`)
     */
    public static function ofInternalOrders(string $internal): ?array
    {
        if (!str_starts_with($internal, 'index.php')) {
            return null;
        }
        $query = (string) substr($internal, (int) strcspn($internal, '?&') + 1);
        $read = [];
        foreach (explode('&', str_replace('&amp;', '&', $query)) as $pair) {
            [$name, $value] = array_pad(explode('=', $pair, 2), 2, '');
            if ($name !== '') {
                $read[$name] = rawurldecode($value);
            }
        }

        $view = (string) ($read['view'] ?? '');
        if (($read['option'] ?? 'com_eventgallery') !== 'com_eventgallery'
            || !\in_array($view, ['orders', 'order', 'trackorder'], true)
            || !\in_array($read['format'] ?? 'html', ['', 'html'], true)
            || !\in_array($read['task'] ?? '', $view === 'trackorder' ? ['', 'order'] : [''], true)) {
            return null;
        }

        return [
            'view' => $view,
            'page' => max(0, (int) ($read['Itemid'] ?? 0)),
            'number' => $view === 'trackorder' ? (string) ($read['orderid'] ?? '') : '',
            'order' => $view === 'order' ? (string) ($read['id'] ?? '') : '',
            'form' => $view === 'trackorder' && ($read['task'] ?? '') === 'order',
        ];
    }

    /**
     * What the task of an address of the cart page says: the two forms of the promotion code
     * field are the page itself with FORM_CODE or FORM_CODE_REMOVE; every other task of the
     * cart (`updateCart`) is the page.
     */
    private static function codeFormOf(string $task): string
    {
        return match ($task) {
            'applyPromotionCode' => self::FORM_CODE,
            'removePromotionCode' => self::FORM_CODE_REMOVE,
            default => '',
        };
    }

    /**
     * Which address of the sharing the parameters of an internal address name: one of the
     * three LAYOUT_ words or the word of a form about an image (FORM_SHAREMAIL, FORM_REPORT),
     * '' for every other address.
     *
     * @param array<string, string> $read the parameters, decoded
     */
    private static function ofTheSharing(array $read): string
    {
        $view = $read['view'] ?? '';
        $layout = $read['layout'] ?? '';
        $format = $read['format'] ?? '';
        if ($view === 'singleimage' && $layout === 'minipage' && \in_array($format, ['', 'html'], true)) {
            return self::LAYOUT_MINIPAGE;
        }
        if ($view === 'singleimage' && $layout === 'share' && $format === 'raw') {
            return self::LAYOUT_SHARE;
        }
        if ($view === 'singleimage' && \in_array($layout, [self::FORM_SHAREMAIL, self::FORM_REPORT], true) && \in_array($format, ['', 'html'], true)) {
            return $layout;
        }
        if ($view === 'download' && ($read['is_for_sharing'] ?? '') === 'true' && $layout === '' && \in_array($format, ['', 'html'], true)) {
            return self::LAYOUT_PICTURE;
        }

        return '';
    }

    /**
     * The number of the page an entry stands on.
     *
     * @param int $start the first entry of the page, from 0
     * @param int $size  the entries of a page; 0 for all of them on one
     */
    public static function pageOf(int $start, int $size): int
    {
        return $size > 0 && $start > 0 ? intdiv($start, $size) + 1 : 1;
    }
}
