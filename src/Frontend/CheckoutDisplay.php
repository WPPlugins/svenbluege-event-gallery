<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Frontend;

use Svenbluege\Component\Eventgallery\Site\Library\Cart;
use Svenbluege\Component\Eventgallery\Site\Library\Checkout\CheckoutForm;
use Svenbluege\Component\Eventgallery\Site\Library\Checkout\OrderSubmit;
use Svenbluege\Component\Eventgallery\Site\Library\Checkout\SubmitAnswer;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\FieldError;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\Route;
use Svenbluege\Component\Eventgallery\Site\Library\Manager\CartManager;
use Svenbluege\Component\Eventgallery\Site\Library\Manager\OrderManager;
use Svenbluege\Component\Eventgallery\Site\Library\Methods\PaymentMethod;
use Svenbluege\Component\Eventgallery\Site\Library\Page\CheckoutPage;
use Svenbluege\Component\Eventgallery\Site\Library\Page\Head;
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
 * The checkout page on WordPress: the page which holds `[eventgallery-checkout]`, where the
 * Checkout button of the cart page leads - what the view `checkout` of the Joomla component is,
 * with its steps as a query word of the page (Address::VAR_STEP) and its two forms as the page
 * with a form word (Address::VAR_FORM).
 *
 * The pages are assembled by the code the plugin shares with the component (Library\Page\
 * CheckoutPage), the change page is saved by Library\Checkout\CheckoutForm with the form engine,
 * the order is made by Library\Checkout\OrderSubmit, and the templates of the component print
 * them (`checkout/change`, `review`, `confirm`). This class is the WordPress shell around it:
 *
 *   | The request                                             | Answer                                      |
 *   |---------------------------------------------------------|---------------------------------------------|
 *   | the page, `?eventgallery_step=change|review|confirm`    | Render of the step: the review without a    |
 *   |                                                         | step; a cart without its methods or address |
 *   |                                                         | on the change page; the confirmation of the |
 *   |                                                         | newest order of the visitor                 |
 *   | the page while the visitor has no cart, or an empty one | 303 to the cart page                        |
 *   | the page or the change page, posted, for a cart which   | 303 to the cart page, note `nodelivery`     |
 *   | no published shipping or payment method takes           | (decision M6 of #2152)                      |
 *   | the change page, posted (`eventgallery_form=save`)      | 303 to the review, or to the change page    |
 *   |                                                         | with `stored` without `continue`; a field   |
 *   |                                                         | which is not right: the change page with    |
 *   |                                                         | the errors (200), as the answer to the POST |
 *   | the review, posted (`eventgallery_form=order`)          | 303 to the confirmation; or back with the   |
 *   |                                                         | word of the refusal (SubmitAnswer); a       |
 *   |                                                         | refusal whose sentence has values: the      |
 *   |                                                         | review with the sentence (200), as the      |
 *   |                                                         | answer to the POST                          |
 *   | a form posted from another site                         | 303 to the step, note `again`; nothing is   |
 *   |                                                         | stored and no order is made                 |
 *   | a form posted without a cart, or with an empty one      | 303 to the cart page; nothing is made       |
 *   | anything below the page                                 | NotFound                                    |
 *   | the page behind a password of WordPress, not entered    | nothing: WordPress shows its own form       |
 *
 * - **The cart of the visitor** is the one his cookie names (CartManager::cartOfTheVisitor()):
 *   no address and no field of a form names a cart, an order or a price, so nobody reaches the
 *   cart of another visitor, and a visitor who only looks makes no cart and no cookie.
 * - **Never cached**: every answer says "do not cache" (ApplicationInterface::doNotCache()),
 *   the redirects and the refusals included, and every page says `noindex, nofollow`; the
 *   sitemaps leave the page out (Sitemap\Events::pagesOutOfTheSitemap()). WP Super Cache does
 *   not know the cookie of the visitor: a checkout it kept once would be the next visitor's.
 * - **The forms** carry no token: what the browser says about where the request was made is
 *   the check (Platform\WordPressCsrf), and a GET changes nothing.
 * - **Two submits make one order**: the cart becomes history in the request which makes the
 *   order, so a second submit - a double click, a second tab, the back button - finds no cart
 *   with lines and goes to the cart page.
 * - **What a form says** travels as a word (Address::CHECKOUT_NOTES, decision M9 of #2152) and is
 *   printed from the language files in a notice in front of the page, escaped. A sentence with
 *   a value is never read from the address: the page writes it from what it knows (the method
 *   the cart lacks, the number of the newest order), or it is the answer to the POST itself -
 *   the errors of a save below each field and all of them in a notice in front of the page, a
 *   refused submit whose sentence names the totals or the promotion which ran out (only the
 *   answer of the submit has those values).
 * - **The heading** of the page is the theme's title of the page; the templates print the
 *   heading of their step as well, as on Joomla.
 */
final class CheckoutDisplay implements PageType
{
    /** The shortcode whose page this class answers. */
    public const SOURCES = [Shortcodes::CHECKOUT];

    /**
     * The words of the checkout whose sentence takes no value, by the key of the language files.
     * `method` and `mailfailed` are written by sentence() from what the page knows. The words of
     * the code field of the review are the cart page's (CartDisplay::CODE_SENTENCES): its answer
     * comes back here.
     */
    private const SENTENCES = [
        Address::NOTE_STORED => 'COM_EVENTGALLERY_CART_CHECKOUT_CHANGES_STORED',
        SubmitAnswer::TERMS => 'COM_EVENTGALLERY_CART_CHECKOUT_TERMCONDITIONS_REQUIRED',
        SubmitAnswer::VERIFICATION => 'COM_EVENTGALLERY_PAYMENT_VERIFICATION_FAILED',
        Address::NOTE_AGAIN => 'COM_EVENTGALLERY_FORM_TOKEN_EXPIRED',
        PaymentMethod::PAID => 'COM_EVENTGALLERY_CHECKOUT_PAYMENT_SUCCESS',
        PaymentMethod::PAYMENT_FAILED => 'COM_EVENTGALLERY_CHECKOUT_PAYMENT_FAILED',
    ] + CartDisplay::CODE_SENTENCES;

    /** The words which say that something worked: a notice of success, every other one warns. */
    private const SUCCESS = [Address::NOTE_STORED, 'applied', PaymentMethod::PAID];

    /** The words whose notice is a danger: the method refused the order, the payment was not completed. */
    private const DANGER = [SubmitAnswer::VERIFICATION, PaymentMethod::PAYMENT_FAILED];

    /** The property of the answer to a refused save which holds every sentence of the refusal. */
    private const ERRORS = 'checkoutErrors';

    /**
     * The property of the answer to a refused submit whose sentence has values (the totals, the
     * promotion which ran out): its word, the kind of its notice and its sentence.
     */
    private const REFUSAL = 'checkoutRefusal';

    /** The steps by the layouts of the component. */
    private const LAYOUTS = [
        Address::STEP_CHANGE => CheckoutPage::CHANGE,
        Address::STEP_REVIEW => CheckoutPage::REVIEW,
        Address::STEP_CONFIRM => CheckoutPage::CONFIRM,
    ];

    /**
     * The options of the page, from the attributes of its shortcode: none of its own, and no
     * heading - the title of the page is the H1, and the theme prints it.
     *
     * @param array<int|string, string> $attributes
     *
     * @return array<string, string>
     */
    public static function options(array $attributes): array
    {
        [$values] = Shortcodes::attributes(Shortcodes::CHECKOUT, $attributes);

        return ['show_page_heading' => '0'] + $values;
    }

    /** Whether this class answers a request: one which leads to a checkout page. */
    public static function answers(PageRequest $request): bool
    {
        return $request->placement['view'] === 'checkout' && \in_array($request->placement['source'] ?? '', self::SOURCES, true);
    }

    /** The review among the templates; the layout of the answer replaces it. */
    public static function templateFor(PageRequest $request): string
    {
        return 'checkout/review';
    }

    /**
     * The answer to a request for the checkout page; null for every other request.
     */
    public static function answer(PageRequest $request): ?PageResult
    {
        if (!self::answers($request)) {
            return null;
        }
        // the page is this visitor's: whatever the answer, no cache keeps it
        Container::application()->doNotCache();

        if (post_password_required($request->page)) {
            // A page of WordPress behind a password shows its own form in place of its content
            return null;
        }
        if ($request->isBelowThePage()) {
            return new NotFound('Nothing stands below the checkout page.');
        }

        if (Container::application()->method() === 'POST') {
            if ($request->form === Address::FORM_SAVE) {
                return self::save($request);
            }
            if ($request->form === Address::FORM_ORDER) {
                return self::order($request);
            }
        }

        $step = $request->step !== '' ? $request->step : Address::STEP_REVIEW;
        if ($step !== Address::STEP_CONFIRM) {
            $cart = self::cartWithLines();
            if ($cart !== null && !CheckoutPage::canBeDelivered($cart)) {
                // no published method takes the basket: no step gets the buyer further
                return self::toTheCart(Address::NOTE_NO_DELIVERY);
            }
            if ($cart !== null) {
                self::fillFromTheAccount($cart, $request);
            }
        }

        return self::page($request, $step);
    }

    /**
     * What the shortcode prints: the page of the request where it is the placement of the page,
     * and nothing anywhere else - an editor reads why below it.
     *
     * @param array<int|string, string> $attributes as WordPress read them
     */
    public static function showOnItsPage(array $attributes): string
    {
        // no checkout in a feed
        if (is_feed()) {
            return '';
        }

        [, $notes] = Shortcodes::attributes(Shortcodes::CHECKOUT, $attributes);
        $html = '';

        $request = PageRequest::current();
        $post = get_post();
        $isThePlacement = $request !== null
            && $post instanceof \WP_Post
            && $post->ID === $request->page
            && self::answers($request)
            && ($request->placement['source'] ?? '') === Shortcodes::CHECKOUT;

        if (!$isThePlacement) {
            $notes[] = Notice::checkoutNeedsItsPage();
        } elseif (($type = Pages::typeOf($request)) !== null) {
            [$html, $more] = $type::show($request);
            $notes = array_merge($notes, $more);
        }

        return $html . (Notice::isShown() ? Notice::of($notes) : '');
    }

    /**
     * What the placement prints for the page of the request: the step, with what the last form
     * said in front of it.
     *
     * @return array{0: string, 1: string[]} the markup and the notes
     */
    public static function show(PageRequest $request): array
    {
        $result = $request->result();
        if (!self::answers($request) || !$result instanceof Render) {
            return ['', []];
        }

        $notes = [];
        [$html, $failure] = Pages::html($request, self::templateFor($request));
        if ($failure !== null) {
            $notes[] = Notice::failed($failure);
        }
        if ($html === '') {
            return [$html, $notes];
        }

        $notices = '';
        $errors = $result->properties()[self::ERRORS] ?? [];
        if (\is_array($errors) && $errors !== []) {
            $notices .= self::notice('errors', 'danger', $errors);
        }
        $refusal = $result->properties()[self::REFUSAL] ?? null;
        if (\is_array($refusal) && \count($refusal) === 3) {
            [$word, $kind, $sentence] = array_map('strval', $refusal);
            $notices .= self::notice($word, $kind, [$sentence]);
        }
        $sentence = self::sentence($request->note, $result);
        if ($sentence !== '') {
            $kind = \in_array($request->note, self::SUCCESS, true) ? 'success' : (\in_array($request->note, self::DANGER, true) ? 'danger' : 'warning');
            $notices .= self::notice($request->note, $kind, [$sentence]);
        }

        return [self::inFront($html, $notices), $notes];
    }

    // ---- the pages ------------------------------------------------------------------------------

    /**
     * A step of the checkout as the shared assembler answers it, with the head of the plugin:
     * `noindex, nofollow`, and no title - the title of the page is the theme's.
     *
     * @param string               $step   one of Address::STEPS
     * @param array<string, mixed> $posted what the visitor posted, for a change page which refused it
     */
    private static function page(PageRequest $request, string $step, array $posted = []): PageResult
    {
        $placement = Placement::of($request->page, 'checkout', PlacementRegistry::configuration($request->placement));
        $result = (new CheckoutPage())->assemble($placement, self::LAYOUTS[$step] ?? CheckoutPage::REVIEW, $posted);
        if (!$result instanceof Render) {
            return $result;
        }

        $head = new Head();
        // the cart or the order of somebody, and nothing a search result could lead to
        $head->setMeta('robots', 'noindex, nofollow');

        return new Render($result->layout(), $result->properties(), $head);
    }

    /**
     * The cart of the visitor with its lines; null for a visitor who has none, or an empty one.
     * The cookie names the cart: a request never does.
     */
    private static function cartWithLines(): ?Cart
    {
        $cart = CartManager::getInstance()->cartOfTheVisitor();

        return $cart !== null && $cart->getLineItemsCount() > 0 ? $cart : null;
    }

    /**
     * Fills the cart of a member from the address his account keeps (option *Use address data
     * from user*), as the controller of Joomla does before it shows a step: where the shipping
     * method of the cart needs an address. Nothing for a guest.
     */
    private static function fillFromTheAccount(Cart $cart, PageRequest $request): void
    {
        $config = PlacementRegistry::configuration($request->placement);
        if ($config->getCheckout()->doUseAddressDataFromUser() && $cart->getShippingMethod() !== null && $cart->getShippingMethod()->needsAddressData()) {
            (new CheckoutForm())->setAddressFromUser($cart, false);
        }
    }

    // ---- the forms ------------------------------------------------------------------------------

    /**
     * The change page, sent: the methods, the buyer and his addresses are stored on the cart,
     * or the page is the answer, with what is wrong.
     */
    private static function save(PageRequest $request): PageResult
    {
        // a form which a page of another site sent is not the visitor's own: nothing is stored
        if (!Container::csrf()->check()) {
            return self::to($request, Address::STEP_CHANGE, Address::NOTE_AGAIN);
        }
        $cart = self::cartWithLines();
        if ($cart === null) {
            return self::toTheCart();
        }
        if (!CheckoutPage::canBeDelivered($cart)) {
            return self::toTheCart(Address::NOTE_NO_DELIVERY);
        }

        $posted = self::posted();
        $errors = (new CheckoutForm())->save($posted, $cart);
        if ($errors === []) {
            // the button of the page sends `continue`: on to the review
            return ($posted['continue'] ?? '') !== '' ? self::to($request, '', '') : self::to($request, Address::STEP_CHANGE, Address::NOTE_STORED);
        }

        $fieldErrors = [];
        $sentences = [];
        foreach ($errors as $error) {
            if ($error instanceof FieldError && $error->getField() !== '' && !isset($fieldErrors[$error->getField()])) {
                $fieldErrors[$error->getField()] = $error->getMessage();
            }
            $sentences[] = $error->getMessage();
        }

        $result = self::page($request, Address::STEP_CHANGE, $posted);
        if (!$result instanceof Render) {
            return $result;
        }

        // the errors of this save: below each field (snippets/form/field), and all of them in front
        return new Render($result->layout(), $result->properties() + ['fieldErrors' => $fieldErrors, self::ERRORS => array_values(array_unique($sentences))], $result->head());
    }

    /**
     * The review, sent: the order is made (OrderSubmit), and the buyer goes where its answer
     * says, with the word of its note. A refusal whose sentence has values - the total the
     * review showed and the one of now, the name of the promotion which ran out - is answered
     * with the review itself (decision M9 of #2152): only this answer knows the values, and
     * none of them travels in an address. The review shows the cart as the submit calculated
     * it again.
     */
    private static function order(PageRequest $request): PageResult
    {
        // a form which a page of another site sent is not the visitor's own: no order
        if (!Container::csrf()->check()) {
            return self::to($request, '', Address::NOTE_AGAIN);
        }
        // the cart became history with the order: a second submit finds none, and makes none
        if (self::cartWithLines() === null) {
            return self::toTheCart();
        }

        $answer = (new OrderSubmit())->submit(self::submitted());
        if (!$answer->isPlaced() && $answer->note() !== null && $answer->arguments() !== []) {
            return self::refusedWithValues($request, $answer);
        }
        $redirect = $answer->redirect();
        if (!$redirect->isInternal()) {
            // the payment provider of a method
            return Redirect::toUrl($redirect->url());
        }

        $url = $redirect->url();
        if ($url === '') {
            $url = Address::url($request->page);
        }

        return Redirect::toUrl($answer->note() !== null ? add_query_arg(Address::VAR_NOTE, rawurlencode($answer->note()), $url) : $url);
    }

    /** The review with the sentence of a refused submit in front of it (order()). */
    private static function refusedWithValues(PageRequest $request, SubmitAnswer $answer): PageResult
    {
        $result = self::page($request, Address::STEP_REVIEW);
        if (!$result instanceof Render) {
            return $result;
        }
        $sentence = Container::translator()->t((string) $answer->noteKey(), ...$answer->arguments());
        $kind = $answer->noteKind() === SubmitAnswer::ERROR ? 'danger' : 'warning';

        return new Render($result->layout(), $result->properties() + [self::REFUSAL => [(string) $answer->note(), $kind, $sentence]], $result->head());
    }

    /**
     * The fields of the change page as the forms take them: every value which is one line of
     * text cleaned as WordPress cleans a line, the message as a text of several lines; a field
     * which is a list, and a name which is no name of a field, is not taken.
     *
     * @return array<string, string>
     */
    private static function posted(): array
    {
        $body = Input::all(INPUT_POST);
        $posted = [];
        foreach (\is_array($body) ? $body : [] as $name => $value) {
            if (\is_string($name) && \is_string($value) && preg_match('/^[A-Za-z0-9_-]{1,64}$/', $name) === 1) {
                $posted[$name] = $name === 'message' ? sanitize_textarea_field($value) : sanitize_text_field($value);
            }
        }

        return $posted;
    }

    /**
     * The fields of the review the submit reads (OrderSubmit::submit()): the button, the consent,
     * the newsletter and the total the page showed.
     *
     * @return array<string, string>
     */
    private static function submitted(): array
    {
        $fields = [];
        foreach (['continue', 'newsletter_optin', 'tac', 'reviewed_total'] as $name) {
            $value = Input::text(INPUT_POST, $name);
            if (\is_string($value)) {
                $fields[$name] = $value;
            }
        }

        return $fields;
    }

    /**
     * A redirect to a step of the page, with a word. The target is never read from the request:
     * it is the page of the request.
     *
     * @param string $step Address::STEP_CHANGE, STEP_CONFIRM, or '' for the review
     */
    private static function to(PageRequest $request, string $step, string $note): Redirect
    {
        return Redirect::toUrl(Address::url($request->page, '', '', 1, null, [Address::VAR_STEP => $step, Address::VAR_NOTE => $note]));
    }

    /** A redirect to the cart page; to the home page on a site without one. */
    private static function toTheCart(string $note = ''): Redirect
    {
        $url = Container::urlBuilder()->url(Route::createCartRoute(), false);
        if ($url === '') {
            $url = home_url('/');
        }

        return Redirect::toUrl($note === '' ? $url : add_query_arg(Address::VAR_NOTE, $note, $url));
    }

    // ---- what the page says ---------------------------------------------------------------------

    /**
     * The sentence of a word on the page it was sent to; '' for no word, and for a word whose
     * value the page does not know (`mailfailed` without an order).
     */
    private static function sentence(string $word, Render $result): string
    {
        $translator = Container::translator();
        if (isset(self::SENTENCES[$word])) {
            return $translator->t(self::SENTENCES[$word]);
        }

        $cart = $result->properties()['cart'] ?? null;
        switch ($word) {
            case SubmitAnswer::METHOD:
                // the method the cart lacks
                return $translator->t($cart instanceof Cart && $cart->getShippingMethodServiceLineItem() === null
                    ? 'COM_EVENTGALLERY_CART_CHECKOUT_FORM_SHIPPINGMETHOD_INVALID'
                    : 'COM_EVENTGALLERY_CART_CHECKOUT_FORM_PAYMENTMETHOD_INVALID');
            case SubmitAnswer::MAIL_FAILED:
                // the number of the order the confirmation shows: the newest of the visitor
                $orders = OrderManager::getInstance()->getOrders();
                $order = reset($orders);

                return $order !== false ? $translator->t('COM_EVENTGALLERY_CART_CHECKOUT_ORDER_MAIL_FAILED', (string) $order->getDocumentNumber()) : '';
        }

        return '';
    }

    /**
     * A notice of the design system, every sentence plain text and escaped here.
     *
     * @param string   $about     what it is about: the word of a note, or `errors`
     * @param string   $kind      success, warning or danger
     * @param string[] $sentences
     */
    private static function notice(string $about, string $kind, array $sentences): string
    {
        $body = '';
        foreach ($sentences as $sentence) {
            $body .= '<p class="eg-notice__body">' . esc_html($sentence) . '</p>';
        }

        return '<div class="eg-notice eg-notice--' . esc_attr($kind) . ' eventgallery-checkout-notice" role="' . ($kind === 'success' ? 'status' : 'alert') . '" data-eg-checkout-notice="' . esc_attr($about) . '">' . $body . '</div>';
    }

    /** The notices inside the container of the page, in front of the step. */
    private static function inFront(string $html, string $notices): string
    {
        if ($notices === '') {
            return $html;
        }
        $opens = '<div class="' . esc_attr(PageView::CONTAINER) . '">';

        return str_starts_with($html, $opens) ? $opens . $notices . substr($html, \strlen($opens)) : $notices . $html;
    }
}
