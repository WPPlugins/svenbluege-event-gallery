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
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\ContentTag\TagContext;
use Svenbluege\Component\Eventgallery\Site\Library\ContentTag\TagRenderer;
use Svenbluege\Eventgallery\WordPress\Plugin;

defined('ABSPATH') || exit;

/**
 * Renders a tag of an event or of an image from its attributes: what a content tag is on
 * Joomla, for whoever shows one on WordPress - the shortcodes, later a block.
 *
 * What a tag shows, to whom and with which images is decided by the code the plugin shares
 * with the Joomla component (ContentTag\TagRenderer), and it is rendered by the templates of
 * the component in the view context of the plugin (TagView). This class is the WordPress
 * shell around the two: it takes the attributes as WordPress hands them to a shortcode, says
 * what the plugin cannot do of them (Refusal), filters a text an editor wrote, and loads the
 * bundle of the frontend for a tag which shows images.
 *
 * The attributes are those of the Joomla tags (documentation_internal/concepts/content-plugin.md).
 * Until the plugin has what they need, some values are refused - never rendered another way
 * without a word:
 *
 * - `mode=link` of both tags, any mode of an image tag but `raw`, `lightbox` and `hidden`, and
 *   the link mode `link` of an event tag link the page of the event: refused **while no page
 *   of the site shows the event** (hasAPage()) - an event has its address below a placement
 *   page, and a site without one has no address to link.
 *
 * `use_cart=1` sells the images of the tag where the site has its cart on (TagView::offers());
 * on a site with the cart off the tag shows its images without the cart, as on Joomla.
 *
 * An event with a password or for user groups shows the locked placeholder as on Joomla: a
 * link to the page of the event, where a visitor enters the password or signs in. Where no
 * page of the site shows the event it stands without its link, and says so
 * (Refusal::LOCKED_LINK). An event which is unpublished or does not exist shows nothing, as on
 * Joomla, and that is no refusal.
 */
final class Tags
{
    /**
     * The mode of a tag which names none: the thumbnails which open the lightbox. On Joomla a
     * tag without a mode links its event, a legacy of the first tags; WordPress has no old
     * tags to keep, and no page of an event to link.
     */
    public const DEFAULT_MODE = 'lightbox';

    /** The values of `attr` of an event tag which print a text an editor wrote. */
    private const EVENT_TEXTS = ['displayname', 'description', 'text'];

    /** The same for an image tag. */
    private const IMAGE_TEXTS = ['title', 'caption'];

    /** The renderer of the tags of this request, and the configuration it was made with. */
    private static ?TagRenderer $renderer = null;

    private static ?Main $config = null;

    /** @var string[] the layouts the tag being rendered showed: event, image, locked */
    private static array $layouts = [];

    /**
     * One event tag: the images of an event in a mode - `lightbox` (thumbnails), `imagelist`,
     * `grid`, `tiles`, `square`, `hidden` -, or its name or its text (`attr`).
     *
     * @param array<string, mixed> $attributes event, mode, attr, type, max_images, offset,
     *                                         thumb_width, image_ratio, row_height,
     *                                         first_image_rows, linkmode, use_slider,
     *                                         slider_autoplay, slider_rows, use_cart
     */
    public static function event(array $attributes): TagOutput
    {
        $value = self::values($attributes);
        if (trim((string) $value('event', '')) === '') {
            return TagOutput::refused(new Refusal(Refusal::MISSING, 'event'));
        }

        $attr = (string) $value('attr', 'images');
        $refusals = [];
        if ($attr === 'images') {
            $hasAPage = self::hasAPage((string) $value('event', ''));
            $mode = (string) $value('mode', self::DEFAULT_MODE);
            if ($mode === 'link' && !$hasAPage) {
                $refusals[] = new Refusal(Refusal::EVENT_PAGE, 'mode', $mode);
            }
            // the shortcode hands over `lightbox` or `link` (Shortcodes::ATTRIBUTES)
            $linkMode = (string) $value('linkmode', 'lightbox');
            if ($linkMode !== 'lightbox' && !$hasAPage) {
                $refusals[] = new Refusal(Refusal::EVENT_PAGE, 'linkmode', $linkMode);
            }
        }
        if ($refusals !== []) {
            return TagOutput::refused(...$refusals);
        }

        return self::render('event', $value, \in_array($attr, self::EVENT_TEXTS, true));
    }

    /**
     * One image tag: an image of an event as a plain image (`mode=raw`) or as a thumbnail
     * which opens the lightbox (`lightbox`, `hidden`), alone or as a figure with its title and
     * caption - or its title, its caption or its ID (`attr`).
     *
     * @param array<string, mixed> $attributes event, file, mode, attr, thumb_width, crop,
     *                                         cssclass, use_cart
     */
    public static function image(array $attributes): TagOutput
    {
        $value = self::values($attributes);
        foreach (['event', 'file'] as $needed) {
            if (trim((string) $value($needed, '')) === '') {
                return TagOutput::refused(new Refusal(Refusal::MISSING, $needed));
            }
        }

        $attr = (string) $value('attr', 'image');
        $refusals = [];
        if ($attr === 'image' || $attr === 'figure') {
            // the layout links the event of the image in every mode it does not know
            $mode = (string) $value('mode', self::DEFAULT_MODE);
            if (!\in_array($mode, ['raw', 'lightbox', 'hidden'], true) && !self::hasAPage((string) $value('event', ''))) {
                $refusals[] = new Refusal(Refusal::EVENT_PAGE, 'mode', $mode);
            }
        }
        if ($refusals !== []) {
            return TagOutput::refused(...$refusals);
        }

        return self::render('image', $value, \in_array($attr, self::IMAGE_TEXTS, true));
    }

    /**
     * The latest images of the events everybody may see (TagRenderer::latest()), in a mode of
     * an event tag - for the block of the paid plugin. A click opens the lightbox and never the
     * page of an event: an image may come from an event which no page of the site shows.
     *
     * @param array<string, mixed> $attributes max_images, sort_images_by, catid, recursive, tags
     *                                         (ids of tags, separated by commas), mode,
     *                                         thumb_width, image_ratio, row_height,
     *                                         first_image_rows, use_slider, slider_autoplay,
     *                                         slider_rows, use_cart
     */
    public static function latest(array $attributes): TagOutput
    {
        $attributes['linkmode'] = 'lightbox';
        if (($attributes['mode'] ?? '') === 'link') {
            $attributes['mode'] = self::DEFAULT_MODE;
        }

        return self::render('latest', self::values($attributes), false);
    }

    /**
     * Whether a page of the site shows the event, so that it has an address a tag can link:
     * the page of this event, or a list of events (Platform\WordPressPlacements::ofEvent()).
     * The address is asked for an event by its name alone - it exists whether the event does
     * or not, and a tag of an event which does not exist shows nothing anyway.
     */
    public static function hasAPage(string $event): bool
    {
        return trim($event) !== '' && Container::placements()->ofEvent(trim($event)) !== null;
    }

    /**
     * Whether the images of an event a tag shows can be shared: the event has a page, below
     * which a shared link leads (hasAPage()), and everybody may see it - a shared link is
     * followed by a network, which is a guest, so an event with a password or for some roles
     * shares nothing (Frontend\PrivatePage::isProtected(), the rule of Rest\ShareRoute).
     * A tag asks for every thumbnail: the registry of the placements and the event are both
     * in memory by then.
     */
    public static function shares(string $event): bool
    {
        if (!self::hasAPage($event)) {
            return false;
        }

        try {
            $folder = FolderFactory::getInstance()->getFolder(trim($event));
        } catch (\Throwable $problem) {
            // an event which cannot be read shares nothing
            return false;
        }

        return $folder instanceof Folder && !PrivatePage::isProtected($folder);
    }

    /**
     * For a page which holds a tag, called before WordPress prints the head (on
     * wp_enqueue_scripts): the bundle of the frontend, and the rules of the breakpoint editor
     * for the lists a tag can show. Both then stand in the head.
     *
     * A tag which is rendered without this call loads both itself (render(), the page styles
     * of the plugin): WordPress prints them at the end of the body, and the page shows its
     * thumbnails without their styles until then. So whoever knows before the head that the
     * page holds a tag calls this, and the tag is the net below it.
     */
    public static function enqueue(): void
    {
        Assets::enqueue();

        $styles = Container::pageStyles();
        foreach (TagContext::breakpointRules(Main::getInstance()) as $css) {
            $styles->show($css);
        }
    }

    /**
     * A new text begins - a post in a list of posts: its first tag which shows images may load
     * its first row eagerly again (TagRenderer::startText()). Without this call the first tag
     * of the request is the one.
     */
    public static function startText(): void
    {
        self::renderer()->startText();
    }

    /**
     * @param string   $kind       event, image or latest: the method of the renderer
     * @param \Closure $value      the values of the tag
     * @param bool     $editorText whether the tag prints a text an editor wrote
     */
    private static function render(string $kind, \Closure $value, bool $editorText): TagOutput
    {
        self::$layouts = [];

        // The icons of a template are symbols of the sprite of the bundle, and the icons learn
        // its address when the bundle is registered: before the first template is rendered.
        // Registering loads nothing - a tag which shows no layout leaves the page without the
        // bundle.
        Assets::register();

        // the event of the tag, for the link of the locked placeholder and the share button
        // (TagView::offers()); none for the latest images, which come from several events
        TagView::$event = (string) $value('event', '');

        try {
            $result = self::renderer()->$kind($value);
        } catch (\Error $error) {
            // a class of the application which has not moved into the plugin: an event on Flickr
            $missing = Plugin::notInThePlugin($error);
            if ($missing === null) {
                throw $error;
            }

            return TagOutput::refused(new Refusal(Refusal::NOT_IN_THE_PLUGIN, 'event', (string) $value('event', ''), $missing));
        }

        if ($result === null || $result->html === '') {
            return new TagOutput('');
        }

        $html = $result->html;
        if ($editorText) {
            // the name and the text of an event, the title and the caption of an image: markup
            // of an editor, which WordPress filters where it is printed - what richText() of
            // the output contract is in a template
            $html = wp_kses_post($html);
        }

        if (self::$layouts !== []) {
            // the tag shows a layout: without the bundle its images have neither their styles
            // nor their lightbox
            Assets::enqueue();
        }

        $refusals = [];
        if (\in_array('locked', self::$layouts, true) && !self::hasAPage((string) $value('event', ''))) {
            $refusals[] = new Refusal(Refusal::LOCKED_LINK, 'event', (string) $value('event', ''));
        }

        return new TagOutput($html, $result->block, $refusals);
    }

    /**
     * The values of a tag as the renderer asks for them: fn (string $name, $default). An
     * attribute the tag does not name has the default of the renderer - but for the mode
     * (DEFAULT_MODE).
     *
     * @param array<string, mixed> $attributes
     */
    private static function values(array $attributes): \Closure
    {
        return static function (string $name, $default) use ($attributes) {
            if (isset($attributes[$name])) {
                return $attributes[$name];
            }

            return $name === 'mode' ? self::DEFAULT_MODE : $default;
        };
    }

    /**
     * The renderer of the tags: one per request, so that the first tag of a page loads its
     * first row eagerly and the others do not; a new one when the configuration of the site
     * is another object (a test which changed the options).
     */
    private static function renderer(): TagRenderer
    {
        $config = Main::getInstance();
        if (self::$renderer === null || self::$config !== $config) {
            $layout = TagView::renderer($config);
            self::$config = $config;
            self::$renderer = new TagRenderer($config, static function (string $name, array $properties, array $variables) use ($layout): string {
                self::$layouts[] = $name;

                return $layout($name, $properties, $variables);
            });
        }

        return self::$renderer;
    }
}
