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
use Svenbluege\Component\Eventgallery\Site\Library\ContentTag\TagContext;
use Svenbluege\Component\Eventgallery\Site\Library\Form\LayoutPreviewField;
use Svenbluege\Component\Eventgallery\Site\Library\Page\EventPage;
use Svenbluege\Component\Eventgallery\Site\Library\Port\LoggerInterface;
use Svenbluege\Component\Eventgallery\Site\Library\View\PageAssets;
use Svenbluege\Eventgallery\WordPress\Addresses\PlacementRegistry;
use Svenbluege\Eventgallery\WordPress\Rest\EventsRoute;

defined('ABSPATH') || exit;

/**
 * The blocks of Event Gallery: `eventgallery/events` (a list of events),
 * `eventgallery/categories` (the page of the categories), `eventgallery/event` (the images of an
 * event, its name or its text), `eventgallery/image` (one image) and `eventgallery/access` (the
 * event access page) - the shortcodes for who builds a page in the block editor (decision D15).
 *
 * A block is **rendered by the server, by the code of its shortcode**: its attributes carry the
 * names of the attributes of the shortcode, are handed to the shortcode as a shortcode would
 * carry them (asShortcode()), and are read there - one reading, one set of rules for what a
 * value is, the same notes for who may edit the page, the same bundle on the page. So a block
 * and its shortcode with the same values print the same markup; the block puts it into the
 * element a block has (`<div class="wp-block-eventgallery-event alignwide">`), which carries
 * the alignment and the class an editor gave the block. A block which prints nothing prints
 * no element either.
 *
 * - **What a block is** stands in a `block.json` per block (blocks/<name>/block.json: the
 *   title, the attributes with their kinds, words and defaults, what the editor supports) -
 *   the file the plugin directory reads to list the blocks of a plugin -, and is registered
 *   from PHP on `init` in every request: a page, the REST API and the editor have to know the
 *   block. What an attribute may hold beyond its kind is decided by the shortcode.
 * - **The editor** gets one small script for the three blocks (blocks/editor.js: plain
 *   JavaScript on the globals of WordPress, no build step), the stylesheet of the bundle
 *   for its canvas and, for the previews in the canvas, the script of the bundle
 *   (enqueueForTheCanvas()). All three are loaded in the dashboard only: no page of the site
 *   carries a handle more for them. The script shows the settings of a block in the sidebar and its
 *   preview, which the server renders (the route `block-renderer` of WordPress). It is told
 *   in front of it whether its user gets the list of the events (`window.eventgalleryBlocks`,
 *   from Rest\EventsRoute::mayList()): who may not edit the posts of others types the
 *   folder name of an event, and the script does not ask the site for a list it refuses.
 *   The same object carries the pictures of the layouts (Form\LayoutPreviewField), which the
 *   sidebar shows as the buttons of a layout, as the options of the site do.
 * - **The preview** is this class's render callback inside a request of the REST API, for the
 *   user who edits (inThePreview()): he reads the notes a page would show him, and sees what
 *   the page would show him - never more. The list of events is shown for the attributes of
 *   the block (EventsList::preview()), although the page which is edited may be no placement;
 *   so is the page of the categories (CategoriesList::preview()).
 * - **A page** with the block of a list or of the categories is a placement, as with the shortcode
 *   (Addresses\PlacementRegistry, declared in Plugin::boot()). So is a page with the block of
 *   an event in the mode `page`: there the block is the page of the event, as
 *   `[eventgallery event="..." mode="page"]` is (EventDisplay), with the options of that page
 *   as its attributes. In every other mode it is a tag in a text and no placement. The editor
 *   previews the page of an event by its first images in the layout of the page
 *   (pagePreview()): the page itself - its paging, its password form - is the page of a request.
 * - **The bundle**: a block loads it as its shortcode does - while it is rendered (Tags), and
 *   before the head where the page is known to hold one (Shortcodes::prepareThePage(), which
 *   asks showImagesIn()).
 */
final class Blocks
{
    /** The block of a list of events: the page it stands on is a placement. */
    public const EVENTS = 'eventgallery/events';

    /** The block of the page of the categories: the page it stands on is a placement. */
    public const CATEGORIES = 'eventgallery/categories';

    /** The block of one event: its images, its name or its text. */
    public const EVENT = 'eventgallery/event';

    /** The block of one image of an event. */
    public const IMAGE = 'eventgallery/image';

    /** The block of the event access page: the page it stands on takes a password and leads to its event. */
    public const ACCESS = 'eventgallery/access';

    /** The shortcode a block is rendered by, by the name of the block. */
    public const SHORTCODES = [
        self::EVENTS => Shortcodes::EVENTS,
        self::CATEGORIES => Shortcodes::CATEGORIES,
        self::EVENT => Shortcodes::EVENT,
        self::IMAGE => Shortcodes::IMAGE,
        self::ACCESS => Shortcodes::ACCESS,
    ];

    /** The folder of the blocks in the folder of the plugin: <name>/block.json and editor.js. */
    public const FOLDER = 'blocks';

    /** The handle of the script of the editor, which every block.json names. */
    public const EDITOR_SCRIPT = 'eventgallery-blocks';

    /** The pictures of the layouts the sidebar of the editor shows (Form\LayoutPreviewField), by their names in blocks/editor.js. */
    public const LAYOUT_PICTURES = ['overlay', 'cards', 'textcards', 'imagelist', 'subcategories', 'chips', 'grid', 'masonry', 'squares', 'pageable', 'ajax', 'thumbnails', 'hidden'];

    /** How many images the preview of the page of an event shows at most. */
    private const PREVIEWED_IMAGES = 24;

    /**
     * The modes of a tag the preview of the page of an event is drawn with: the layouts of
     * the page which are a mode of a tag. The first stands in for a word which names none.
     */
    private const PREVIEW_MODES = ['imagelist', 'grid', 'tiles', 'square', 'ajaxpaging'];

    /** The layouts of the page of an event which are no mode of a tag, and the mode their preview is drawn with. */
    private const PREVIEWED_AS = ['simple' => 'grid', 'pageable' => 'imagelist'];

    /** The route of WordPress which renders the preview of a block, with the namespace of our blocks. */
    private const PREVIEW_ROUTE = '/wp/v2/block-renderer/eventgallery/';

    /** Whether the request which is being answered asks for the preview of a block of ours. */
    private static bool $preview = false;

    /** @var string[] the names of further blocks which show images (showsImagesToo()) */
    private static array $imageBlocks = [];

    /**
     * Called when the plugin starts, in every request.
     */
    public static function register(): void
    {
        add_action('init', [self::class, 'registerTypes']);
        add_action('enqueue_block_assets', [self::class, 'enqueueForTheCanvas']);

        // the preview of the editor: a request of the REST API which is read by a person
        add_filter('rest_request_before_callbacks', [self::class, 'previewStarts'], 10, 3);
        add_filter('rest_request_after_callbacks', [self::class, 'previewEnds'], 10, 3);
    }

    /**
     * On `init`: the block types, and - in the dashboard, where the editors are - what their
     * editor needs.
     */
    public static function registerTypes(): void
    {
        if (is_admin()) {
            self::registerForTheEditor();
        }

        $folder = \dirname(EVENTGALLERY_PLUGIN_FILE) . '/' . self::FOLDER . '/';
        foreach (array_keys(self::SHORTCODES) as $name) {
            // eventgallery/event is blocks/event/block.json
            register_block_type($folder . substr($name, \strlen('eventgallery/')), ['render_callback' => [self::class, 'render']]);
        }
    }

    /**
     * On `enqueue_block_assets` in the dashboard: the script of the page in the canvas of the
     * editor, where the preview stands. It stacks the tiles and fills the rows of an image list
     * as on the page; without it the cards of a preview stood in rows with gaps below the short
     * ones. editor.js tells it when a preview arrives. A page of the site gets the script from
     * the tag which is rendered, so nothing is enqueued there.
     */
    public static function enqueueForTheCanvas(): void
    {
        if (is_admin() && wp_script_is(Assets::handle(PageAssets::SCRIPT), 'registered')) {
            wp_enqueue_script(Assets::handle(PageAssets::SCRIPT));
        }
    }

    /**
     * The script of the editor, with its texts for the translations of the directory, and the
     * stylesheet of the bundle as the canvas of the editor loads it: with the colour scheme of
     * the site and the rules of the breakpoint editor for the lists a tag shows. WordPress
     * collects the styles of the canvas before it asks anybody to enqueue something for the
     * editor (the site editor and the widgets screen do), so the handles exist from `init` on.
     *
     * The stylesheet is the `editorStyle` of the blocks and not their `style`: a page of the
     * site gets the bundle from the tag which is rendered, with the script and the data the
     * script reads - a `style` would be all a site loads which does not load the assets of its
     * blocks on demand, and it would load it on every page.
     */
    private static function registerForTheEditor(): void
    {
        $file = self::FOLDER . '/editor.js';
        $path = \dirname(EVENTGALLERY_PLUGIN_FILE) . '/' . $file;
        wp_register_script(
            self::EDITOR_SCRIPT,
            plugins_url($file, EVENTGALLERY_PLUGIN_FILE),
            ['wp-api-fetch', 'wp-block-editor', 'wp-blocks', 'wp-components', 'wp-data', 'wp-element', 'wp-hooks', 'wp-i18n', 'wp-server-side-render'],
            is_file($path) ? EVENTGALLERY_VERSION . '-' . filemtime($path) : EVENTGALLERY_VERSION,
            ['in_footer' => true]
        );
        // with the path: the plugin's own files (languages/, from the build) come before a language pack
        wp_set_script_translations(self::EDITOR_SCRIPT, 'svenbluege-event-gallery', \dirname(EVENTGALLERY_PLUGIN_FILE) . '/languages');
        // What the script may ask the site for its user: the list of the events is for who
        // may edit the posts of others (Rest\EventsRoute). The script does not ask where the
        // answer is a refusal - a refused request is an error in the console of the browser -
        // and offers a field for the folder name instead.
        wp_add_inline_script(self::EDITOR_SCRIPT, 'window.eventgalleryBlocks = ' . wp_json_encode([
            'listsEvents' => EventsRoute::mayList(),
            'pictures' => array_combine(self::LAYOUT_PICTURES, array_map([LayoutPreviewField::class, 'svg'], self::LAYOUT_PICTURES)),
        ]) . ';', 'before');

        try {
            Assets::register();
            $stylesheet = Assets::handle(PageAssets::STYLESHEET);
            foreach (TagContext::breakpointRules(Main::getInstance()) as $css) {
                wp_add_inline_style($stylesheet, $css);
            }
        } catch (\Throwable $error) {
            // the dashboard never fails for a preview without its styles
            self::log('The styles of the block editor', $error);
        }
    }

    /**
     * The render callback of the blocks.
     *
     * @param array<string, mixed> $attributes the attributes of the block, with the defaults of
     *                                         its block.json for those it does not carry
     * @param string               $content    the content between its comments: none
     * @param \WP_Block|null       $block      the block which is rendered
     */
    public static function render($attributes = [], $content = '', $block = null): string
    {
        $name = $block instanceof \WP_Block ? (string) $block->name : '';
        if (!isset(self::SHORTCODES[$name])) {
            return '';
        }

        try {
            $html = self::html($name, self::asShortcode($name, self::withTheTextsWrittenAsNumbers(\is_array($attributes) ? $attributes : [], $block)));
        } catch (\Throwable $error) {
            // as a shortcode: a block never takes the page down with it
            self::log('The block ' . $name, $error);
            $html = Notice::isShown() ? Notice::of([Notice::failed($error->getMessage() !== '' ? $error->getMessage() : \get_class($error))]) : '';
        }

        return $html === '' ? '' : '<div ' . get_block_wrapper_attributes() . '>' . $html . '</div>';
    }

    /**
     * The attributes of a block with the texts its comment carries as whole numbers.
     *
     * A folder name is a text, also where it is nothing but digits - `2024`, the id of an album
     * on Flickr -, and the editor writes it into the comment of a block as one:
     * `{"event":"2024"}`. A script or a person who writes the comment may write the number,
     * `{"event":2024}`. WordPress hands the render callback no attribute whose value is not of
     * the kind its block.json says, so such a block had no event and showed nothing - while the
     * registry of the placements, which reads the comment itself, took the page of such a block
     * for the page of the event. Both read the same now (Addresses\PlacementRegistry): a whole
     * number where the block takes a text of any words is the text of its digits. A number with
     * a fraction or an exponent is no name (`1e5` is not the event `100000`), and an attribute
     * which takes a few words only (`mode`) is left to WordPress.
     *
     * @param array<string, mixed> $attributes as WordPress hands them to the render callback
     *
     * @return array<string, mixed>
     */
    private static function withTheTextsWrittenAsNumbers(array $attributes, \WP_Block $block): array
    {
        $declared = \is_array($block->block_type->attributes ?? null) ? $block->block_type->attributes : [];
        foreach ((array) ($block->parsed_block['attrs'] ?? []) as $attribute => $written) {
            $kind = $declared[$attribute] ?? [];
            if (\is_int($written) && ($kind['type'] ?? '') === 'string' && !isset($kind['enum'])) {
                $attributes[$attribute] = (string) $written;
            }
        }

        return $attributes;
    }

    /**
     * What a block prints inside its element.
     *
     * @param array<string, string> $attributes as its shortcode would carry them
     */
    private static function html(string $name, array $attributes): string
    {
        if ($name === self::EVENTS) {
            if (self::$preview) {
                $post = get_post();

                return EventsList::preview($attributes, $post instanceof \WP_Post ? $post->ID : 0);
            }

            return EventsList::showOnItsPage($attributes, true);
        }
        if ($name === self::CATEGORIES) {
            if (self::$preview) {
                $post = get_post();

                return CategoriesList::preview($attributes, $post instanceof \WP_Post ? $post->ID : 0);
            }

            return CategoriesList::showOnItsPage($attributes, true);
        }
        if ($name === self::ACCESS) {
            // the form as the page will show it; the page itself is the page of a request
            return self::$preview ? EventAccess::preview($attributes) : EventAccess::showOnItsPage($attributes, true);
        }

        // A block which was saved before its event or its image was chosen: the shortcode would
        // say how it is written, which is no help in an editor of blocks.
        foreach ($name === self::IMAGE ? ['event', 'file'] : ['event'] as $needed) {
            if (trim($attributes[$needed] ?? '') === '') {
                return Notice::isShown() ? Notice::of([Notice::blockLacks($needed)]) : '';
            }
        }

        if ($name === self::EVENT && Shortcodes::isThePageOfAnEvent($attributes)) {
            // the page of the event, on the page which is its placement
            return self::$preview ? self::pagePreview($attributes) : EventDisplay::showOnItsPage($attributes, true);
        }

        return Shortcodes::markup(self::SHORTCODES[$name], $attributes);
    }

    /**
     * What the editor shows of a block which is the page of an event: the first images of the
     * event in the layout of the page, as a tag shows them - the layouts of the page are modes
     * of a tag -, a page of them where the page is cut into pages, and never more than
     * PREVIEWED_IMAGES. The page itself is the page of a request: its heading is the theme's,
     * its paging and its password form have their addresses below the page, and the page
     * which is edited may be no placement yet. The editor says so beside the preview. An event
     * with a password or for roles is its locked placeholder here, as in every tag.
     *
     * @param array<string, string> $attributes of the page of an event, as its shortcode would carry them
     */
    private static function pagePreview(array $attributes): string
    {
        $config = PlacementRegistry::configuration(['source' => Shortcodes::EVENT, 'attributes' => $attributes]);
        $options = $config->getEventsList();

        $layout = EventPage::layoutName((string) $options->getEventLayout());
        // `simple` is the name the grid had until 6.0.1, and `pageable` the image list whose
        // thumbnails link the page of an image: a tag shows it as the image list. The inline
        // gallery (`ajaxpaging`) holds every image of the event, whatever the paging says
        $size = $options->doEventPaging() && !\in_array($layout, EventDisplay::PAGED_IN_THE_BROWSER, true) ? max(0, (int) $options->getMaxImagesPerPage()) : 0;
        // the rows of the image list as the page draws them: a tag without a value makes
        // the first image one row high, the page follows its options
        $imagelist = $layout === 'pageable' ? $config->getEventPageable() : $config->getEventImagelist();
        $layout = self::PREVIEWED_AS[$layout] ?? $layout;

        return Shortcodes::markup(Shortcodes::EVENT, [
            'event' => $attributes['event'],
            'mode' => \in_array($layout, self::PREVIEW_MODES, true) ? $layout : self::PREVIEW_MODES[0],
            'max_images' => (string) ($size > 0 ? min($size, self::PREVIEWED_IMAGES) : self::PREVIEWED_IMAGES),
            'row_height' => (string) $imagelist->getThumbnailHeight(),
            'first_image_rows' => (string) $imagelist->getFirstItemRowHeight(),
        ]);
    }

    /**
     * The attributes of a block as its shortcode would carry them: the attributes the
     * shortcode offers, each as a text - a switch of the editor as 1 or 0, a number as it is
     * written. An attribute without a value is left out, as in a shortcode: for the list of
     * events that is "as the site is set". What the editor adds to every block (its alignment,
     * its class, its lock) is no attribute of a shortcode, and `cssclass` of an image is the
     * class of the block. The block of an event carries the attributes of two shortcodes: with
     * the mode `page` those of the page of an event, else those of the tag.
     *
     * Also the reader of the placement registry for the block of a list, which keeps the
     * attributes as the comment of the block carries them (listOptions()).
     *
     * @param string               $name       the name of the block
     * @param array<string, mixed> $attributes as WordPress hands them to the render callback
     *
     * @return array<string, string>
     */
    public static function asShortcode(string $name, array $attributes): array
    {
        $shortcode = $name === self::EVENT && Shortcodes::isThePageOfAnEvent($attributes) ? Shortcodes::EVENT_PAGE : self::SHORTCODES[$name];
        $carried = [];
        foreach (Shortcodes::names($shortcode) as $attribute) {
            $value = $attributes[$attribute] ?? null;
            if (\is_bool($value)) {
                $value = $value ? '1' : '0';
            }
            if (\is_scalar($value) && trim((string) $value) !== '') {
                $carried[$attribute] = (string) $value;
            }
        }

        return $carried;
    }

    /**
     * The options of the placement of a block of a list, for the attributes its comment
     * carries (Addresses\PlacementRegistry::readWith()): read as the shortcode reads them.
     *
     * @param array<string, string> $attributes
     *
     * @return array<string, string>
     */
    public static function listOptions(array $attributes): array
    {
        return EventsList::options(self::asShortcode(self::EVENTS, $attributes));
    }

    /**
     * The options of the placement of a block of the categories, for the attributes its comment
     * carries (Addresses\PlacementRegistry::readWith()): read as the shortcode reads them.
     *
     * @param array<string, string> $attributes
     *
     * @return array<string, string>
     */
    public static function categoriesOptions(array $attributes): array
    {
        return CategoriesList::options(self::asShortcode(self::CATEGORIES, $attributes));
    }

    /**
     * The options of the page of one event, for the attributes the comment of its block
     * carries (Addresses\PlacementRegistry::readWith()): read as the shortcode reads them.
     *
     * @param array<string, string> $attributes
     *
     * @return array<string, string>
     */
    public static function eventOptions(array $attributes): array
    {
        return EventDisplay::options(self::asShortcode(self::EVENT, $attributes));
    }

    /**
     * The options of an event access page, for the attributes the comment of its block
     * carries (Addresses\PlacementRegistry::readWith()): read as the shortcode reads them.
     *
     * @param array<string, string> $attributes
     *
     * @return array<string, string>
     */
    public static function accessOptions(array $attributes): array
    {
        return EventAccess::options(self::asShortcode(self::ACCESS, $attributes));
    }

    /**
     * Whether a text holds a block of an event or of an image which shows images - one which
     * prints the name or a text of an event needs no bundle -, also inside another block: a
     * group, columns. What Shortcodes::holdsATag() is for a shortcode, and asked by it.
     */
    public static function showImagesIn(string $text): bool
    {
        return str_contains($text, '<!-- wp:eventgallery/') && self::anyShowsImages(parse_blocks($text));
    }

    /**
     * A further block which shows images whatever its attributes, which another unit of the
     * plugin registers itself: a page which holds it gets the bundle in the head
     * (showImagesIn()), as with the block of an event.
     */
    public static function showsImagesToo(string $name): void
    {
        if (!\in_array($name, self::$imageBlocks, true)) {
            self::$imageBlocks[] = $name;
        }
    }

    /**
     * @param array<int, array<string, mixed>> $blocks as parse_blocks() answers them
     */
    private static function anyShowsImages(array $blocks): bool
    {
        foreach ($blocks as $block) {
            $name = (string) ($block['blockName'] ?? '');
            if (\in_array($name, self::$imageBlocks, true)) {
                return true;
            }
            if ($name === self::EVENT || $name === self::IMAGE) {
                $attr = $block['attrs']['attr'] ?? '';
                // the page of an event is known by its request (Pages::prepare()), as with the shortcode
                $isAPage = $name === self::EVENT && Shortcodes::isThePageOfAnEvent((array) ($block['attrs'] ?? []));
                if (!$isAPage && Shortcodes::showsImages(self::SHORTCODES[$name], \is_string($attr) ? $attr : '')) {
                    return true;
                }
            }
            if (!empty($block['innerBlocks']) && self::anyShowsImages((array) $block['innerBlocks'])) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the request which is being answered renders the preview of a block of Event
     * Gallery for the editor. Such an answer of the REST API is read by the person who edits
     * the block: WordPress let nobody in who may not edit the post - or posts at all, for a
     * block outside one -, and Notice::isShown() asks again who he is.
     */
    public static function inThePreview(): bool
    {
        return self::$preview;
    }

    /**
     * On rest_request_before_callbacks: the callback of a route is about to run.
     *
     * @param mixed            $response
     * @param mixed            $handler
     * @param \WP_REST_Request $request
     *
     * @return mixed $response, as it came
     */
    public static function previewStarts($response, $handler, $request)
    {
        self::$preview = $request instanceof \WP_REST_Request && str_starts_with((string) $request->get_route(), self::PREVIEW_ROUTE);

        return $response;
    }

    /**
     * On rest_request_after_callbacks: it ran.
     *
     * @param mixed $response
     *
     * @return mixed $response, as it came
     */
    public static function previewEnds($response)
    {
        self::$preview = false;

        return $response;
    }

    private static function log(string $what, \Throwable $error): void
    {
        try {
            Container::logger()->log(
                LoggerInterface::GENERAL,
                LoggerInterface::ERROR,
                $what . ' could not be rendered: ' . \get_class($error) . ': ' . $error->getMessage()
                    . ' in ' . $error->getFile() . ':' . $error->getLine()
            );
        } catch (\Throwable $ignored) {
            // the log is the last thing which may take the page down
        }
    }
}
