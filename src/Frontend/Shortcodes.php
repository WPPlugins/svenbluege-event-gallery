<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Frontend;

use Svenbluege\Component\Eventgallery\Site\Library\Access\ImageAccess;
use Svenbluege\Component\Eventgallery\Site\Library\Access\Reason;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FileFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FolderFactory;
use Svenbluege\Component\Eventgallery\Site\Library\File\File;
use Svenbluege\Component\Eventgallery\Site\Library\File\FileName;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\Folder;
use Svenbluege\Component\Eventgallery\Site\Library\Port\LoggerInterface;
use Svenbluege\Eventgallery\WordPress\Plugin;
use Svenbluege\Eventgallery\WordPress\Thumbnails\ThumbnailGenerator;

defined('ABSPATH') || exit;

/**
 * The shortcodes of Event Gallery: `[eventgallery event="folder-name"]` shows the images of an
 * event on a page - the first thing a visitor of a WordPress site sees of the plugin -, and
 * `[eventgallery-image event="folder-name" file="image.jpg"]` one image of it: in a line of
 * text, or as a figure with its title and its caption.
 *
 * They are the content tags of Joomla (`{eventgallery event='...'}`, `{eventgallery-image
 * ...}`, documentation_internal/concepts/content-plugin.md) with the brackets of WordPress:
 * the same attributes under the same names, rendered by the same code (Tags). Everything
 * here is said once for both, in tables which are keyed by the name of the shortcode.
 *
 * `[eventgallery-events]` is the third: the list of the events of the site, on the page which
 * is their placement - what the menu item "Events - List" is on Joomla, with the options of
 * that menu item as its attributes. Its attributes are read by the rules below; what it shows
 * is the page of the request (EventsList, Pages).
 *
 * And `[eventgallery event="folder-name" mode="page"]` is no tag: it makes the page it stands
 * on the page of that event - what the menu item "Event" is on Joomla -, with the options of
 * that page as its attributes (EVENT_PAGE), and shows the page of the request there
 * (EventDisplay).
 *
 * `[eventgallery-access]` is the fourth: it makes the page it stands on the event access page
 * - what the menu item "Event Access" is on Joomla: a visitor enters a password and is taken
 * to the event it belongs to (EventAccess).
 *
 * What is WordPress's own stands here:
 *
 * - **The attributes** (ATTRIBUTES). An attribute the shortcode does not know and a value an
 *   attribute does not take are ignored - the tag is rendered as if they were left out -, and
 *   who can edit the page is told. Nothing is ever rendered another way without a word.
 * - **The note for editors** (Notice): what the plugin cannot do yet of what the tag asks for
 *   (the refusals of Tags), an event which does not exist or is not published, images whose
 *   thumbnails were not made. A visitor sees the gallery or nothing, never a note and never
 *   an error: whatever rendering throws ends here, in the log and in a note.
 * - **The bundle of the frontend** (prepareThePage()): on a page whose content holds a tag
 *   which shows images, the stylesheet and the script stand in the head. A tag somewhere else
 *   - in a template of the theme - loads them itself while it is rendered (Tags), and its
 *   script then stands at the end of the body.
 * - **A feed** gets no gallery: it has neither the stylesheet nor the script, and the markup
 *   of a gallery without them is a column of images in every size. A tag which prints the
 *   name or a text of an event prints it there as well.
 * - **The paragraph of a shortcode** (outOfItsParagraph()): a gallery, a text of an event and
 *   a figure are blocks, and a shortcode somebody typed into a paragraph of the block editor
 *   would put them into a `<p>`. An image is a part of a line and stays in it.
 */
final class Shortcodes
{
    /** The shortcode of an event: [eventgallery event="..."]. */
    public const EVENT = 'eventgallery';

    /** The shortcode of one image of an event: [eventgallery-image event="..." file="..."]. */
    public const IMAGE = 'eventgallery-image';

    /**
     * The shortcode of a list of events: [eventgallery-events]. The page it stands on is a
     * placement - events get their addresses below it (Addresses\PlacementRegistry, where
     * Plugin::boot() declares the name) -, and the list is the page of that address (EventsList).
     */
    public const EVENTS = 'eventgallery-events';

    /**
     * The shortcode of the page of the categories: [eventgallery-categories]. The page it stands
     * on is a placement - the categories below its category, the events and their images get
     * their addresses below it (Addresses\PlacementRegistry, declared in Plugin::boot()) -, and
     * the category of the address is the page of that address (CategoriesList). What the menu
     * item "Categories - List" is on Joomla.
     */
    public const CATEGORIES = 'eventgallery-categories';

    /**
     * The shortcode of the event access page: [eventgallery-access]. The page it stands on
     * takes a password and leads to the event it opens (EventAccess); it is a placement which
     * shows no event (Addresses\PlacementRegistry).
     */
    public const ACCESS = 'eventgallery-access';

    /**
     * The shortcode of the cart page: [eventgallery-cart]. The page it stands on shows the cart
     * of the visitor (CartDisplay) and is where *View cart* and *Go to cart* lead; it is a
     * placement which shows no event (Addresses\PlacementRegistry). `wp eventgallery page create
     * cart` makes it.
     */
    public const CART = 'eventgallery-cart';

    /**
     * The shortcode of the checkout page: [eventgallery-checkout]. `wp eventgallery page create
     * checkout` makes the page it stands on, which holds the steps of the checkout
     * (CheckoutDisplay); it is a placement which shows no event, where the Checkout button of the
     * cart page leads.
     */
    public const CHECKOUT = 'eventgallery-checkout';

    /**
     * The shortcode of the orders page: [eventgallery-orders]. `wp eventgallery page create
     * orders` makes the page it stands on, the tracking form of a guest and the orders of a member
     * (OrdersDisplay); it is a placement which shows no event (Addresses\PlacementRegistry).
     */
    public const ORDERS = 'eventgallery-orders';

    /**
     * No shortcode of its own: the name of the rules of `[eventgallery event="..." mode="page"]`,
     * the page of an event (ATTRIBUTES, isThePageOfAnEvent(), EventDisplay). With that mode
     * the shortcode is no tag in a text: it makes the page it stands on the page of the event -
     * what the menu item "Event" is on Joomla -, and takes the options of that page in place
     * of the attributes of a tag.
     */
    public const EVENT_PAGE = 'eventgallery mode="page"';

    /** The mode with which `[eventgallery]` is the page of its event. */
    public const MODE_PAGE = 'page';

    /** What a value is: anything but nothing. */
    private const ANY = 'any';

    /** A whole number, 0 or more. */
    private const NUMBER = 'number';

    /** A whole number above 0. */
    private const SIZE = 'size';

    /** Two numbers with a colon, or the word none. */
    private const RATIO = 'ratio';

    /** 1 or 0; true, false, yes and no are read as well. */
    private const SWITCH = 'switch';

    /**
     * true or false; yes, no, 1 and 0 are read as well. The same thing as a switch, written as
     * the tag of Joomla writes this one attribute (`crop`), and handed to Tags that way.
     */
    private const FLAG = 'flag';

    /**
     * The attributes of a shortcode, by its name: the names of the tag of Joomla, and what a
     * value of each is - a kind of value, or the words it takes. This is what the shortcode
     * offers, and what a note names when it lists the attributes or the words of one. The
     * first word of `mode` is the one a tag has which names none.
     */
    private const ATTRIBUTES = [
        self::EVENT => [
            'event' => self::ANY,
            // `page` is read before these rules (EVENT_PAGE); `link` shows the thumbnails as
            // links to the page of the event
            'mode' => ['thumbnails', 'imagelist', 'grid', 'tiles', 'square', 'ajaxpaging', 'hidden', 'link', self::MODE_PAGE],
            // what a click on an image opens, in every layout: the lightbox or the page of the
            // event, the two link modes of a tag of Joomla
            'linkmode' => ['lightbox', 'link'],
            'max_images' => self::NUMBER,
            'offset' => self::NUMBER,
            'thumb_width' => self::SIZE,
            'image_ratio' => self::RATIO,
            // the image list: the height of a row and the rows of the first image
            'row_height' => self::SIZE,
            'first_image_rows' => self::SIZE,
            'attr' => ['images', 'displayname', 'text'],
            'type' => ['full', 'intro'],
            'use_slider' => self::SWITCH,
            'slider_rows' => self::SIZE,
            'slider_autoplay' => self::NUMBER,
            // the cart buttons of the thumbnails, where the site sells (TagView::offers())
            'use_cart' => self::SWITCH,
        ],
        self::IMAGE => [
            'event' => self::ANY,
            'file' => self::ANY,
            'attr' => ['image', 'figure', 'title', 'caption', 'id'],
            'mode' => ['lightbox', 'raw', 'link'],
            'thumb_width' => self::SIZE,
            'crop' => self::FLAG,
            'cssclass' => self::ANY,
            'use_cart' => self::SWITCH,
        ],
        // the options of the menu item "Events - List" of Joomla, under their names
        // (site/tmpl/events/default.xml) - without the category and the tags, which the plugin
        // gets with its event screen. A size of 0 is every event on one page.
        self::EVENTS => [
            'events_layout' => ['default', 'tiles', 'list', 'imagelist'],
            'sort_events_by' => ['ordering', 'date_asc', 'date_desc', 'name_asc', 'name_desc'],
            'max_events_per_page' => self::NUMBER,
            'greetings' => self::ANY,
            'show_date' => self::SWITCH,
            'show_text' => self::SWITCH,
            'show_imagecount' => self::SWITCH,
            'show_eventhits' => self::SWITCH,
            'hide_mainimage_for_password_protected_event' => self::SWITCH,
            'hide_mainimage_for_usergroup_protected_event' => self::SWITCH,
            'events_image_list_thumbnail_height' => self::SIZE,
            'events_image_list_thumbnail_first_item_height' => self::SIZE,
            // the page of an event below the list
            'event_layout' => EventDisplay::LAYOUTS,
            'use_event_paging' => self::SWITCH,
            'max_images_per_page' => self::NUMBER,
            'use_back_button' => self::SWITCH,
        ],
        // the options of the menu item "Categories - List" of Joomla, under their names
        // (site/tmpl/categories/default.xml), and the category the page starts at: its path of
        // slugs (`landscapes/islands`), the root of the categories without one. A size of 0 is
        // every event of a category on one page.
        self::CATEGORIES => [
            'category' => self::ANY,
            'categories_layout' => ['tiles', 'textlinks'],
            'events_layout' => ['default', 'tiles', 'list', 'imagelist'],
            'sort_events_by' => ['ordering', 'date_asc', 'date_desc', 'name_asc', 'name_desc'],
            'max_events_per_page' => self::NUMBER,
            'greetings' => self::ANY,
            'show_category_subcategories_headline' => self::SWITCH,
            'show_items_per_category_count' => self::SWITCH,
            'show_items_per_category_count_recursive' => self::SWITCH,
            'show_items_per_category_recursive' => self::SWITCH,
            'show_date' => self::SWITCH,
            'show_text' => self::SWITCH,
            'show_imagecount' => self::SWITCH,
            'show_eventhits' => self::SWITCH,
            'hide_mainimage_for_password_protected_event' => self::SWITCH,
            'hide_mainimage_for_usergroup_protected_event' => self::SWITCH,
            'events_image_list_thumbnail_height' => self::SIZE,
            'events_image_list_thumbnail_first_item_height' => self::SIZE,
            // the page of an event below the categories
            'event_layout' => EventDisplay::LAYOUTS,
            'use_event_paging' => self::SWITCH,
            'max_images_per_page' => self::NUMBER,
            'use_back_button' => self::SWITCH,
        ],
        // the page of one event: the options of the menu item "Event" of Joomla and of its
        // page, under their names. A page size of 0 is every image on one page.
        self::EVENT_PAGE => [
            'event' => self::ANY,
            'mode' => [self::MODE_PAGE],
            'event_layout' => EventDisplay::LAYOUTS,
            'use_event_paging' => self::SWITCH,
            'max_images_per_page' => self::NUMBER,
            'event_image_list_thumbnail_height' => self::SIZE,
            'event_image_list_thumbnail_first_item_height' => self::SIZE,
        ],
        // the option of the menu item "Event Access" of Joomla, under its name
        // (site/tmpl/eventaccess/default.xml): what a visitor reads above the field
        self::ACCESS => [
            'eventaccess_instructions' => self::ANY,
        ],
        // the cart page has no option of its own: its text and its buttons are the component's
        self::CART => [],
        // nor has the orders page
        self::ORDERS => [],
        // nor has the checkout page
        self::CHECKOUT => [],
    ];

    /**
     * The shortcodes which are the content tags of Joomla: what holdsATag() looks for in a
     * text. The list of events is the page of a request and no tag in a text.
     */
    private const TAGS = [self::EVENT, self::IMAGE];

    /**
     * What a shortcode reads besides: the attributes and the words of a tag of Joomla which
     * the plugin cannot honour yet, and one older name. `mode=lightbox` is what `thumbnails`
     * was called (Tags::DEFAULT_MODE). A slice which brings what a word needs moves the word
     * up, as the page of an event did for `mode=link` and the link mode `link`, and the shop
     * for `use_cart`.
     *
     * An image tag of Joomla with `mode=hidden` is drawn as one with `mode=lightbox` (the
     * layout of the tag), so the word is read and means that. (Until the plugin showed all
     * six layouts of the page of an event, the missing ones were read here as words of
     * `event_layout`.)
     */
    private const ALSO_READ = [
        self::EVENT => [
            'mode' => ['lightbox'],
        ],
        self::IMAGE => [
            'mode' => ['hidden'],
        ],
        self::EVENTS => [],
        self::CATEGORIES => [],
        self::EVENT_PAGE => [],
        self::ACCESS => [],
        self::CART => [],
        self::ORDERS => [],
        self::CHECKOUT => [],
    ];

    /**
     * The values of `attr` with which a tag shows images, by shortcode. The first is the one
     * of a tag which names none - or names a word the attribute does not take.
     */
    private const SHOWS_IMAGES = [
        self::EVENT => ['images'],
        self::IMAGE => ['image', 'figure'],
    ];

    /**
     * The marks around what a shortcode rendered as a block, while a content is filtered
     * (render(), outOfItsParagraph()). Comments, so that a content which keeps one - a filter
     * of somebody else which ends the filtering early - shows nothing of it.
     */
    private const BLOCK_OPENS = '<!--eventgallery:block-->';

    private const BLOCK_CLOSES = '<!--/eventgallery:block-->';

    /** A shortcode as it is written, for the note of one which lacks what it cannot do without. */
    private const EXAMPLES = [
        self::EVENT => '[eventgallery event="folder-name"]',
        self::IMAGE => '[eventgallery-image event="folder-name" file="image.jpg"]',
    ];

    /**
     * Registers the shortcode, and what prepares a page for it. Called when the plugin starts,
     * in every request: the editor, the REST API and the excerpt of a post have to know the
     * shortcode as well.
     */
    public static function register(): void
    {
        add_shortcode(self::EVENT, [self::class, 'event']);
        add_shortcode(self::IMAGE, [self::class, 'image']);
        add_shortcode(self::EVENTS, [self::class, 'events']);
        add_shortcode(self::CATEGORIES, [self::class, 'categories']);
        add_shortcode(self::ACCESS, [self::class, 'access']);
        add_shortcode(self::CART, [self::class, 'cart']);
        add_shortcode(self::ORDERS, [self::class, 'orders']);
        add_shortcode(self::CHECKOUT, [self::class, 'checkout']);
        add_action('wp_enqueue_scripts', [self::class, 'prepareThePage']);

        // behind the shortcodes (11), in the content of a post and of a block widget
        add_filter('the_content', [self::class, 'outOfItsParagraph'], 12);
        add_filter('widget_block_content', [self::class, 'outOfItsParagraph'], 12);
    }

    /**
     * The handler of [eventgallery]. WordPress hands over the attributes as it read them - an
     * empty text for a shortcode without one -, the text between an opening and a closing
     * tag, which this shortcode does not have, and the name of the shortcode.
     *
     * @param array<int|string, string>|string $attributes
     */
    public static function event($attributes = [], $content = null, $shortcode = ''): string
    {
        $attributes = \is_array($attributes) ? $attributes : [];
        if (self::isThePageOfAnEvent($attributes)) {
            // the page of the event, on the page which is its placement: a block
            $html = EventDisplay::showOnItsPage($attributes);

            return self::inAContent() ? self::BLOCK_OPENS . $html . self::BLOCK_CLOSES : $html;
        }

        return self::render(self::EVENT, $attributes);
    }

    /**
     * Whether the attributes of an `[eventgallery]` make it the page of its event: the mode
     * `page`, in any case and in curly quotes as every word of an attribute is read. What
     * the registry of the placements asks for every `[eventgallery]` of a page
     * (Addresses\PlacementRegistry::shortcode(), Plugin::boot()).
     *
     * @param array<int|string, mixed> $attributes as they are written
     */
    public static function isThePageOfAnEvent(array $attributes): bool
    {
        $mode = $attributes['mode'] ?? '';

        return \is_scalar($mode) && strtolower(self::unquoted((string) $mode)) === self::MODE_PAGE;
    }

    /**
     * The handler of [eventgallery-image].
     *
     * @param array<int|string, string>|string $attributes
     */
    public static function image($attributes = [], $content = null, $shortcode = ''): string
    {
        return self::render(self::IMAGE, \is_array($attributes) ? $attributes : []);
    }

    /**
     * The handler of [eventgallery-events]: the list of the events, on the page which is its
     * placement (EventsList::showOnItsPage()). A list is a block: it leaves no paragraph behind.
     *
     * @param array<int|string, string>|string $attributes
     */
    public static function events($attributes = [], $content = null, $shortcode = ''): string
    {
        $html = EventsList::showOnItsPage(\is_array($attributes) ? $attributes : []);

        return self::inAContent() ? self::BLOCK_OPENS . $html . self::BLOCK_CLOSES : $html;
    }

    /**
     * The handler of [eventgallery-categories]: the page of the categories, on the page which is
     * its placement (CategoriesList::showOnItsPage()). A page is a block: it leaves no paragraph
     * behind.
     *
     * @param array<int|string, string>|string $attributes
     */
    public static function categories($attributes = [], $content = null, $shortcode = ''): string
    {
        $html = CategoriesList::showOnItsPage(\is_array($attributes) ? $attributes : []);

        return self::inAContent() ? self::BLOCK_OPENS . $html . self::BLOCK_CLOSES : $html;
    }

    /**
     * The handler of [eventgallery-access]: the event access page, on the page which is its
     * placement (EventAccess::showOnItsPage()). A form is a block: it leaves no paragraph behind.
     *
     * @param array<int|string, string>|string $attributes
     */
    public static function access($attributes = [], $content = null, $shortcode = ''): string
    {
        $html = EventAccess::showOnItsPage(\is_array($attributes) ? $attributes : []);

        return self::inAContent() ? self::BLOCK_OPENS . $html . self::BLOCK_CLOSES : $html;
    }

    /**
     * The handler of [eventgallery-cart]: the cart page, on the page which is its placement
     * (CartDisplay::showOnItsPage()). The cart is a block: it leaves no paragraph behind.
     *
     * @param array<int|string, string>|string $attributes
     */
    public static function cart($attributes = [], $content = null, $shortcode = ''): string
    {
        $html = CartDisplay::showOnItsPage(\is_array($attributes) ? $attributes : []);

        return self::inAContent() ? self::BLOCK_OPENS . $html . self::BLOCK_CLOSES : $html;
    }

    /**
     * The handler of [eventgallery-checkout]: the checkout page, on the page which is its
     * placement (CheckoutDisplay::showOnItsPage()). A block: it leaves no paragraph behind.
     *
     * @param array<int|string, string>|string $attributes
     */
    public static function checkout($attributes = [], $content = null, $shortcode = ''): string
    {
        $html = CheckoutDisplay::showOnItsPage(\is_array($attributes) ? $attributes : []);

        return self::inAContent() ? self::BLOCK_OPENS . $html . self::BLOCK_CLOSES : $html;
    }

    /**
     * The handler of [eventgallery-orders]: the orders page, on the page which is its placement
     * (OrdersDisplay::showOnItsPage()). A page is a block: it leaves no paragraph behind.
     *
     * @param array<int|string, string>|string $attributes
     */
    public static function orders($attributes = [], $content = null, $shortcode = ''): string
    {
        $html = OrdersDisplay::showOnItsPage(\is_array($attributes) ? $attributes : []);

        return self::inAContent() ? self::BLOCK_OPENS . $html . self::BLOCK_CLOSES : $html;
    }

    /**
     * The attributes of a shortcode as it keeps them, and a note for everything it does not
     * take (read()): for who renders a shortcode outside this class, and for the options of a
     * placement (Addresses\PlacementRegistry::readWith()).
     *
     * @param string                    $shortcode  EVENT, IMAGE, EVENTS, CATEGORIES, EVENT_PAGE or ACCESS
     * @param array<int|string, string> $attributes as WordPress read them
     *
     * @return array{0: array<string, string>, 1: string[]} the values and the notes
     */
    public static function attributes(string $shortcode, array $attributes): array
    {
        return self::read($shortcode, $attributes);
    }

    /**
     * The names of the attributes a shortcode offers: what a block around the shortcode hands
     * on of its own attributes (Blocks), and what a test holds the two to.
     *
     * @param string $shortcode EVENT, IMAGE, EVENTS, CATEGORIES, EVENT_PAGE or ACCESS
     *
     * @return string[]
     */
    public static function names(string $shortcode): array
    {
        return array_keys(self::ATTRIBUTES[$shortcode]);
    }

    /**
     * What a tag prints for its attributes, as the shortcode prints it - the same reading,
     * the same notes, the same bundle - without the marks of a shortcode in a text: for who
     * shows a tag and is a block already (Blocks). Nothing in a paragraph has to be undone
     * for it.
     *
     * @param string                    $shortcode  EVENT or IMAGE
     * @param array<int|string, string> $attributes as a shortcode would carry them
     */
    public static function markup(string $shortcode, array $attributes): string
    {
        return self::render($shortcode, $attributes, false);
    }

    /**
     * Whether a tag with this `attr` shows images - and needs the bundle. A word the attribute
     * does not take is ignored, so the tag shows what one without the attribute shows.
     *
     * @param string $shortcode EVENT or IMAGE
     */
    public static function showsImages(string $shortcode, string $attr): bool
    {
        $attr = strtolower(self::unquoted($attr));

        return \in_array(\in_array($attr, self::ATTRIBUTES[$shortcode]['attr'], true) ? $attr : self::SHOWS_IMAGES[$shortcode][0], self::SHOWS_IMAGES[$shortcode], true);
    }

    /**
     * On wp_enqueue_scripts, before WordPress prints the head: when the page which is being
     * built holds a tag which shows images, the bundle of the frontend and the rules of the
     * breakpoints go into the head (Tags::enqueue()). A page without one loads nothing. A
     * page of Event Gallery - the list of events of a placement - is known by its request, not
     * by its content: Pages::prepare() renders it here, so that its bundle and the rules of its
     * list stand in the head on a classic theme as well.
     *
     * Looked at: the content of the posts of the main query - a single post or page, and every
     * post of a list of posts - and the text and block widgets of the sidebars of the theme.
     * Not seen: a shortcode a theme renders itself (do_shortcode() in a template), one in a
     * custom field or in a reusable block. Such a tag loads the bundle while it is rendered:
     * the script is then printed at the end of the body, and the stylesheet where WordPress
     * prints a style which came late - since 6.9 it holds the page of a classic theme back
     * and moves such a style into the head, on a site which switched that off at the end of
     * the body. A block theme renders its whole template before the head, so there every tag
     * loads the bundle in time by itself.
     *
     * The first tag of the request loads its first row of images eagerly, whichever post it
     * stands in (Tags::startText() is not called per post): in a list of posts the first
     * gallery is the one which may stand in the first screen.
     */
    public static function prepareThePage(): void
    {
        Pages::prepare();

        if (self::thePageHoldsATag()) {
            Tags::enqueue();
        }
    }

    /**
     * Takes what a shortcode rendered as a block out of the paragraph it is alone in: the
     * images of an event, a text of an event which holds paragraphs, the figure of an image -
     * and a shortcode which rendered nothing, so that no empty paragraph is left.
     *
     * A gallery is a block, and a `<p>` cannot hold one: a browser closes the paragraph in
     * front of the gallery and opens an empty one behind it, each with its margin. A shortcode
     * ends up in a paragraph in two ways. Somebody typed it into a paragraph of the block
     * editor - what one does who does not know the shortcode block -, and WordPress takes a
     * shortcode only out of a plain `<p>` (shortcode_unautop()), not out of one with the class
     * of a block. Or it stands alone in a line of the classic editor, in a post which is
     * rendered after a post of the block editor - a list of posts: WordPress then makes its
     * paragraphs after it looked for such shortcodes (do_blocks() takes wpautop() out of the
     * filters and puts it back at their end).
     *
     * So this is decided on what was rendered, not on what was written: render() marks a block
     * while the content of a post or a widget is filtered, and this filter runs behind the
     * shortcodes (priority 12; do_shortcode() is 11). It takes the paragraph away which holds
     * a marked block and nothing else, and every mark. The content plugin of Joomla does the
     * same for its tags (TagRenderer::replaceTag()). What is a part of a line - an image, the
     * name of an event, the title of an image - is not marked and stays where it is, and so
     * does a block between the words of a paragraph: that paragraph is the editor's.
     *
     * @param string $content the content with its shortcodes run
     */
    public static function outOfItsParagraph($content)
    {
        if (!\is_string($content) || !str_contains($content, self::BLOCK_OPENS)) {
            return $content;
        }

        $result = '';
        $offset = 0;
        while (($opens = strpos($content, self::BLOCK_OPENS, $offset)) !== false) {
            $closes = strpos($content, self::BLOCK_CLOSES, $opens);
            if ($closes === false) {
                break;
            }
            $before = substr($content, $offset, $opens - $offset);
            $block = substr($content, $opens + \strlen(self::BLOCK_OPENS), $closes - $opens - \strlen(self::BLOCK_OPENS));
            $offset = $closes + \strlen(self::BLOCK_CLOSES);

            // the paragraph the block is alone in: its start right in front, its end right behind
            if (
                preg_match('~<p(?:\s[^>]*)?>(?:\s|<br\s*/?>)*$~', substr($before, -400), $start)
                && preg_match('~\G(?:\s|<br\s*/?>)*</p>~', $content, $end, 0, $offset)
            ) {
                $before = substr($before, 0, -\strlen($start[0]));
                $offset += \strlen($end[0]);
            }
            $result .= $before . $block;
        }

        return str_replace([self::BLOCK_OPENS, self::BLOCK_CLOSES], '', $result . substr($content, $offset));
    }

    /** Whether the content of a post or of a block widget is being filtered: outOfItsParagraph() follows. */
    private static function inAContent(): bool
    {
        return doing_filter('the_content') || doing_filter('widget_block_content');
    }

    /**
     * Whether a text holds a shortcode of Event Gallery which shows images - one which prints
     * the name or a text of an event needs no bundle. A shortcode inside another one is found
     * as well; one written with doubled brackets is an example in a text and no shortcode. A
     * shortcode whose `attr` is no word of the attribute shows images: the value is ignored.
     */
    public static function holdsATag(string $text): bool
    {
        // a block of an event or of an image is the same tag (Blocks)
        if (Blocks::showImagesIn($text)) {
            return true;
        }
        if (!str_contains($text, '[' . self::EVENT)) {
            return false;
        }
        if (!preg_match_all('/' . get_shortcode_regex(self::TAGS) . '/', $text, $found, PREG_SET_ORDER)) {
            return false;
        }

        foreach ($found as $shortcode) {
            if ($shortcode[1] === '[' && $shortcode[6] === ']') {
                continue;
            }
            $read = shortcode_parse_atts($shortcode[3]);
            if ($shortcode[2] === self::EVENT && \is_array($read) && self::isThePageOfAnEvent($read)) {
                // the page of an event is known by its request (Pages::prepare()), and shows
                // nothing anywhere else
                continue;
            }
            if (\in_array(self::attrOf($shortcode[2], $shortcode[3]), self::SHOWS_IMAGES[$shortcode[2]], true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * What a shortcode in a text shows: the word of its `attr`, or the one of a shortcode
     * which names none - also for a word the attribute does not take, which is ignored.
     *
     * @param string $shortcode  the name of the shortcode
     * @param string $attributes its attributes as they are written
     */
    private static function attrOf(string $shortcode, string $attributes): string
    {
        $read = shortcode_parse_atts($attributes);
        $attr = \is_array($read) ? strtolower(self::unquoted((string) ($read['attr'] ?? ''))) : '';

        return \in_array($attr, self::ATTRIBUTES[$shortcode]['attr'], true) ? $attr : self::SHOWS_IMAGES[$shortcode][0];
    }

    private static function thePageHoldsATag(): bool
    {
        global $wp_query;

        if ($wp_query instanceof \WP_Query) {
            foreach ((array) $wp_query->posts as $post) {
                // a post behind a password shows a form in place of its content
                if ($post instanceof \WP_Post && !post_password_required($post) && self::holdsATag((string) $post->post_content)) {
                    return true;
                }
            }
        }

        foreach (self::widgetTexts() as $text) {
            if (self::holdsATag($text)) {
                return true;
            }
        }

        return false;
    }

    /**
     * The texts of the widgets which run shortcodes - the block widget and the text widget -
     * in the sidebars of the theme. The widgets a theme does not show are left out: the
     * inactive ones, and those of a sidebar the theme does not have (a block theme has none,
     * and a new site still stores the widgets of a sidebar). The list is the option WordPress
     * keeps it in: the function which reads it for WordPress itself is not one a plugin calls.
     * A widget which another plugin hides on this page is therefore seen all the same, and
     * the page gets the bundle without showing a gallery - which costs a request and no more.
     *
     * @return string[]
     */
    private static function widgetTexts(): array
    {
        $texts = [];
        $fields = ['block' => 'content', 'text' => 'text'];

        foreach ((array) get_option('sidebars_widgets', []) as $sidebar => $widgets) {
            if ($sidebar === 'wp_inactive_widgets' || !\is_array($widgets) || !is_registered_sidebar($sidebar)) {
                continue;
            }
            foreach ($widgets as $widget) {
                if (!preg_match('/^(block|text)-(\d+)$/', (string) $widget, $id)) {
                    continue;
                }
                $settings = get_option('widget_' . $id[1]);
                $text = \is_array($settings) ? ($settings[(int) $id[2]][$fields[$id[1]]] ?? '') : '';
                if (\is_string($text) && $text !== '') {
                    $texts[] = $text;
                }
            }
        }

        return $texts;
    }

    /**
     * @param string                    $shortcode  EVENT or IMAGE
     * @param array<int|string, string> $attributes as WordPress read them
     * @param bool                      $inAText    whether a block is marked while a content is
     *                                              filtered (outOfItsParagraph()); a block of
     *                                              the editor stands in no paragraph
     */
    private static function render(string $shortcode, array $attributes, bool $inAText = true): string
    {
        [$values, $notes] = self::read($shortcode, $attributes);

        $showsImages = \in_array($values['attr'] ?? self::SHOWS_IMAGES[$shortcode][0], self::SHOWS_IMAGES[$shortcode], true);
        if ($showsImages && is_feed()) {
            return '';
        }

        // a block, or nothing: what leaves no paragraph behind (TagOutput::$block)
        $block = true;
        try {
            $output = $shortcode === self::IMAGE ? Tags::image($values) : Tags::event($values);
            $notes = array_merge($notes, self::refusals($shortcode, $output));

            // asked only for who is told: a visitor pays for no look at the disk
            if (Notice::isShown() && $output->refusals === []) {
                $notes = array_merge($notes, self::state($shortcode, $values, $showsImages));
            }
            $html = $output->html;
            $block = $output->block;
        } catch (\Throwable $error) {
            // A gallery never takes the page down with it: a visitor sees nothing in its place,
            // an editor a note, and the log of Event Gallery keeps what happened.
            $html = '';
            $notes[] = Notice::failed($error->getMessage() !== '' ? $error->getMessage() : \get_class($error));
            self::log($shortcode, $error);
        }

        $html .= Notice::isShown() ? Notice::of($notes) : '';

        return $inAText && $block && self::inAContent() ? self::BLOCK_OPENS . $html . self::BLOCK_CLOSES : $html;
    }

    /**
     * Reads the attributes of a shortcode: the values it keeps, by the names Tags knows, and a
     * note for everything it does not take - a part which is no attribute (WordPress hands it
     * over under a number: a word without a value, a value in curly quotes), an attribute the
     * shortcode does not know, a value an attribute does not take. An empty value counts as
     * left out, as in a tag of Joomla, and a value in curly quotes is read without them.
     *
     * @param array<int|string, string> $attributes
     *
     * @return array{0: array<string, string>, 1: string[]} the values and the notes
     */
    private static function read(string $shortcode, array $attributes): array
    {
        $offered = self::ATTRIBUTES[$shortcode];
        $alsoRead = self::ALSO_READ[$shortcode];
        $values = [];
        $notes = [];

        foreach ($attributes as $name => $value) {
            $value = $name === 'event' || $name === 'file' ? self::named((string) $value) : self::unquoted((string) $value);
            if (\is_int($name)) {
                $notes[] = Notice::noAttribute($value);
                continue;
            }
            if (!isset($offered[$name]) && !isset($alsoRead[$name])) {
                $notes[] = Notice::unknownAttribute($name, array_keys($offered));
                continue;
            }
            if ($value === '') {
                continue;
            }

            $read = null;
            foreach ([$offered[$name] ?? null, $alsoRead[$name] ?? null] as $kind) {
                $read ??= $kind === null ? null : self::value($kind, $value);
            }
            if ($read === null) {
                $notes[] = Notice::unknownValue($name, $value, $offered[$name] ?? $alsoRead[$name]);
                continue;
            }
            $values[$name] = $read;
        }

        return [$values, $notes];
    }

    /**
     * The name of an event or of a file as a tag carries it: without the white space and the
     * typographic quotes around it (unquoted()), and with a character reference read as the
     * character it stands for. WordPress writes an ampersand of a text as `&amp;` - the block
     * editor in every paragraph, the classic editor for who may not write any markup -, so
     * `[eventgallery event="Tom & Anna"]` arrives as `Tom &amp; Anna`. No name of an event or of
     * a file holds a character reference (Folder\FolderName, File\FileName refuse one), so
     * the reading cannot take one name for another.
     *
     * Public for the registry of the placements, which reads a shortcode itself and has to
     * read the same name (Addresses\PlacementRegistry).
     */
    public static function named(string $value): string
    {
        $value = self::unquoted($value);

        return FileName::holdsAnEntity($value) ? self::unquoted(html_entity_decode($value, ENT_QUOTES, 'UTF-8')) : $value;
    }

    /**
     * A value without the white space and the typographic quotes around it. A shortcode which
     * was copied from a web page or typed in a word processor has curly quotes, which
     * WordPress reads as a part of the value: the event is then looked for with the quotes in
     * its name. No folder name and no word of an attribute starts or ends with one.
     */
    private static function unquoted(string $value): string
    {
        // the single and the double quotes of typography, the angle quotes and the primes
        $quotes = '\x{2018}-\x{201F}\x{00AB}\x{00BB}\x{2039}\x{203A}\x{2032}\x{2033}';
        $trimmed = preg_replace('/^[\s' . $quotes . ']+|[\s' . $quotes . ']+$/u', '', $value);

        return trim($trimmed ?? $value);
    }

    /**
     * A value as Tags takes it, or null for one the attribute does not take.
     *
     * @param string|string[] $kind a kind of value, or the words an attribute takes
     */
    private static function value($kind, string $value): ?string
    {
        if (\is_array($kind)) {
            $word = strtolower($value);

            return \in_array($word, $kind, true) ? $word : null;
        }

        switch ($kind) {
            case self::NUMBER:
                return preg_match('/^\d{1,9}$/', $value) ? (string) (int) $value : null;
            case self::SIZE:
                return preg_match('/^\d{1,9}$/', $value) && (int) $value > 0 ? (string) (int) $value : null;
            case self::RATIO:
                $ratio = strtolower($value);

                return $ratio === 'none' || preg_match('/^\d+(?:\.\d+)?:\d+(?:\.\d+)?$/', $ratio) ? $ratio : null;
            case self::SWITCH:
            case self::FLAG:
                $switch = ['1' => '1', 'true' => '1', 'yes' => '1', '0' => '0', 'false' => '0', 'no' => '0'];
                $on = $switch[strtolower($value)] ?? null;
                if ($on === null || $kind === self::SWITCH) {
                    return $on;
                }

                return $on === '1' ? 'true' : 'false';
            default:
                return $value;
        }
    }

    /**
     * What the plugin could not do of what the tag asked for, as notes.
     *
     * @return string[]
     */
    private static function refusals(string $shortcode, TagOutput $output): array
    {
        $notes = [];
        foreach ($output->refusals as $refusal) {
            $notes[] = Notice::refused($refusal, self::EXAMPLES[$shortcode]);
        }

        return $notes;
    }

    /**
     * What a tag which was rendered as it was written leaves unsaid: an event which does not
     * exist or is not published - Tags shows nothing then, as Joomla does; an event with a
     * password or for roles is neither, and shows its placeholder -, an event without
     * an image, images whose thumbnails were not made and videos, which have none yet. Tags
     * prints the address of a thumbnail without asking whether the file is there. For the
     * shortcode of an image: an image the event does not have or which is not published - one
     * sentence for both -, its thumbnails, a video.
     *
     * @param array<string, string> $values
     *
     * @return string[]
     */
    private static function state(string $shortcode, array $values, bool $showsImages): array
    {
        $name = $values['event'] ?? '';
        if ($name === '') {
            return [];
        }

        $access = ImageAccess::getInstance();
        $event = FolderFactory::getInstance()->getFolder($name);
        $shown = $event instanceof Folder ? $access->canShowInArticle($event) : null;
        if ($shown !== null && ($shown->because(Reason::LOCKED) || $shown->because(Reason::NOT_VISIBLE))) {
            // a protected event shows its placeholder, which links the page of the event
            // (Tags says so where it has no page to link): nothing is wrong with the tag
            return [];
        }
        if ($shown === null || !$shown->allowed) {
            return [Notice::noSuchEvent($name)];
        }

        if ($shortcode === self::IMAGE) {
            $file = $values['file'] ?? '';
            if ($file === '') {
                return [];
            }
            try {
                $image = FileFactory::getInstance()->getFile($name, $file);
            } catch (\InvalidArgumentException $none) {
                // what the factory says for a file name the event has no row of
                $image = null;
            }
            if (!$image instanceof File || !$access->canShowInArticle($image)->allowed) {
                return [Notice::noSuchImage($name, $file)];
            }
            if (!$showsImages) {
                return [];
            }
            if (Plugin::leavesOut($image)) {
                return [Notice::video($name, $file)];
            }

            return ThumbnailGenerator::lacksAThumbnail($image) ? [Notice::thumbnailMissing($name, $file)] : [];
        }

        if (!$showsImages) {
            return [];
        }

        $images = $event->getFiles();
        if ($images === []) {
            return [Notice::noImages($name)];
        }

        $videos = 0;
        $withoutThumbnails = 0;
        foreach ($images as $image) {
            if (!$image instanceof File) {
                continue;
            }
            if (Plugin::leavesOut($image)) {
                $videos++;
            } elseif (ThumbnailGenerator::lacksAThumbnail($image)) {
                $withoutThumbnails++;
            }
        }

        $notes = [];
        if ($withoutThumbnails > 0) {
            $notes[] = Notice::thumbnailsMissing($name, $withoutThumbnails, \count($images));
        }
        if ($videos > 0) {
            $notes[] = Notice::videos($name, $videos);
        }

        return $notes;
    }

    private static function log(string $shortcode, \Throwable $error): void
    {
        try {
            Container::logger()->log(
                LoggerInterface::GENERAL,
                LoggerInterface::ERROR,
                '[' . $shortcode . '] could not be rendered: ' . \get_class($error) . ': ' . $error->getMessage()
                    . ' in ' . $error->getFile() . ':' . $error->getLine()
            );
        } catch (\Throwable $ignored) {
            // the log is the last thing which may take the page down
        }
    }
}
