<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Frontend;

use Svenbluege\Component\Eventgallery\Site\Library\Folder\Folder;
use Svenbluege\Component\Eventgallery\Site\Library\Page\ImageInEvent;
use Svenbluege\Component\Eventgallery\Site\Library\View\ViewContextInterface;
use Svenbluege\Component\Eventgallery\Site\Library\View\ViewContextTrait;

defined('ABSPATH') || exit;

/**
 * $this of the templates of a page of Event Gallery on WordPress - the list of events, the
 * page of an event and its password form, the page of an image -, beside TagView,
 * which is $this of a tag. It is the
 * view context of the application (View\ViewContextTrait) with the properties of the answer
 * of a page (Library\Page\Render::properties()): `config`, `entries`, `paging`,
 * `currentItemid`, by the names the templates read. On Joomla the view of the component is
 * this object (`Site\View\Events\HtmlView`).
 *
 * The templates are those of the component, copied by the build (build-manifest.json): the
 * page of a view from `site/tmpl/<view>/` into PAGES, its snippets into the folder of the
 * snippets every template of the plugin shares (TagView::SNIPPETS). A theme cannot override
 * one in the first version, as for a tag.
 *
 * **What the plugin does not offer** is what a tag does not offer (TagView::NOT_YET): no
 * upload, no captcha and no form token. A page asks before it shows such a
 * control (offers()), and the snippet of the control is not in the plugin.
 *
 * **The cart** - the mini cart, the buy bar, the cart button and the tick of a thumbnail, the
 * cart actions of the page of an image - is offered where the site sells (the option
 * `use_cart`, TagView::offersTheCart()), on every page as on Joomla. Whether the event of the
 * page sells, and whether the visitor may buy its images, is the access policy's, which each
 * snippet asks (ImageAccess::canBuy(): the event in the shop, and open to the visitor). Nothing
 * of it depends on the cart of the visitor: the mini cart is printed empty and hidden, and its
 * script fills it from the cart route after the page has loaded, so a page a cache keeps is the
 * same for everybody.
 *
 * **The share button** is offered where the plugin can keep its promise: on the page of an
 * event everybody may see, and on the pages of its images. A shared link is followed by a
 * network, which is a guest - so an event with a password or for some roles shares nothing,
 * also for who is in: no button on its thumbnails, in its lightbox and on the pages of its
 * images (Rest\ShareRoute, which answers the dialog by the same rule). Whether the site
 * shares at all is the question of the access policy, which the snippet of the button asks.
 *
 * **What the theme prints** a page does not print again: its heading (THE_THEMES, show()).
 */
#[\AllowDynamicProperties]
final class PageView implements ViewContextInterface
{
    use ViewContextTrait {
        show as private showSnippet;
    }

    /**
     * The snippets of the component a page of the plugin does not show, because what they
     * print is the theme's: the heading of an event and of its password form, and the heading
     * of a category on the page of the categories. The theme prints the title of the page as
     * its H1, and the page of an event or of a category tells the document the name of the
     * event or of the category as that title (Platform\WordPressDocument) - shown again by the
     * template, a page would say its name twice and have two headings of the first level.
     */
    public const THE_THEMES = ['event/inc/heading', 'categories/heading'];

    /** The folder of the pages of the component - events/default - below the folder of the plugin. */
    public const PAGES = 'app/tmpl/site';

    /**
     * The class of the container every page stands in: the hook the stylesheet of the bundle,
     * the option "Colour scheme" and a theme have for a page of Event Gallery, and the scope
     * of the rules of the breakpoint editor - as on Joomla, where the view of the component
     * prints the container (Common\View::display()).
     */
    public const CONTAINER = 'eventgallery';

    /**
     * @param array<string, mixed> $properties what the templates read, by the name they read it by
     */
    public function __construct(array $properties)
    {
        foreach ($properties as $name => $value) {
            $this->$name = $value;
        }
        $this->breakpointScope = '.' . self::CONTAINER;
    }

    public function offers(string $control): bool
    {
        if ($control === 'cart') {
            return TagView::offersTheCart($this->config);
        }
        if ($control === 'checkout') {
            return TagView::offersTheCheckout();
        }
        if ($control === 'sharing') {
            // the event of the page: a list of events has none, and shows no image to share
            $event = $this->folder ?? null;

            return $event instanceof Folder && !PrivatePage::isProtected($event);
        }

        return !\in_array($control, TagView::NOT_YET, true);
    }

    /**
     * The place of the image of the page in its event, for the words which name it: the
     * position counted from 1 and the number of images, or nulls when they are not known. The
     * share dialog and the page a shared link opens ask their view for it: on Joomla that is
     * Site\View\Singleimage\HtmlView::placeOfTheImage(), the same sentence.
     *
     * @return array{0: ?int, 1: ?int}
     */
    public function placeOfTheImage(): array
    {
        return ImageInEvent::place($this->position ?? null, $this->model->overallcount ?? 0);
    }

    /**
     * The article an image was shared from: none. The plugin does not carry the option
     * "Share article links" (a shared link leads to the image below the page which shows its
     * event), and reads no address of a request for it. On Joomla the view answers with the
     * request parameter `articleurl`, taken only as a page of the site.
     */
    public function articlePath(): ?string
    {
        return null;
    }

    /**
     * Sends a visitor of the page a shared link opens on to its target, for the link type
     * "Image Page with Redirect" of the option `social_sharing_link_type`: a statement behind
     * the script of the bundle, through the enqueue API - the plugin prints no script element
     * of its own. A network does not run it and reads the tags of the page; a person is sent
     * on. The address is encoded for a script (wp_json_encode() with the flags the component
     * uses), and it is an address the URL builder of the plugin made, never one of the request.
     */
    public function showRedirect(string $url): void
    {
        if ($url === '') {
            return;
        }
        Assets::register();
        wp_add_inline_script(
            Assets::handle(\Svenbluege\Component\Eventgallery\Site\Library\View\PageAssets::SCRIPT),
            'window.location.replace(' . wp_json_encode($url, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES) . ');'
        );
    }

    /**
     * The custom properties which size the box of the one image of the page of an image before
     * its file arrives (singleimage.less): the width of the image as the lightbox shows it and
     * its proportions, written on the link around the image or on the player of a video. The
     * template of the page asks its view for it: on Joomla that is
     * Site\View\Singleimage\HtmlView::imageBoxStyle(), and this is the same sentence
     * (the tests hold both to the same cases, ImageBoxStyleCases).
     */
    public function imageBoxStyle(): string
    {
        $width = (int) $this->file->getLightboxImageWidth();
        $height = (int) $this->file->getLightboxImageHeight();

        return '--eg-si-width: ' . $width . 'px; --eg-si-ratio: ' . ($width > 0 && $height > 0 ? round($width / $height, 4) : 1.5);
    }

    /**
     * Shows a snippet - but for what the theme prints (THE_THEMES).
     */
    public function show(string $name, array $values = []): void
    {
        if (\in_array($name, self::THE_THEMES, true)) {
            return;
        }

        $this->showSnippet($name, $values);
    }

    /**
     * Renders a page with this context as $this and returns what it printed, in the container
     * of a page. A page which fails leaves no buffer open.
     *
     * @param string $page the page below PAGES, without its ending: `events/default`. A name
     *                     of the plugin, never something a request wrote
     */
    public function render(string $page): string
    {
        return '<div class="' . esc_attr(self::CONTAINER) . '">' . $this->fragment($page) . '</div>';
    }

    /**
     * Renders a page with this context as $this and returns what it printed, without the
     * container of a page: what a script puts into a dialog of its own (the share dialog,
     * Rest\ShareRoute) - on Joomla the raw document of the component. A page which fails
     * leaves no buffer open.
     *
     * @param string $page the page below PAGES, without its ending: `singleimage/share_body`.
     *                     A name of the plugin, never something a request wrote
     */
    public function fragment(string $page): string
    {
        if (!preg_match('~^[a-z]+/[a-z_]+$~', $page) || str_starts_with($page, 'snippets/')) {
            throw new \InvalidArgumentException('No page of Event Gallery: ' . esc_html($page));
        }

        ob_start();
        try {
            $this->includePage(\dirname(EVENTGALLERY_PLUGIN_FILE) . '/' . self::PAGES . '/' . $page . '.php');
        } catch (\Throwable $error) {
            ob_end_clean();
            throw $error;
        }

        return (string) ob_get_clean();
    }

    protected function snippetPaths(): array
    {
        return [\dirname(EVENTGALLERY_PLUGIN_FILE) . '/' . TagView::SNIPPETS];
    }

    /** The include of a page, with nothing of this method in its scope but $this. */
    private function includePage(string $__page): void
    {
        include $__page;
    }
}
