<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Frontend;

use Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Manager\OrderManager;
use Svenbluege\Component\Eventgallery\Site\Library\Page\NotFound;
use Svenbluege\Component\Eventgallery\Site\Library\Page\OrderPage;
use Svenbluege\Component\Eventgallery\Site\Library\Page\OrdersPage;
use Svenbluege\Component\Eventgallery\Site\Library\Page\PageResult;
use Svenbluege\Component\Eventgallery\Site\Library\Page\Placement;
use Svenbluege\Component\Eventgallery\Site\Library\Page\Redirect;
use Svenbluege\Component\Eventgallery\Site\Library\Page\Render;
use Svenbluege\Component\Eventgallery\Site\Library\Page\TrackOrderPage;
use Svenbluege\Component\Eventgallery\Site\Library\View\Paging;
use Svenbluege\Eventgallery\WordPress\Addresses\Address;
use Svenbluege\Eventgallery\WordPress\Addresses\PageRequest;
use Svenbluege\Eventgallery\WordPress\Addresses\PlacementRegistry;
use Svenbluege\Eventgallery\WordPress\Captcha\Captcha;
use Svenbluege\Eventgallery\WordPress\Platform\Input;

defined('ABSPATH') || exit;

/**
 * The orders page on WordPress: the page which holds `[eventgallery-orders]`, where the link of an
 * order mail ("View your order") leads - what the views `trackorder`, `orders` and `order` of the
 * Joomla component are, as one page of the site in the place of three menu items.
 *
 * The pages are assembled by the code the plugin shares with the component (Library\Page\
 * TrackOrderPage, OrdersPage, OrderPage) and printed by its templates (`trackorder/default`,
 * `trackorder/order`, `orders/default`, `orders/empty`, `order/default`; Pages, PageView). This
 * class is the WordPress shell around them:
 *
 * - **The answer** (answer()), registered with the request (Pages::register()) and given on `wp`,
 *   before anything is printed:
 *
 *   | The request                                                  | Answer                                      |
 *   |--------------------------------------------------------------|---------------------------------------------|
 *   | a guest, the page                                            | Render: the tracking form                   |
 *   | the link of a mail (`?orderid=17`)                           | Render: the tracking form, the number filled in |
 *   | a member, the page                                           | Render: *My orders* (or the empty list),    |
 *   |                                                              | the first PAGE_SIZE of them                 |
 *   | a member, `?eventgallery_page=2`                             | Render: that page of *My orders*; NotFound  |
 *   |                                                              | behind the last one (a guest: the form)     |
 *   | a member, `?eventgallery_order=<id>`                         | Render: the order, or NotFound if it is not his |
 *   | a guest, `?eventgallery_order=<id>`                          | 303 to the page: he tracks his order there  |
 *   | the tracking form, posted (`?eventgallery_form=track`)       | Render: the order it found                  |
 *   | ... which finds none, or whose visitor has no attempt left   | 303 to the page, note `notfound`/`attempts` |
 *   | ... posted from another site                                 | 303 to the page, note `again`; no attempt   |
 *   | ... whose captcha was not solved                             | 303 to the page, note `captcha`; no attempt |
 *   | an event below the page                                      | NotFound                                    |
 *   | the page behind a password of WordPress, not entered         | nothing: WordPress shows its own form       |
 *
 *   The target of a redirect is never read from the request: it is the address of the page of the
 *   request - with the number of the order the form was sent for, which the buyer typed and which
 *   the link of the mail carries as well, and never his e-mail address.
 * - **The tracking form is posted**, so the e-mail address of the buyer stays out of the address
 *   of the page, the history of the browser and every log on the way. A GET never looks an order
 *   up: it shows the form, with the number of the address (`orderid`) in it, and costs no attempt.
 *   The lookup is the limited one of shared code (TrackOrderPage::lookup(), per origin), which
 *   takes an attempt before it compares anything and gives it back for an order it found. The
 *   form carries no token: what the browser says about where the request was made is the check
 *   (Platform\WordPressCsrf), and a form of another site costs no attempt. A site with a captcha
 *   plugin asks it next (Captcha\Captcha), and a captcha which was not solved looks nothing up and
 *   costs no attempt either.
 * - **The order of a member** is his: *My orders* lists the orders of his account and the page of an
 *   order answers "not found" for one of somebody else, as for one which does not exist. A guest
 *   has neither: he finds an order by its number and e-mail address.
 * - **Never cached, never indexed, never passed on**: every answer - the page, a refusal and a
 *   redirect alike - tells the request "do not cache" (the page caches keep nothing of it, though
 *   they do not know the visitor), says `noindex, nofollow`, and sends `Referrer-Policy:
 *   no-referrer`, as a header and as a meta tag of the page: the address of the page carries the
 *   number of an order, and what the visitor reads is his order.
 * - **The sentence of a refusal** travels as one word of the plugin (Address::ORDER_NOTES) and is
 *   printed from the language files in a notice in front of the page, escaped where it is printed.
 * - **The heading** of the page is the theme's title of the page; the templates print their own
 *   heading as well, as on Joomla.
 */
final class OrdersDisplay implements PageType
{
    /** The shortcode whose page this class answers. */
    public const SOURCES = [Shortcodes::ORDERS];

    /**
     * The sentence of each word the tracking form says (Address::ORDER_NOTES), by the key of the
     * language files - the keys the page of the tracking form answers with.
     */
    private const SENTENCES = [
        Address::NOTE_NOT_FOUND => 'COM_EVENTGALLERY_TRACKORDER_NOTFOUND',
        Address::NOTE_ATTEMPTS => 'COM_EVENTGALLERY_TRACKORDER_TOO_MANY_ATTEMPTS',
        Address::NOTE_CAPTCHA => 'COM_EVENTGALLERY_CAPTCHA_FAILED',
        Address::NOTE_AGAIN => 'COM_EVENTGALLERY_FORM_TOKEN_EXPIRED',
    ];

    /** The longest number of an order or e-mail address the page reads: nothing longer is one. */
    private const LONGEST = 254;

    /**
     * The orders of a page of *My orders*: a fixed number and no option - the maintainer's choice;
     * WordPress lists posts by ten, and a buyer has few orders.
     */
    public const PAGE_SIZE = 10;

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
        [$values] = Shortcodes::attributes(Shortcodes::ORDERS, $attributes);

        return ['show_page_heading' => '0'] + $values;
    }

    /** Whether this class answers a request: one which leads to an orders page. */
    public static function answers(PageRequest $request): bool
    {
        return $request->placement['view'] === 'orders' && \in_array($request->placement['source'] ?? '', self::SOURCES, true);
    }

    /**
     * The template of the page the request got: the list of the orders, one order, or the
     * tracking page - the layout of the answer replaces `default` (Pages::html()).
     */
    public static function templateFor(PageRequest $request): string
    {
        $result = $request->result();
        if ($result instanceof Render) {
            $properties = $result->properties();
            if (\array_key_exists('items', $properties)) {
                return 'orders/default';
            }
            if (!\array_key_exists('form', $properties) && \array_key_exists('item', $properties)) {
                return 'order/default';
            }
        }

        return 'trackorder/default';
    }

    /**
     * The answer to a request for the orders page; null for every other request.
     */
    public static function answer(PageRequest $request): ?PageResult
    {
        if (!self::answers($request)) {
            return null;
        }
        if (post_password_required($request->page)) {
            // A page of WordPress behind a password shows its own form in place of its content
            return null;
        }
        if ($request->event !== '') {
            // no event stands below the orders page, whatever the variables of a request say; the
            // number of a page is the one of *My orders*
            return new NotFound('Nothing stands below the orders page.');
        }

        self::forThisVisitorOnly();

        $placement = PlacementRegistry::configuration($request->placement);
        // the title of the page leads the title of the document, as the title of the menu item does on Joomla
        $placement->set('page_title', get_the_title($request->page));
        $application = Container::application();
        if ($application->method() === 'POST' && $request->form === Address::FORM_TRACK) {
            $result = self::tracked($request);
        } else {
            $result = self::shown($request, $placement);
        }

        if ($result instanceof Render) {
            $head = $result->head();
            $head->setMeta('robots', 'noindex, nofollow');
            $head->setMeta('referrer', 'no-referrer');
        }

        return $result;
    }

    /**
     * What the shortcode prints: the page of the request where it is the placement of the page,
     * and nothing anywhere else. Who may edit the page reads below it what the shortcode did not
     * take of its attributes, and that the shortcode shows nothing where it stands.
     *
     * @param array<int|string, string> $attributes as WordPress read them
     */
    public static function showOnItsPage(array $attributes): string
    {
        // no orders in a feed: it has neither the stylesheet nor an address to be sent from
        if (is_feed()) {
            return '';
        }

        [, $notes] = Shortcodes::attributes(Shortcodes::ORDERS, $attributes);
        $html = '';

        $request = PageRequest::current();
        $post = get_post();
        $isThePlacement = $request !== null
            && $post instanceof \WP_Post
            && $post->ID === $request->page
            && $request->placement['view'] === 'orders'
            && ($request->placement['source'] ?? '') === Shortcodes::ORDERS;

        if (!$isThePlacement) {
            $notes[] = Notice::ordersNeedsItsPage();
        } elseif (($type = Pages::typeOf($request)) !== null) {
            [$html, $more] = $type::show($request);
            $notes = array_merge($notes, $more);
        }

        return $html . (Notice::isShown() ? Notice::of($notes) : '');
    }

    /**
     * What the placement prints for the page of the request: the page, with the sentence the
     * tracking form said the last time in front of it.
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
        if ($html !== '' && self::templateFor($request) === 'trackorder/default') {
            $html = Captcha::insert($html, Captcha::TRACKORDER);
        }
        if ($html !== '' && isset(self::SENTENCES[$request->note])) {
            $html = self::withTheSentence($html, $request->note);
        }

        return [$html, $notes];
    }

    // ---- the page ------------------------------------------------------------------------------

    /**
     * What a request which sends no form shows: the page of an order of a member, his list, or
     * the tracking form - for a guest, and for a request which carries the number of an order.
     */
    private static function shown(PageRequest $request, Main $configuration): PageResult
    {
        $order = self::asked(INPUT_GET, Address::VAR_ORDER);
        $number = self::asked(INPUT_GET, Address::VAR_ORDER_NUMBER);
        $guest = Container::identity()->current()->isGuest();

        if ($order !== '') {
            // the page of one order of a member; a guest is sent to the tracking form
            return $guest
                ? Redirect::toUrl(Address::url($request->page))
                : (new OrderPage())->assemble(Placement::of($request->page, 'orders', $configuration), $order);
        }
        if ($guest || $number !== '') {
            // the e-mail address is never read from an address: a GET looks nothing up
            return (new TrackOrderPage())->assemble(Placement::of($request->page, 'trackorder', $configuration), 'default', $number, '');
        }

        return self::myOrders($request, $configuration);
    }

    /**
     * *My orders* in pages of PAGE_SIZE, newest first: the page of the address
     * (`?eventgallery_page=2`), a number behind the last page is "not found" as for a list. The
     * paging is a property of the answer, as the Joomla view adds it, and the template prints it.
     */
    private static function myOrders(PageRequest $request, Main $configuration): PageResult
    {
        $orders = array_values(OrderManager::getInstance()->getOrders());
        $pageId = $request->page;
        $paging = Paging::of(
            \count($orders),
            ($request->number - 1) * self::PAGE_SIZE,
            self::PAGE_SIZE,
            static fn (int $page): string => $page > 1 ? add_query_arg(Address::VAR_PAGE, $page, Address::url($pageId)) : Address::url($pageId)
        );
        if ($request->number > 1 && $paging->current() !== $request->number) {
            // the paging lands on the last page for an address behind it
            return new NotFound('My orders has no page ' . $request->number . '.');
        }

        $result = (new OrdersPage(static fn (): array => \array_slice($orders, $paging->start(), self::PAGE_SIZE)))
            ->assemble(Placement::of($request->page, 'orders', $configuration));

        return $result instanceof Render ? new Render($result->layout(), $result->properties() + ['paging' => $paging], $result->head()) : $result;
    }

    /**
     * The tracking form was sent: an order it finds is shown by this answer - there is nothing to
     * reload which would send the e-mail address again, and the lookup costs no attempt twice -,
     * and everything else is a redirect to the page with a word.
     */
    private static function tracked(PageRequest $request): PageResult
    {
        // a form which a page of another site sent is not the visitor's own: nothing is looked up
        if (!Container::csrf()->check()) {
            return self::backToThePage($request, Address::NOTE_AGAIN, '');
        }

        $number = self::asked(INPUT_POST, Address::VAR_ORDER_NUMBER);
        // before the limit of the attempts: a captcha which was not solved looks nothing up and costs no attempt
        if (!Captcha::verify(Captcha::TRACKORDER)) {
            return self::backToThePage($request, Address::NOTE_CAPTCHA, $number);
        }
        $email = self::postedEmail();

        $blocked = TrackOrderPage::isBlocked();
        $page = new TrackOrderPage();
        if ($page->search($number, $email) !== null) {
            // what he typed comes back in the form; a blocked visitor gets it empty, as on Joomla
            return self::backToThePage($request, $blocked ? Address::NOTE_ATTEMPTS : Address::NOTE_NOT_FOUND, $blocked ? '' : $number);
        }

        // the same page object looks the order up again without costing a second attempt
        $placement = Placement::of($request->page, 'trackorder', PlacementRegistry::configuration($request->placement));

        return $page->assemble($placement, 'order', $number, $email);
    }

    private static function backToThePage(PageRequest $request, string $note, string $number): Redirect
    {
        $url = add_query_arg(Address::VAR_NOTE, $note, Address::url($request->page));
        if ($number !== '') {
            // add_query_arg() takes a value as it is
            $url = add_query_arg(Address::VAR_ORDER_NUMBER, rawurlencode($number), $url);
        }

        return Redirect::toUrl($url);
    }

    /**
     * The headers every answer of the page carries, before anything is decided: the page is
     * this visitor's alone, and nothing of it - the number of an order is in its address - is
     * passed on in a referrer.
     */
    private static function forThisVisitorOnly(): void
    {
        Container::application()->doNotCache();
        if (!headers_sent()) {
            header('Referrer-Policy: no-referrer');
        }
    }

    // ---- the request ---------------------------------------------------------------------------

    /**
     * A variable of the request as one line of plain text; '' for none, for a list and for a text
     * which is too long to be a number of an order.
     *
     * @param int $type INPUT_GET or INPUT_POST
     */
    private static function asked(int $type, string $name): string
    {
        $value = Input::text($type, $name);
        $text = \is_string($value) ? trim($value) : '';

        return mb_strlen($text) <= self::LONGEST ? $text : '';
    }

    /**
     * The e-mail address the form sent, as it was typed: it is compared with the one of the order and
     * never printed or stored, so nothing is taken out of it but what is no text (a control character).
     */
    private static function postedEmail(): string
    {
        $value = Input::typed(INPUT_POST, 'email');
        $text = \is_string($value) ? trim($value) : '';

        return mb_strlen($text) <= self::LONGEST ? $text : '';
    }

    /**
     * The page with the sentence of the last time the tracking form was sent in front of it: a
     * notice of the design system inside the container of the page. The sentence is plain text,
     * escaped here.
     */
    private static function withTheSentence(string $html, string $word): string
    {
        $notice = '<p class="eg-notice eg-notice--danger eventgallery-track-notice" role="alert" data-eg-track-notice="' . esc_attr($word) . '">'
            . '<span class="eg-notice__body">' . esc_html(Container::translator()->t(self::SENTENCES[$word])) . '</span></p>';
        $opens = '<div class="' . esc_attr(PageView::CONTAINER) . '">';

        return str_starts_with($html, $opens) ? $opens . $notice . substr($html, \strlen($opens)) : $notice . $html;
    }
}
