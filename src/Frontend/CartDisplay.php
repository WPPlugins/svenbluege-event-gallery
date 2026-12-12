<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Frontend;

use Svenbluege\Component\Eventgallery\Site\Library\Cart\CartApi;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\Route;
use Svenbluege\Component\Eventgallery\Site\Library\Page\CartPage;
use Svenbluege\Component\Eventgallery\Site\Library\Page\NotFound;
use Svenbluege\Component\Eventgallery\Site\Library\Page\PageResult;
use Svenbluege\Component\Eventgallery\Site\Library\Page\Placement;
use Svenbluege\Component\Eventgallery\Site\Library\Page\Redirect;
use Svenbluege\Component\Eventgallery\Site\Library\Page\Render;
use Svenbluege\Eventgallery\WordPress\Addresses\Address;
use Svenbluege\Eventgallery\WordPress\Addresses\PageRequest;
use Svenbluege\Eventgallery\WordPress\Addresses\PlacementRegistry;
use Svenbluege\Eventgallery\WordPress\Platform\Input;

defined('ABSPATH') || exit;

/**
 * The cart page on WordPress: the page which holds `[eventgallery-cart]`, where *View cart* of
 * the mini cart and *Go to cart* of the format dialogs lead - what the view `cart` of the Joomla
 * component is, with the page in the place of the menu item.
 *
 * The page is assembled by the code the plugin shares with the component (Library\Page\CartPage)
 * and printed by its templates (`cart/default`, `cart/empty`, `cart/disabled`; Pages, PageView).
 * This class is the WordPress shell around it:
 *
 * - **The answer** (answer()), registered with the request (Pages::register()) and given on
 *   `wp`, before anything is printed:
 *
 *   | The request                                          | Answer                                       |
 *   |------------------------------------------------------|----------------------------------------------|
 *   | the page                                             | Render: the cart of the visitor, the empty   |
 *   |                                                      | cart, or the sentence of a shop switched off |
 *   | the code field, posted from another site             | 303 to the page, note `again`; no code taken |
 *   | the code field, posted (`eventgallery_form=code`)    | 303 to the page, note `applied` or the word  |
 *   |                                                      | of the refusal (Address::CODE_NOTES)         |
 *   | the remove button of a code (`...=removecode`)       | 303 to the page, no note                     |
 *   | either, from the review (`returnview=checkout`)      | the same, to the checkout page               |
 *   | the form of the cart, posted: *Continue to Checkout* | 303 to the checkout page; without the button |
 *   |                                                      | or without a checkout page: 303 to the page  |
 *   | the form of the cart, posted from another site       | 303 to the page, note `again`                |
 *   | anything below the page (an event, a page number)    | NotFound                                     |
 *   | the page behind a password of WordPress, not entered | nothing: WordPress shows its own form        |
 *
 *   The target of a redirect is never read from the request: it is the address of the page of
 *   the request.
 * - **The cart of the visitor** is the one he has: a visitor who only looks makes none, so the
 *   page leaves no row and no cookie (CartPage reads it with CartManager::cartOfTheVisitor()).
 * - **Never cached**: the page is this visitor's, so it tells the request "do not cache"
 *   (CartPage), and every answer of the forms does as well.
 * - **The codes** are applied by the action of the cart API the route of the scripts runs
 *   (CartApi, `applyCode`), so a code costs the attempt of its budget as on Joomla
 *   (Helper\AttemptLimit, context `promotioncode`). The forms carry no token and no captcha:
 *   what the browser says about where the request was made is the check (Platform\WordPressCsrf).
 *   The sentence of the answer travels as a word and is printed from the language files; the
 *   page escapes every sentence where it prints it.
 * - **The button to the checkout** is offered where a page holds the checkout (the control
 *   `checkout` of PageView::offers()). It is the submit button of the form of the cart, which
 *   posts to the page: the answer is the checkout page. The rows are what the scripts of the
 *   page stored when they changed; the form takes nothing of them.
 * - **The heading** of the page is the theme's title of the page; the template prints its own
 *   heading of the cart as well, as on Joomla, and *Go to cart* names the page by it.
 */
final class CartDisplay implements PageType
{
    /** The shortcode whose page this class answers. */
    public const SOURCES = [Shortcodes::CART];

    /**
     * The sentence of each word a code field says (Address::CODE_NOTES), by the key of the
     * language files - the keys the promotion manager throws and answers with. The checkout page
     * prints them too: the code field of its review comes back there (Frontend\CheckoutDisplay).
     */
    public const CODE_SENTENCES = [
        'applied' => 'COM_EVENTGALLERY_PROMOTION_CODE_APPLIED',
        'empty' => 'COM_EVENTGALLERY_PROMOTION_CODE_EMPTY',
        'already' => 'COM_EVENTGALLERY_PROMOTION_CODE_ALREADY_APPLIED',
        'same' => 'COM_EVENTGALLERY_PROMOTION_CODE_SAME_PROMOTION',
        'attempts' => 'COM_EVENTGALLERY_PROMOTION_CODE_TOO_MANY_ATTEMPTS',
        'expired' => 'COM_EVENTGALLERY_PROMOTION_CODE_EXPIRED',
        'exhausted' => 'COM_EVENTGALLERY_PROMOTION_CODE_EXHAUSTED',
        'conditions' => 'COM_EVENTGALLERY_PROMOTION_CODE_CONDITIONS_NOT_MET',
        'invalid' => 'COM_EVENTGALLERY_PROMOTION_CODE_INVALID',
        Address::NOTE_AGAIN => 'COM_EVENTGALLERY_FORM_TOKEN_EXPIRED',
    ];

    /**
     * The sentences of the cart page: those of the code field, and of the word the checkout sends
     * a basket back with which no method takes (`nodelivery`).
     */
    private const SENTENCES = self::CODE_SENTENCES + [
        // the checkout sent the buyer back: no method of the shop takes his basket
        Address::NOTE_NO_DELIVERY => 'COM_EVENTGALLERY_CART_CHECKOUT_NO_DELIVERY',
    ];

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
        [$values] = Shortcodes::attributes(Shortcodes::CART, $attributes);

        return ['show_page_heading' => '0'] + $values;
    }

    /** Whether this class answers a request: one which leads to a cart page. */
    public static function answers(PageRequest $request): bool
    {
        return $request->placement['view'] === 'cart' && \in_array($request->placement['source'] ?? '', self::SOURCES, true);
    }

    /** The page of the cart among the templates; the layout of the answer replaces `default`. */
    public static function templateFor(PageRequest $request): string
    {
        return 'cart/default';
    }

    /**
     * The answer to a request for the cart page; null for every other request.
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
        if ($request->isBelowThePage()) {
            // nothing stands below the cart page, whatever the variables of a request say
            return new NotFound('Nothing stands below the cart page.');
        }

        if (Container::application()->method() === 'POST' && \in_array($request->form, [Address::FORM_CODE, Address::FORM_CODE_REMOVE], true)) {
            return self::codeForm($request);
        }
        if (Container::application()->method() === 'POST') {
            return self::cartForm($request);
        }

        $placement = PlacementRegistry::configuration($request->placement);
        // the title of the page leads the title of the document, as the title of the menu item does on Joomla
        $placement->set('page_title', get_the_title($request->page));
        $result = (new CartPage())->assemble(Placement::of($request->page, 'cart', $placement));
        if ($result instanceof Render) {
            // the cart of somebody and nothing a search result could lead to
            $result->head()->setMeta('robots', 'noindex, nofollow');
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
        // no cart in a feed: it has neither the stylesheet nor the script
        if (is_feed()) {
            return '';
        }

        [, $notes] = Shortcodes::attributes(Shortcodes::CART, $attributes);
        $html = '';

        $request = PageRequest::current();
        $post = get_post();
        $isThePlacement = $request !== null
            && $post instanceof \WP_Post
            && $post->ID === $request->page
            && $request->placement['view'] === 'cart'
            && ($request->placement['source'] ?? '') === Shortcodes::CART;

        if (!$isThePlacement) {
            $notes[] = Notice::cartNeedsItsPage();
        } elseif (($type = Pages::typeOf($request)) !== null) {
            [$html, $more] = $type::show($request);
            $notes = array_merge($notes, $more);
        }

        return $html . (Notice::isShown() ? Notice::of($notes) : '');
    }

    /**
     * What the placement prints for the page of the request: the cart, with the sentence the
     * code field of the last request said in front of it.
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
        if ($html !== '' && isset(self::SENTENCES[$request->note])) {
            $html = self::withTheSentence($html, $request->note);
        }

        return [$html, $notes];
    }

    // ---- the form of the cart --------------------------------------------------------------------

    /**
     * The answer to the form of the cart (`task=updateCart` of Joomla, the page itself): a
     * redirect, to the checkout page for *Continue to Checkout*, else back to the page - a
     * reload never sends the form again.
     */
    private static function cartForm(PageRequest $request): PageResult
    {
        Container::application()->doNotCache();

        if (!Container::csrf()->check()) {
            return self::backToThePage($request, Address::NOTE_AGAIN);
        }
        $continue = Input::text(INPUT_POST, 'continue');
        if (\is_string($continue) && $continue !== '' && TagView::offersTheCheckout()) {
            $checkout = Container::urlBuilder()->url(Route::createCheckoutRoute(), false);
            if ($checkout !== '') {
                return Redirect::toUrl($checkout);
            }
        }

        return self::backToThePage($request, '');
    }

    // ---- the code field --------------------------------------------------------------------------

    /**
     * The answer to the code field: always a redirect, never a page - the visitor can go back and
     * reload without sending the code again, which would cost another attempt.
     */
    private static function codeForm(PageRequest $request): PageResult
    {
        Container::application()->doNotCache();

        // a form which a page of another site sent is not the visitor's own: no code is taken
        if (!Container::csrf()->check()) {
            return self::backToTheField($request, Address::NOTE_AGAIN);
        }

        $code = self::postedCode();
        $api = new CartApi();

        if ($request->form === Address::FORM_CODE_REMOVE) {
            $api->handle('removeCode', ['promotioncode' => $code]);

            return self::backToTheField($request, '');
        }

        $answer = $api->handle('applyCode', ['promotioncode' => $code]);

        return self::backToTheField($request, $answer->isError() ? self::wordOf((string) $answer->message()) : 'applied');
    }

    /**
     * Where the answer of the code field leads: back to the page the field stands on, as Joomla's
     * CartController::getPromotionRedirect() decides it - the one word `checkout` of the posted
     * `returnview` is the checkout page (the review, where the field stands as well), anything
     * else the cart page. The address is the plugin's own page, never one of the request; a site
     * without a checkout page comes back to the cart page.
     */
    private static function backToTheField(PageRequest $request, string $note): Redirect
    {
        if (Input::text(INPUT_POST, 'returnview') === 'checkout') {
            $checkout = Container::urlBuilder()->url(Route::createCheckoutRoute(), false);
            if ($checkout !== '') {
                return Redirect::toUrl($note === '' ? $checkout : add_query_arg(Address::VAR_NOTE, $note, $checkout));
            }
        }

        return self::backToThePage($request, $note);
    }

    /**
     * The code the form sent, as one line of text (the route of the scripts reads it the same
     * way); '' for a body without it and for a field which is a list.
     */
    private static function postedCode(): string
    {
        $code = Input::text(INPUT_POST, 'promotioncode');

        return \is_string($code) ? $code : '';
    }

    /**
     * The word of the sentence a refusal said - the one of SENTENCES whose text it is; `invalid`
     * for any other (the shop switched off, say): a refusal never travels as a text.
     */
    private static function wordOf(string $sentence): string
    {
        $translator = Container::translator();
        foreach (self::SENTENCES as $word => $key) {
            if ($word !== 'applied' && $translator->t($key) === $sentence) {
                return $word;
            }
        }

        return 'invalid';
    }

    private static function backToThePage(PageRequest $request, string $note): Redirect
    {
        $url = Address::url($request->page);

        return Redirect::toUrl($note === '' ? $url : add_query_arg(Address::VAR_NOTE, $note, $url));
    }

    /**
     * The page with the sentence of the last time the code field was sent in front of it: a
     * notice of the design system inside the container of the page, success for an applied code
     * and a warning for every other word. The sentence is plain text, escaped here.
     */
    private static function withTheSentence(string $html, string $word): string
    {
        $applied = $word === 'applied';
        $notice = '<p class="eg-notice ' . ($applied ? 'eg-notice--success' : 'eg-notice--warning') . ' eventgallery-code-notice" role="' . ($applied ? 'status' : 'alert') . '" data-eg-code-notice="' . esc_attr($word) . '">'
            . '<span class="eg-notice__body">' . esc_html(Container::translator()->t(self::SENTENCES[$word])) . '</span></p>';
        $opens = '<div class="' . esc_attr(PageView::CONTAINER) . '">';

        return str_starts_with($html, $opens) ? $opens . $notice . substr($html, \strlen($opens)) : $notice . $html;
    }
}
