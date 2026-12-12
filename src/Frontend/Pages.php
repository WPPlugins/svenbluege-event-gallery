<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Frontend;

use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Page\NotFound;
use Svenbluege\Component\Eventgallery\Site\Library\Page\Redirect;
use Svenbluege\Component\Eventgallery\Site\Library\Page\Render;
use Svenbluege\Component\Eventgallery\Site\Library\Port\LoggerInterface;
use Svenbluege\Component\Eventgallery\Site\Library\Port\VisitorStateInterface;
use Svenbluege\Eventgallery\WordPress\Addresses\PageRequest;

defined('ABSPATH') || exit;

/**
 * The pages of Event Gallery on WordPress: what a view with its `display()` is on Joomla.
 *
 * A page of the application is assembled by shared code, which answers with a value - print
 * this, send the visitor on, refused, not found (Library\Page). On Joomla a view applies the
 * answer (Page\AppliesPageResult); here it is this class, in three moments of a request:
 *
 * 1. **`wp`, first** (Addresses\PageRequest::decide()): the request is read and the assembler
 *    of its page answers. The kinds of page (PageType) stand in one ordered list (TYPES): the
 *    list of events (EventsList), the page of the categories (CategoriesList), the page of an
 *    event and its password form (EventDisplay),
 *    the page of an image (ImageDisplay), the event access page (EventAccess), the cart page
 *    (CartDisplay), the checkout page (CheckoutDisplay), the orders page (OrdersDisplay). Their answers
 *    are registered in that order (register()), and every later moment which needs to know
 *    the page of a request asks the same list (typeOf()). A NotFound becomes the 404 of the
 *    theme there.
 * 2. **`wp`, behind it** (apply(), priority 5 - PrivatePage said "do not cache" at 2 for an
 *    address which names a protected event): a redirect is sent; the status of an answer which is not
 *    200 is said (403 for the page of a refused visitor); and the head of the answer is told
 *    to the document of WordPress (Platform\WordPressDocument), which prints it with the
 *    filters and actions of the head - all of them run later.
 * 3. **Where the page is printed** (html()): the shortcode or block of the placement prints
 *    the page, rendered once per request by the templates of the component in the view
 *    context of a page (PageView). On a classic theme the head is printed before the content
 *    is rendered, so the page is rendered on wp_enqueue_scripts already (prepare()): its
 *    bundle and the rules of its list then stand in the head.
 */
final class Pages
{
    /**
     * The kinds of page of the plugin, in the order they are asked: the first which answers a
     * request is its page. A new page is a class of the kind and one line here.
     *
     * @var list<class-string<PageType>>
     */
    public const TYPES = [EventsList::class, CategoriesList::class, EventDisplay::class, ImageDisplay::class, EventAccess::class, CartDisplay::class, CheckoutDisplay::class, OrdersDisplay::class];

    /** @var array<string, array{0: string, 1: ?string}> what html() rendered, by the page */
    private static array $rendered = [];

    /**
     * Registers who answers the pages of the plugin, and the moment the answer is applied.
     * Called when the plugin starts.
     */
    public static function register(): void
    {
        foreach (self::TYPES as $type) {
            PageRequest::answerWith([$type, 'answer']);
        }

        // behind PageRequest::decide() (1), in front of the canonical redirect and the head
        add_action('wp', [self::class, 'apply'], 5);
    }

    /**
     * On `wp`: applies the answer of the request to the request - the redirect, the status
     * and the head. The answer of anybody: a placement of a test or of another plugin which
     * registered its answer with the request gets the same.
     */
    public static function apply(): void
    {
        self::$rendered = [];

        $result = PageRequest::current()?->result();
        if ($result === null || $result instanceof NotFound) {
            // nothing answered, or the 404 of the theme (PageRequest)
            return;
        }
        if ($result instanceof Redirect) {
            Container::application()->redirect($result->url());

            return;
        }
        if ($result->status() !== 200) {
            Container::application()->status($result->status());
        }
        if ($result instanceof Render) {
            $result->head()->applyTo(Container::document());
        }
    }

    /**
     * On wp_enqueue_scripts (Shortcodes::prepareThePage()): renders the page of the request
     * before WordPress prints the head, so that what it loads stands there. A request which
     * prints no page of the plugin costs one look at the request. A page of WordPress behind
     * a password shows a form in place of its content, and no gallery.
     */
    public static function prepare(): void
    {
        $request = PageRequest::current();
        if ($request === null || !$request->result() instanceof Render) {
            return;
        }
        $page = get_post($request->page);
        if (!$page instanceof \WP_Post || post_password_required($page)) {
            return;
        }
        $type = self::typeOf($request);
        if ($type !== null) {
            self::html($request, $type::templateFor($request));
        }
    }

    /**
     * The kind of page of a request: the first of TYPES which answers it; null for a request
     * no page of the plugin answers.
     *
     * @return class-string<PageType>|null
     */
    public static function typeOf(PageRequest $request): ?string
    {
        foreach (self::TYPES as $type) {
            if ($type::answers($request)) {
                return $type;
            }
        }

        return null;
    }

    /**
     * The markup of the page of the request, rendered once: the answer of the request in the
     * view context of a page, with the bundle of the frontend loaded for it.
     *
     * A page never takes the page of the site down with it: whatever rendering throws ends
     * here, in the log of Event Gallery and as the second value, for the note an editor reads.
     *
     * @param string $page the page among the templates of the plugin, `events/default`; a
     *                     layout the answer names replaces the part behind the slash
     *
     * @return array{0: string, 1: ?string} the markup, and the message of a failure
     */
    public static function html(PageRequest $request, string $page): array
    {
        $result = $request->result();
        if (!$result instanceof Render) {
            return ['', null];
        }
        if ($result->layout() !== null) {
            // the name of the layout alone: an option of Joomla names it with the template
            // whose overrides apply in front (`_:imagelist`)
            $layout = (string) $result->layout();
            $page = \dirname($page) . '/' . substr($layout, (int) strrpos(':' . $layout, ':'));
        }
        if (isset(self::$rendered[$page])) {
            return self::$rendered[$page];
        }

        try {
            // the icons of a template are symbols of the sprite, whose address the icons
            // learn when the bundle is registered
            Assets::register();
            $view = new PageView($result->properties());
            // a list and the page of the categories are the same for everybody (asEverybody());
            // the page of an event is the page of this visitor, and no cache keeps it where the
            // event is protected (PrivatePage)
            $html = \in_array($request->view(), ['events', 'categories'], true)
                ? self::asEverybody(static fn (): string => $view->render($page))
                : $view->render($page);
            Assets::enqueue();
            if ($request->view() === 'cart' && $result->layout() === 'default') {
                // the rows of the cart page change through the script of the page
                Assets::enqueueCartPage();
            }
            if ($request->view() === 'checkout' && $result->layout() === 'change') {
                // the address blocks, the states of a country and the first field which is not right
                Assets::enqueueCheckoutChange();
            }
            $rendered = [$html, null];
        } catch (\Throwable $error) {
            self::log($page, $error);
            $rendered = ['', $error->getMessage() !== '' ? $error->getMessage() : \get_class($error)];
        }

        return self::$rendered[$page] = $rendered;
    }

    /**
     * Runs something as for a visitor who unlocked no event: what is assembled and printed
     * for a list of events is the same for everybody (decision D17 of the maintainer: a list
     * shows the locked cover of an event with a password to everybody, so that a page cache
     * may keep the list). While it runs, the state of the visitor answers that nothing is
     * unlocked (NobodyUnlocked); the state of the request - the signed cookie,
     * Common\CookieVisitorState - is back afterwards. The lock of an event tells the
     * request "do not cache" when it answers "unlocked" (Helper\FolderProtection), so a list
     * never says it. A container without a visitor state has nothing to stand in for.
     *
     * @template T
     *
     * @param callable(): T $call
     *
     * @return T
     */
    public static function asEverybody(callable $call)
    {
        if (!Container::has(VisitorStateInterface::class)) {
            return $call();
        }

        $state = Container::get(VisitorStateInterface::class);
        if ($state instanceof NobodyUnlocked) {
            return $call();
        }
        Container::set(VisitorStateInterface::class, new NobodyUnlocked());
        try {
            return $call();
        } finally {
            Container::set(VisitorStateInterface::class, $state);
        }
    }

    private static function log(string $page, \Throwable $error): void
    {
        try {
            Container::logger()->log(
                LoggerInterface::GENERAL,
                LoggerInterface::ERROR,
                'The page ' . $page . ' could not be rendered: ' . \get_class($error) . ': ' . $error->getMessage()
                    . ' in ' . $error->getFile() . ':' . $error->getLine()
            );
        } catch (\Throwable $ignored) {
            // the log is the last thing which may take the page down
        }
    }
}
