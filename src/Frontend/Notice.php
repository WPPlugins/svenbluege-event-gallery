<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Frontend;

use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\View\PageAssets;
use Svenbluege\Eventgallery\WordPress\Plugin;

defined('ABSPATH') || exit;

/**
 * The note a shortcode of Event Gallery leaves for who can change it: what is wrong with the
 * shortcode, and what to do. It stands where the gallery stands or would stand.
 *
 * **Who reads it** (isShown()): a user who is signed in and may edit the post the shortcode
 * stands in - the one who can repair it; an administrator may edit every post. Where no post
 * is being shown - a shortcode in a widget of a page without one - it is who may manage Event
 * Gallery (canManage() of the identity port). A visitor never sees a note. And a note is a
 * part of a page of the site: none is written into a feed, an answer of the REST API, an embedded post or a
 * request of the dashboard (the editor reads the posts through the REST API while its screen
 * is built) - such an answer is read by a program, which may hand it on to anybody. The one
 * answer of the REST API a person reads is the preview of a block of Event Gallery in the
 * editor (Blocks::inThePreview()): it carries the notes a page would show its reader.
 *
 * **What it is**: one small block of text, `role="note"` with a name, which says in its first
 * line that visitors do not see it. It carries the classes of the notice of the design system
 * (eg-notice, components/notice.less of the bundle) and is readable without them: a page
 * whose tag was refused shows no gallery, and for the note alone only the stylesheet of the
 * bundle is loaded. The elements are spans, so the note is valid in a paragraph, where a
 * shortcode which prints the name of an event stands.
 *
 * **The texts** are the plugin's own and exist on WordPress only, so they are texts of its
 * text domain (gettext), as those of the system check - not language keys of the component.
 * Every value which comes from the shortcode is escaped where the text is built.
 */
final class Notice
{
    /** The class of the note; data-eg-note on each of its lines names what the line is about. */
    public const CSS_CLASS = 'eventgallery-notice';

    /**
     * Whether the reader of the page which is being built is told what is wrong with a
     * shortcode.
     */
    public static function isShown(): bool
    {
        if (!is_user_logged_in() || is_admin() || is_feed() || is_embed()) {
            return false;
        }
        // An answer of the REST API is read by a program - but for the preview of a block in
        // the editor, which is read by the person who is editing the block (Blocks::inThePreview()).
        if (wp_is_serving_rest_request() && !Blocks::inThePreview()) {
            return false;
        }

        $post = get_post();

        return $post instanceof \WP_Post ? current_user_can('edit_post', $post->ID) : Container::identity()->current()->canManage();
    }

    /**
     * The note with its lines, or nothing for no line. A line which comes twice is said once.
     *
     * @param string[] $lines the lines, each made by a method of this class
     */
    public static function of(array $lines): string
    {
        $lines = array_values(array_unique($lines));
        if ($lines === []) {
            return '';
        }

        // The note looks like one with the stylesheet of the bundle, which a tag that was
        // refused did not load; the script is not needed for it. A note may be all that is left
        // of a tag whose rendering failed, so what fails here costs the styles and nothing else.
        try {
            Assets::register();
            wp_enqueue_style(Assets::handle(PageAssets::STYLESHEET));
        } catch (\Throwable $ignored) {
            // readable without its styles
        }

        return '<span class="' . self::CSS_CLASS . ' eg-notice eg-notice--warning" role="note" aria-label="'
            . esc_attr__('Event Gallery: a note for the editors of this page', 'svenbluege-event-gallery') . '">'
            . '<span class="eg-notice__body"><strong>Event Gallery</strong> &ndash; '
            . esc_html__('visitors do not see this note.', 'svenbluege-event-gallery')
            . '<br>' . implode('<br>', $lines)
            . '</span></span>';
    }

    /**
     * What the plugin could not do of what a tag asked for (Refusal).
     *
     * @param string $example the shortcode as it is written, for one which lacks an attribute
     */
    public static function refused(Refusal $refusal, string $example): string
    {
        $written = self::code($refusal->attribute . '="' . $refusal->value . '"');

        switch ($refusal->reason) {
            case Refusal::MISSING:
                return self::line($refusal->reason, sprintf(
                    /* translators: 1: the name of an attribute, 2: an example of the shortcode */
                    esc_html__('The shortcode lacks the attribute %1$s and shows nothing. Write it like this: %2$s', 'svenbluege-event-gallery'),
                    self::code($refusal->attribute),
                    self::code($example)
                ));
            case Refusal::EVENT_PAGE:
                return self::line($refusal->reason, sprintf(
                    /* translators: 1: an attribute with its value, like mode="link", 2: a shortcode, 3: a command of the command line */
                    esc_html__('%1$s needs the page of an event, and no page of this site shows events: an event has its address below a published page which holds %2$s (the command %3$s makes one). The shortcode shows nothing until there is such a page or the attribute is removed.', 'svenbluege-event-gallery'),
                    $written,
                    self::code('[' . Shortcodes::EVENTS . ']'),
                    self::code('wp ' . Plugin::COMMAND . ' page create')
                ));
            case Refusal::LOCKED_LINK:
                return self::line($refusal->reason, sprintf(
                    /* translators: %s: the folder name of an event */
                    esc_html__('The event %1$s has a password or is limited to roles. Visitors see a placeholder in place of its images. The placeholder has no link: no page of this site shows the event, where a visitor could enter the password or sign in. An event has its address below a published page which holds %2$s.', 'svenbluege-event-gallery'),
                    self::code($refusal->value),
                    self::code('[' . Shortcodes::EVENTS . ']')
                ));
            case Refusal::NOT_IN_THE_PLUGIN:
                return self::line($refusal->reason, sprintf(
                    /* translators: 1: the folder name of an event, 2: the name of a PHP class */
                    esc_html__('Event Gallery for WordPress cannot show the event %1$s yet, so the shortcode shows nothing. It shows events whose images lie in a folder of this site. The part it lacks: %2$s', 'svenbluege-event-gallery'),
                    self::code($refusal->value),
                    self::code($refusal->detail)
                ));
        }

        return self::line($refusal->reason, sprintf(
            /* translators: %s: an attribute with its value */
            esc_html__('Event Gallery for WordPress cannot do what %s asks for yet, so the shortcode shows nothing.', 'svenbluege-event-gallery'),
            $written
        ));
    }

    /** A part of a shortcode which is no attribute: a word without a value, a value in curly quotes. */
    public static function noAttribute(string $part): string
    {
        return self::line('no_attribute', sprintf(
            /* translators: 1: a part of a shortcode as it was written, 2: an example of an attribute */
            esc_html__('The shortcode does not understand %1$s and ignores it. An attribute is a name, an equals sign and a value in straight quotes: %2$s', 'svenbluege-event-gallery'),
            self::code($part),
            self::code('event="folder-name"')
        ));
    }

    /**
     * An attribute the shortcode does not have.
     *
     * @param string[] $known the attributes it has
     */
    public static function unknownAttribute(string $name, array $known): string
    {
        return self::line('unknown_attribute', sprintf(
            /* translators: 1: the name of an attribute, 2: a list of names of attributes */
            esc_html__('The shortcode has no attribute %1$s and ignores it. Its attributes are: %2$s', 'svenbluege-event-gallery'),
            self::code($name),
            self::codes($known)
        ));
    }

    /**
     * A value an attribute does not take.
     *
     * @param string|string[] $kind the kind of value the attribute takes (Shortcodes), or its words
     */
    public static function unknownValue(string $name, string $value, $kind): string
    {
        $written = self::code($name . '="' . $value . '"');

        if (\is_array($kind)) {
            return self::line('unknown_value', sprintf(
                /* translators: 1: an attribute with its value, like mode="gird", 2: a list of words */
                esc_html__('The shortcode ignores %1$s: the attribute takes one of %2$s', 'svenbluege-event-gallery'),
                $written,
                self::codes($kind)
            ));
        }

        switch ($kind) {
            case 'number':
                /* translators: %s: an attribute with its value, like max_images="many" */
                $text = esc_html__('The shortcode ignores %s: the attribute takes a whole number, 0 or more.', 'svenbluege-event-gallery');
                break;
            case 'size':
                /* translators: %s: an attribute with its value, like thumb_width="wide" */
                $text = esc_html__('The shortcode ignores %s: the attribute takes a whole number above 0.', 'svenbluege-event-gallery');
                break;
            case 'ratio':
                /* translators: %s: an attribute with its value, like image_ratio="wide" */
                $text = esc_html__('The shortcode ignores %s: the attribute takes two numbers with a colon between them, like 4:3, or the word none.', 'svenbluege-event-gallery');
                break;
            case 'flag':
                /* translators: %s: an attribute with its value, like crop="maybe" */
                $text = esc_html__('The shortcode ignores %s: the attribute takes true or false.', 'svenbluege-event-gallery');
                break;
            default:
                /* translators: %s: an attribute with its value, like use_slider="maybe" */
                $text = esc_html__('The shortcode ignores %s: the attribute takes 1 or 0.', 'svenbluege-event-gallery');
        }

        return self::line('unknown_value', sprintf($text, $written));
    }

    /** No event of that folder name which a page may show: it does not exist, or it is not published. */
    public static function noSuchEvent(string $event): string
    {
        return self::line('no_such_event', sprintf(
            /* translators: 1: the folder name of an event, 2: a command of the command line */
            esc_html__('No published event has the folder name %1$s, so the shortcode shows nothing. The command %2$s lists the events of this site.', 'svenbluege-event-gallery'),
            self::code($event),
            self::code('wp ' . Plugin::COMMAND . ' events')
        ));
    }

    /**
     * No image of that file name which a page may show, in an event a page may show: the event
     * has no such image, or the image is not published. One sentence for both.
     */
    public static function noSuchImage(string $event, string $file): string
    {
        return self::line('no_such_image', sprintf(
            /* translators: 1: the folder name of an event, 2: the file name of an image */
            esc_html__('The event %1$s has no published image %2$s, so the shortcode shows nothing. A file name is written with its ending, like image.jpg.', 'svenbluege-event-gallery'),
            self::code($event),
            self::code($file)
        ));
    }

    /** One image whose thumbnail files were not made. */
    public static function thumbnailMissing(string $event, string $file): string
    {
        return self::line('thumbnails_missing', sprintf(
            /* translators: 1: the file name of an image, 2: the folder name of an event, 3: a command of the command line */
            esc_html__('The image %1$s of the event %2$s has no thumbnails yet and shows as a broken image. The command %3$s makes them.', 'svenbluege-event-gallery'),
            self::code($file),
            self::code($event),
            self::code('wp ' . Plugin::COMMAND . ' thumbnails ' . $event)
        ));
    }

    /** One image which is a video. */
    public static function video(string $event, string $file): string
    {
        return self::line('videos', sprintf(
            /* translators: 1: the file name of a video, 2: the folder name of an event */
            esc_html__('%1$s of the event %2$s is a video. Videos are a feature of Event Gallery Extended, so it shows as a broken image.', 'svenbluege-event-gallery'),
            self::code($file),
            self::code($event)
        ));
    }

    /** An event without a published image. */
    public static function noImages(string $event): string
    {
        return self::line('no_images', sprintf(
            /* translators: %s: the folder name of an event */
            esc_html__('The event %s has no published image, so there is nothing to show.', 'svenbluege-event-gallery'),
            self::code($event)
        ));
    }

    /**
     * Images whose thumbnail files were not made: the page asks for files which are not there.
     *
     * @param int $missing how many images lack a thumbnail
     * @param int $all     how many images the event shows
     */
    public static function thumbnailsMissing(string $event, int $missing, int $all): string
    {
        return self::line('thumbnails_missing', sprintf(
            /* translators: 1: a number of images, 2: the number of all images of the event, 3: the folder name of an event, 4: a command of the command line */
            esc_html(_n(
                '%1$d of the %2$d images of the event %3$s has no thumbnails yet and shows as a broken image. The command %4$s makes them.',
                '%1$d of the %2$d images of the event %3$s have no thumbnails yet and show as broken images. The command %4$s makes them.',
                $missing,
                'svenbluege-event-gallery'
            )),
            $missing,
            $all,
            self::code($event),
            self::code('wp ' . Plugin::COMMAND . ' thumbnails ' . $event)
        ));
    }

    /** Videos: the free plugin shows none, they are a feature of the paid plugin. */
    public static function videos(string $event, int $videos): string
    {
        return self::line('videos', sprintf(
            /* translators: 1: a number of videos, 2: the folder name of an event */
            esc_html(_n(
                'The event %2$s holds %1$d video. Videos are a feature of Event Gallery Extended, so it shows as a broken image.',
                'The event %2$s holds %1$d videos. Videos are a feature of Event Gallery Extended, so they show as broken images.',
                $videos,
                'svenbluege-event-gallery'
            )),
            $videos,
            self::code($event)
        ));
    }

    /**
     * The shortcode of a list of events where it is not the list of the request: in a post, in
     * a widget, in a page which is shown in a list of pages, or behind another placement of
     * the same page.
     */
    public static function listNeedsItsPage(): string
    {
        return self::line('list_needs_its_page', sprintf(
            /* translators: %s: a shortcode, [eventgallery-events] */
            esc_html__('%s shows the list of events on a published page and makes that page the place of your galleries: every event has its address below it. Here - in a post, in a widget, in a list of pages or behind another gallery of the same page - it shows nothing.', 'svenbluege-event-gallery'),
            self::code('[' . Shortcodes::EVENTS . ']')
        ));
    }

    /**
     * The block of a list of events where it is not the list of the request (listNeedsItsPage()
     * for a block): a block has more places where it can stand - a template of the theme, a
     * synced pattern -, and no shortcode to name.
     */
    public static function listBlockNeedsItsPage(): string
    {
        return self::line('list_needs_its_page', esc_html__('This block shows the list of events on a published page and makes that page the place of your galleries: every event has its address below it. Here - in a post, in a widget, in a template of the theme, in a synced pattern, in a list of pages or behind another gallery of the same page - it shows nothing.', 'svenbluege-event-gallery'));
    }

    /**
     * The shortcode of the page of the categories where it is not the page of the request: in a
     * post, in a widget, in a page which is shown in a list of pages, or behind another
     * placement of the same page.
     */
    public static function categoriesNeedTheirPage(): string
    {
        return self::line('categories_need_their_page', sprintf(
            /* translators: %s: a shortcode, [eventgallery-categories] */
            esc_html__('%s shows your categories with their events on a published page and makes that page the place of your galleries: every category and every event has its address below it. Here - in a post, in a widget, in a list of pages or behind another gallery of the same page - it shows nothing.', 'svenbluege-event-gallery'),
            self::code('[' . Shortcodes::CATEGORIES . ']')
        ));
    }

    /**
     * The block of the page of the categories where it is not the page of the request
     * (categoriesNeedTheirPage() for a block, which has no shortcode to name).
     */
    public static function categoriesBlockNeedsItsPage(): string
    {
        return self::line('categories_need_their_page', esc_html__('This block shows your categories with their events on a published page and makes that page the place of your galleries: every category and every event has its address below it. Here - in a post, in a widget, in a template of the theme, in a synced pattern, in a list of pages or behind another gallery of the same page - it shows nothing.', 'svenbluege-event-gallery'));
    }

    /**
     * The category a page of the categories starts at is none of the site: the path of slugs
     * names no category (it was renamed, moved or deleted), so the page shows nothing.
     *
     * @param string $path the path as it is written
     */
    public static function noSuchCategory(string $path): string
    {
        return self::line('no_such_category', sprintf(
            /* translators: %s: a path of slugs of categories, like landscapes/islands */
            esc_html__('No category of this site has the path %s, so the page of the categories shows nothing. The path is the slugs of the categories from the top, joined by a slash, as the screen Event Gallery > Categories lists them; leave it out for all categories.', 'svenbluege-event-gallery'),
            self::code($path)
        ));
    }

    /**
     * A block which was saved without what it cannot do without: the event, or the file of an
     * image. In the editor the block shows a placeholder with the choice; this is the page.
     *
     * @param string $needed `event` or `file`
     */
    public static function blockLacks(string $needed): string
    {
        return self::line('missing', $needed === 'file'
            ? esc_html__('This block shows nothing until an image is chosen in its settings.', 'svenbluege-event-gallery')
            : esc_html__('This block shows nothing until an event is chosen in its settings.', 'svenbluege-event-gallery'));
    }

    /**
     * The shortcode of the page of an event where it is not the page of the request: in a
     * post, in a widget, in a page which is shown in a list of pages, or behind another
     * placement of the same page.
     */
    public static function eventNeedsItsPage(): string
    {
        return self::line('event_needs_its_page', sprintf(
            /* translators: 1: a shortcode with an attribute, 2: a shortcode without it */
            esc_html__('%1$s shows the page of an event - its name, its text, its images and its password form - on a published page, and makes that page the address of the event. Here - in a post, in a widget, in a list of pages or behind another gallery of the same page - it shows nothing. %2$s shows the images of an event anywhere.', 'svenbluege-event-gallery'),
            self::code('[' . Shortcodes::EVENT . ' mode="page"]'),
            self::code('[' . Shortcodes::EVENT . ']')
        ));
    }

    /**
     * The block of an event as the page of the event where it is not the page of the request
     * (eventNeedsItsPage() for a block, which has no shortcode to name).
     */
    public static function eventBlockNeedsItsPage(): string
    {
        return self::line('event_needs_its_page', esc_html__('As "The page of the event" this block shows the page of an event - its name, its text, its images and its password form - on a published page, and makes that page the address of the event. Here - in a post, in a widget, in a template of the theme, in a synced pattern, in a list of pages or behind another gallery of the same page - it shows nothing. As "A gallery" it shows the images of an event anywhere.', 'svenbluege-event-gallery'));
    }

    /**
     * The shortcode of the event access page where it is not the page of the request: in a
     * post, in a widget, in a page which is shown in a list of pages, or behind another
     * placement of the same page.
     */
    public static function accessNeedsItsPage(): string
    {
        return self::line('access_needs_its_page', sprintf(
            /* translators: %s: a shortcode, [eventgallery-access] */
            esc_html__('%s shows the form which takes the password of an event on a published page, and makes that page the event access page of your site. Here - in a post, in a widget, in a list of pages or behind a gallery of the same page - it shows nothing.', 'svenbluege-event-gallery'),
            self::code('[' . Shortcodes::ACCESS . ']')
        ));
    }

    /**
     * The shortcode of the cart page where it is not the page of the request: in a post, in a
     * widget, in a page which is shown in a list of pages, or behind another placement of the
     * same page.
     */
    public static function cartNeedsItsPage(): string
    {
        return self::line('cart_needs_its_page', sprintf(
            /* translators: %s: a shortcode, [eventgallery-cart] */
            esc_html__('%s shows the cart of the visitor on a published page, and makes that page the cart page of your site: "View cart" leads there. Here - in a post, in a widget, in a list of pages or behind a gallery of the same page - it shows nothing.', 'svenbluege-event-gallery'),
            self::code('[' . Shortcodes::CART . ']')
        ));
    }

    /**
     * The shortcode of the checkout page where it is not the page of the request: in a post, in
     * a widget, in a page which is shown in a list of pages, or behind another placement of the
     * same page.
     */
    public static function checkoutNeedsItsPage(): string
    {
        return self::line('checkout_needs_its_page', sprintf(
            /* translators: %s: a shortcode, [eventgallery-checkout] */
            esc_html__('%s shows the checkout of the visitor on a published page, and makes that page the checkout page of your site: the Checkout button of the cart leads there. Here - in a post, in a widget, in a list of pages or behind a gallery of the same page - it shows nothing.', 'svenbluege-event-gallery'),
            self::code('[' . Shortcodes::CHECKOUT . ']')
        ));
    }

    /**
     * The shortcode of the orders page where it is not the page of the request: in a post, in a
     * widget, in a page which is shown in a list of pages, or behind another placement of the
     * same page.
     */
    public static function ordersNeedsItsPage(): string
    {
        return self::line('orders_needs_its_page', sprintf(
            /* translators: %s: a shortcode, [eventgallery-orders] */
            esc_html__('%s shows the tracking form of a guest and the orders of a member on a published page, and makes that page the orders page of your site: the link of an order mail leads there. Here - in a post, in a widget, in a list of pages or behind a gallery of the same page - it shows nothing.', 'svenbluege-event-gallery'),
            self::code('[' . Shortcodes::ORDERS . ']')
        ));
    }

    /**
     * The block of the event access page where it is not the page of the request
     * (accessNeedsItsPage() for a block, which has no shortcode to name).
     */
    public static function accessBlockNeedsItsPage(): string
    {
        return self::line('access_needs_its_page', esc_html__('This block shows the form which takes the password of an event on a published page, and makes that page the event access page of your site. Here - in a post, in a widget, in a template of the theme, in a synced pattern, in a list of pages or behind a gallery of the same page - it shows nothing.', 'svenbluege-event-gallery'));
    }

    /**
     * An event access page on a site where no page shows events: a password can lead nowhere,
     * so none opens anything here.
     */
    public static function accessLeadsNowhere(): string
    {
        return self::line('access_leads_nowhere', sprintf(
            /* translators: 1: a shortcode, 2: a shortcode with an attribute */
            esc_html__('No page of this site shows events, so a password entered here leads nowhere and is answered as a wrong one. Put %1$s on a page - every event then has its address below it -, or give an event a page of its own with %2$s.', 'svenbluege-event-gallery'),
            self::code('[' . Shortcodes::EVENTS . ']'),
            self::code('[' . Shortcodes::EVENT . ' event="..." mode="page"]')
        ));
    }

    /**
     * Events the list leaves out because the plugin cannot show them yet: an event whose
     * images lie on Flickr or on a shared page.
     *
     * @param string[] $events the folder names
     */
    public static function leftOut(array $events): string
    {
        return self::line('left_out', sprintf(
            /* translators: 1: a number of events, 2: a list of folder names */
            esc_html(_n(
                'The list leaves out %1$d event which Event Gallery for WordPress cannot show yet: %2$s. It shows events whose images lie in a folder of this site.',
                'The list leaves out %1$d events which Event Gallery for WordPress cannot show yet: %2$s. It shows events whose images lie in a folder of this site.',
                \count($events),
                'svenbluege-event-gallery'
            )),
            \count($events),
            self::codes($events)
        ));
    }

    /** Rendering the shortcode ended in an error. */
    public static function failed(string $message): string
    {
        return self::line('failed', sprintf(
            /* translators: 1: the message of an error, 2: a command of the command line */
            esc_html__('Event Gallery could not render this shortcode, and visitors see nothing in its place. The error: %1$s The command %2$s shows the log.', 'svenbluege-event-gallery'),
            self::code($message),
            self::code('wp ' . Plugin::COMMAND . ' log')
        ));
    }

    /**
     * One line of a note.
     *
     * @param string $about what the line is about, for a test and a script: the reason of a
     *                      refusal, or the word of the method which made the line
     * @param string $html  the text, every value in it escaped
     */
    private static function line(string $about, string $html): string
    {
        return '<span class="' . self::CSS_CLASS . '__line" data-eg-note="' . esc_attr($about) . '">' . $html . '</span>';
    }

    /** Something a person typed or has to type, as it is written. */
    private static function code(string $text): string
    {
        return '<code>' . esc_html($text) . '</code>';
    }

    /**
     * @param string[] $texts
     */
    private static function codes(array $texts): string
    {
        return implode(', ', array_map([self::class, 'code'], $texts));
    }
}
