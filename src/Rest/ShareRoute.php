<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Rest;

use Svenbluege\Component\Eventgallery\Site\Library\Access\ImageAccess;
use Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FolderFactory;
use Svenbluege\Component\Eventgallery\Site\Library\File\File;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\Folder;
use Svenbluege\Component\Eventgallery\Site\Library\Page\ImagePageSource;
use Svenbluege\Eventgallery\WordPress\Addresses\PlacementRegistry;
use Svenbluege\Eventgallery\WordPress\Frontend\Assets;
use Svenbluege\Eventgallery\WordPress\Frontend\PageView;

defined('ABSPATH') || exit;

/**
 * The share dialog of an image: what the fragment `view=singleimage&layout=share&format=raw`
 * of the Joomla component is (decision D20 of the WordPress plan: a request of a script goes
 * to a route of the REST API in the namespace of the plugin).
 *
 *   GET eventgallery/v1/share?event=<folder>&file=<file>&page=<id>      200, text/html
 *
 * The script of the bundle asks for it when a visitor presses a share button - of a thumbnail,
 * of the lightbox, of the page of an image - and puts the answer into its dialog element
 * (Overlay.js, socialbutton/index.ts). It reads the address from the button
 * (`data-href`), where the template of the component printed what the URL builder made of the
 * internal address of the dialog (Platform\WordPressUrlBuilder, address()) - the same script,
 * the same markup as on Joomla: the template `singleimage/share_body` of the component,
 * rendered in the view context of a page (Frontend\PageView).
 *
 * **Who gets a dialog: what a guest may see, and nobody more.** A shared link is followed by
 * a network, and a network is a guest. The route answers for an image of an event everybody
 * may see - published, no password, not limited to roles
 * (Access\ImageAccess::canSeeAnonymously()) - and decides without looking at who asks:
 * nothing it asks reads the visitor or what he unlocked, and the REST API takes a request
 * without its nonce for a guest's anyway. An event which is protected shares nothing,
 * also for who unlocked it or is in its roles: no button (PageView::offers()), no dialog, no
 * page for a shared link, no picture.
 *
 * **One refusal: 404 without a body.** For an event the site does not have, one which is not
 * published, one which is protected, a name the event does not have, an image which is not
 * published, a page which shows no event, and sharing switched off. The event is asked
 * before the image is looked for (#2024), so the answer for a protected event is the same
 * for every name.
 *
 * **What the dialog offers** is what the options of the site switch on
 * (`use_social_sharing_button` and the channels, Cli\OptionCommand): the link to copy, the
 * share sheet of the device, Facebook, X, LinkedIn, Pinterest and a `mailto:` link. Every
 * target is a link: no script of a network is loaded, and nothing is sent to a network before
 * a visitor follows one. What the plugin does not carry yet is switched off for the dialog
 * whatever the options say (NOT_CARRIED): the article a link leads back to. The image by mail
 * and the report are the forms of Frontend\ImageForms, offered where their options are on. The download of the dialog
 * (`use_social_sharing_download`) is the download address (Frontend\DownloadAddress).
 *
 * **The markup goes out as HTML**, not as JSON: the script puts the body of the answer into
 * the page as it is. Every value of it was escaped where the template prints it (the output
 * contract; the build writes the functions of WordPress there), and the whole is filtered
 * once more against the elements and attributes a share dialog is made of (ALLOWED) before
 * it is printed. No cache keeps it: it follows the options of the site.
 */
final class ShareRoute
{
    /** The path of the route in the namespace of the plugin (EventsRoute::ROUTES). */
    public const PATH = '/share';

    /** The template of the dialog among the pages of the plugin (PageView::PAGES). */
    public const PAGE = 'singleimage/share_body';

    /**
     * The options the dialog reads which stand on something the plugin does not have yet,
     * with the value they have for the dialog: the link back to the article an image was
     * shared from.
     */
    public const NOT_CARRIED = [
        'do_share_article_links' => 0,
    ];

    /**
     * The elements and attributes of a share dialog, for wp_kses(): what the template
     * `singleimage/share_body` and the icon of the sprite print.
     */
    public const ALLOWED = [
        'div' => ['class' => true],
        'img' => ['class' => true, 'src' => true, 'alt' => true],
        'h2' => ['class' => true, 'id' => true],
        'button' => ['type' => true, 'class' => true, 'id' => true, 'aria-label' => true, 'autofocus' => true, 'data-*' => true],
        'svg' => ['class' => true, 'aria-hidden' => true, 'aria-label' => true, 'role' => true, 'focusable' => true],
        'use' => ['href' => true],
        'label' => ['class' => true, 'for' => true],
        'input' => ['type' => true, 'class' => true, 'id' => true, 'value' => true, 'dir' => true, 'readonly' => true],
        'p' => ['class' => true, 'id' => true, 'role' => true, 'data-*' => true],
        'ul' => ['class' => true, 'aria-labelledby' => true],
        'li' => ['class' => true, 'hidden' => true, 'data-*' => true],
        'a' => ['class' => true, 'href' => true, 'target' => true, 'rel' => true, 'download' => true, 'aria-label' => true, 'data-*' => true],
        'span' => ['class' => true],
    ];

    /** @var string|null the markup of the dialog of this request, between the callback and the moment it is sent */
    private static ?string $fragment = null;

    /**
     * Called when the plugin starts: the route is told to WordPress when a request is one of
     * the REST API, and in no other.
     */
    public static function register(): void
    {
        add_action('rest_api_init', [self::class, 'routes']);
    }

    public static function routes(): void
    {
        register_rest_route(EventsRoute::ROUTES, self::PATH, [
            'methods' => \WP_REST_Server::READABLE,
            'callback' => [self::class, 'dialog'],
            // everybody may ask; which image has a dialog is decided for the image (markup())
            'permission_callback' => '__return_true',
        ]);
        add_filter('rest_pre_serve_request', [self::class, 'serve'], 10, 3);
    }

    /**
     * The address of the dialog of an image, for the share button a template prints.
     *
     * @param int    $pageId the placement page whose addresses the dialog shares
     * @param string $folder the folder name of the event
     * @param string $file   the name of the file
     *
     * @return string a full URL, plain (`&` not escaped)
     */
    public static function address(int $pageId, string $folder, string $file): string
    {
        return add_query_arg([
            'event' => rawurlencode($folder),
            'file' => rawurlencode($file),
            'page' => $pageId,
        ], rest_url(EventsRoute::ROUTES . self::PATH));
    }

    /**
     * The answer of the route: 200 with the dialog, which serve() prints, or 404.
     *
     * @param \WP_REST_Request $request
     *
     * @return \WP_REST_Response
     */
    public static function dialog($request)
    {
        self::$fragment = null;

        $folder = $request->get_param('event');
        $file = $request->get_param('file');
        $page = $request->get_param('page');
        $html = \is_string($folder) && \is_string($file) && is_scalar($page)
            ? self::markup($folder, $file, (int) $page)
            : null;

        $response = new \WP_REST_Response(null, $html === null ? 404 : 200);
        $response->header('Cache-Control', 'no-store');
        self::$fragment = $html;

        return $response;
    }

    /**
     * On rest_pre_serve_request: prints the dialog of this request as HTML in place of the
     * JSON the REST API would send.
     *
     * @param bool              $served whether somebody sent the answer already
     * @param \WP_HTTP_Response $result
     * @param \WP_REST_Request  $request
     *
     * @return bool
     */
    public static function serve($served, $result, $request)
    {
        $html = self::$fragment;
        self::$fragment = null;
        if ($served || $html === null || $request->get_route() !== '/' . EventsRoute::ROUTES . self::PATH) {
            return $served;
        }

        if (!headers_sent()) {
            header('Content-Type: text/html; charset=' . get_option('blog_charset'));
        }
        echo wp_kses($html, self::ALLOWED, self::protocols());

        return true;
    }

    /**
     * The markup of the share dialog of an image, as the template of the component prints it;
     * null for an image which has none (the class comment says which).
     *
     * @param string $folder the folder name of the event
     * @param string $file   the name of the file
     * @param int    $pageId the placement page whose addresses the dialog shares
     */
    public static function markup(string $folder, string $file, int $pageId): ?string
    {
        $placement = $pageId > 0 ? PlacementRegistry::of($pageId) : null;
        if ($placement === null || !PlacementRegistry::shows($placement, $folder)) {
            // no page which shows the event: nothing the dialog could share
            return null;
        }

        try {
            // the event first, and the image only for an event everybody may see
            $event = FolderFactory::getInstance()->getFolder($folder);
            if (!$event instanceof Folder || !ImageAccess::getInstance()->canSeeAnonymously($event)->allowed) {
                return null;
            }

            // the image among the images the event shows: its published ones, in the order of
            // the placement
            $config = self::configuration($placement);
            $image = (new ImagePageSource())->image($folder, $file, $config);
            $shown = $image->file ?? null;
            if (!$shown instanceof File) {
                return null;
            }
            if (!ImageAccess::getInstance()->withConfig($config)->canOpenSharing($shown)->allowed) {
                return null;
            }

            // the icons of the dialog are symbols of the sprite, whose address the icons
            // learn when the bundle is registered
            Assets::register();

            return (new PageView([
                'config' => $config,
                'currentItemid' => $pageId,
                'model' => $image,
                'file' => $shown,
                'folder' => $event,
                'position' => $image->position,
            ]))->fragment(self::PAGE);
        } catch (\Throwable $problem) {
            // an event of a kind the plugin does not carry, a template which fails: no dialog
            return null;
        }
    }

    /**
     * The options of the dialog: those of the placement, with what the plugin does not carry
     * switched off (NOT_CARRIED).
     *
     * @param array<string, mixed> $placement an entry of the registry
     */
    public static function configuration(array $placement): Main
    {
        $config = PlacementRegistry::configuration($placement);
        foreach (self::NOT_CARRIED as $name => $value) {
            $config->set($name, $value);
        }

        return $config;
    }


    /**
     * The protocols an address of the dialog may have: the pages of the site and of the
     * networks, and the mail program of the visitor.
     *
     * @return string[]
     */
    private static function protocols(): array
    {
        return ['http', 'https', 'mailto'];
    }
}
