<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\View;

use Svenbluege\Component\Eventgallery\Site\Library\Common\Quoted;
use Svenbluege\Component\Eventgallery\Site\Library\Configuration\Lightbox;
use Svenbluege\Component\Eventgallery\Site\Library\Container;

defined('ABSPATH') || exit;

/**
 * What a page of Event Gallery needs from the frontend bundle: which files, and which
 * configuration the scripts read from the page. It says what, and names no platform; each
 * shell loads it its own way - Joomla through its web asset manager (Helper\MediaLoader),
 * WordPress through its enqueue API (Frontend\Assets of the plugin). So both platforms load
 * the same files in the same order and hand the scripts the same values under the same names.
 *
 * The files are named below the media folder of Event Gallery - media/com_eventgallery on
 * Joomla, media/ in the folder of the WordPress plugin -, where the build puts what webpack
 * wrote into dist/ (architecture/platform-abstraction.md, "What a page loads";
 * decisions/names-without-platform.md).
 */
final class PageAssets
{
    /** The stylesheet of the frontend. */
    public const STYLESHEET = 'dist/eventgallery.css';

    /** The script of the frontend. */
    public const SCRIPT = 'dist/eventgallery.js';

    /**
     * The icon sprite. No tag loads it: the templates (Icons::svg()) and the scripts
     * (common/js/icon.js, through ASSETS) point their <use> elements at its address.
     */
    public const SPRITE = 'dist/icons.svg';

    /**
     * The image which stands for the cover of an event the visitor may not see (the snippet
     * event/inc/event_cover). No file of the bundle: an image of the sources, which a template
     * shows by its address (Port\PathsInterface::assetUrl()).
     */
    public const NO_ACCESS_IMAGE = 'frontend/images/locked.png';

    /**
     * The image the stage of the ajax layout shows until its first image arrived (the snippet
     * event/ajaxpaging); as NO_ACCESS_IMAGE an image of the sources.
     */
    public const LOADING_IMAGE = 'frontend/images/loading.svg';

    /**
     * The script of the cart page, which only that page loads (the rows, the quantities and the
     * buttons of the page): the files() of a tag and of every other page do not name it. Built
     * with the bundle, as `eventgallery-cart` of the webpack configuration.
     */
    public const CART_SCRIPT = 'dist/eventgallery-cart.js';

    /**
     * The script of the change page of the checkout, which only that page loads (the address
     * blocks, the states of a country, the first field which is not right). Built with the
     * bundle, as `eventgallery-checkout-change` of the webpack configuration.
     */
    public const CHECKOUT_SCRIPT = 'dist/eventgallery-checkout-change.js';

    /** The global the scripts read the texts and the options of the lightbox from. */
    public const LIGHTBOX = 'EventGalleryLightboxConfiguration';

    /** The global the scripts read the addresses and the texts of the cart from. */
    public const CART = 'EventGalleryCartConfiguration';

    /** The global the scripts read the addresses of the assets from they build markup with. */
    public const ASSETS = 'EventGalleryAssets';

    /**
     * The addresses of the cart a shell hands to cartConfiguration(), in the order the page
     * prints them: the two dialogs which choose a format, what changes the cart, and the
     * address the scripts ask for the form token (utils/formToken.ts).
     */
    public const CART_ADDRESSES = [
        'add2cartdialogurl',
        'removeUrl',
        'add2cartUrl',
        'getCartUrl',
        'add2cartBulkUrl',
        'add2cartMultiDialogUrl',
        'updateLineItemUrl',
        'clearCartUrl',
        'cloneLineItemUrl',
        'tokenUrl',
    ];

    /**
     * The containers of the frontend which take the option "Colour scheme" (colorSchemeStyle())
     * and the font of the token --eg-font (the first rule of media/frontend/less/base.less names
     * the same, MediaLoaderTest keeps the two alike): the root of every output of Event Gallery - the wrapper of a page of the component, the
     * modules (the event, events and latest modules share .eventgallery-module, the cart, the
     * categories and the tags similar module have a root of their own), the layouts of the
     * content plugin (the thumbnails and the slider, the four list layouts, the locked
     * placeholder, the figure and the linked image of an image tag), and what the scripts put at
     * the end of the body - the buy bar, the bar of the mini cart with its panel, the dialog, the
     * lightbox. A new layout whose root is none of these adds its root here. Until the review of
     * #1894 the list layouts and the locked placeholder of a tag, the linked image and the cart,
     * categories and tags similar modules were missing, and stayed light on a page the option
     * made dark.
     */
    public const COLOR_SCHEME_CONTAINERS = [
        '.eventgallery',
        '.eventgallery-module',
        '.eventgallery-minicart-module',
        '.eventgallery-categories-module',
        '.mod-eventgallery-tagssimilar',
        '.plg-eventgallery-event',
        '.plg-eventgallery-list',
        '.eg-plg-locked',
        '.eventgallery-figure-wrapper',
        '.eg-tile--inline',
        '.eventgallery-buy-bar',
        '.eventgallery-minicart-dock',
        '#eventgallery-overlay',
        '.pswp',
    ];

    /**
     * The files a tag of the page loads, in the order of the page: the stylesheet, then the
     * script.
     *
     * The script is a classic script in the head ("position" head, neither deferred nor
     * async): it binds the error state of the thumbnails and lays the rows and the masonry of
     * the lists out while the page is parsed, before the first paint. Deferred, the pages drew
     * the stylesheet's rows first and the script's after: CLS 0.26 on an image list, 0.16 on
     * the tiles at 1440 px, and a later LCP
     * (decisions/languages-and-accessibility.md, part 7).
     *
     * @return array<int, array{file: string, kind: string, position: string}> file: the path
     *         below the media folder; kind: "style" or "script"; position: "head"
     */
    public static function files(): array
    {
        return [
            ['file' => self::STYLESHEET, 'kind' => 'style', 'position' => 'head'],
            ['file' => self::SCRIPT, 'kind' => 'script', 'position' => 'head'],
        ];
    }

    /**
     * Every file of the bundle a page needs, loaded by a tag or not: what a package which
     * shows a page has to ship.
     *
     * @return string[] paths below the media folder
     */
    public static function shipped(): array
    {
        return [self::STYLESHEET, self::SCRIPT, self::SPRITE, self::CART_SCRIPT, self::CHECKOUT_SCRIPT];
    }

    /**
     * The images of the media folder a template shows by its address: what a package which
     * shows these templates has to ship besides the bundle.
     *
     * @return string[] paths below the media folder
     */
    public static function images(): array
    {
        return [self::LOADING_IMAGE, self::NO_ACCESS_IMAGE];
    }

    /**
     * What the scripts read from the page, by the name of its global and in the order the
     * page prints it: the lightbox, the cart, the assets.
     *
     * @param Lightbox $options the options of the lightbox (Configuration\Main::getLightbox())
     * @param string $spriteUrl the address of the icon sprite
     * @param string|null $hitAddress the address which counts a hit of an image; null on a
     *                                platform which has none - the hits are off then
     * @param array<string, string>|null $cartAddresses the addresses of the cart by the names of
     *                                CART_ADDRESSES; null on a page without a cart - the page
     *                                gets no cart configuration then, and the scripts of the
     *                                cart find nothing to do
     * @return array<string, array<string, mixed>>
     */
    public static function configuration(Lightbox $options, string $spriteUrl, ?string $hitAddress, ?array $cartAddresses): array
    {
        $configuration = [self::LIGHTBOX => self::lightboxConfiguration($options, $hitAddress)];
        if ($cartAddresses !== null) {
            $configuration[self::CART] = self::cartConfiguration($cartAddresses);
        }
        $configuration[self::ASSETS] = self::assets($spriteUrl);

        return $configuration;
    }

    /**
     * The statement which hands a value of configuration() to the scripts. The shell encodes
     * the value with the JSON encoder of its platform.
     *
     * @param string $name the name of the global
     * @param string $json the value as JSON
     */
    public static function statement(string $name, string $json): string
    {
        return 'window.' . $name . '=' . $json . ';';
    }

    /**
     * The options and the texts of the lightbox, and the texts of what else the scripts name
     * in the language of the page.
     *
     * @param Lightbox $options the options of the lightbox
     * @param string|null $hitAddress the address which counts a hit of an image, null for none
     * @return array<string, mixed>
     */
    public static function lightboxConfiguration(Lightbox $options, ?string $hitAddress): array
    {
        $translator = Container::translator();

        $lightboxConfiguration = [];
        $lightboxConfiguration['navigationFadeDelay'] = $options->getNavigationFadeDelay();
        $lightboxConfiguration['slideshowSpeed'] = $options->getSlideshowSpeed();
        $lightboxConfiguration['doUseSlideshow'] = $options->doUseSlideshow();
        $lightboxConfiguration['doUseAutoplay'] = $options->doUseAutoplay();
        // without an address nothing can count a hit, whatever the option says (EventgalleryBehavior.js)
        $lightboxConfiguration['doTrackImageHits'] = $hitAddress !== null && $options->doTrackImageHits();
        $lightboxConfiguration['trackImageHitsUrl'] = (string) $hitAddress;

        $lightboxConfiguration['KEY_CLOSE'] = $translator->t('COM_EVENTGALLERY_LIGHTBOX_CLOSE');
        $lightboxConfiguration['KEY_SHARE'] = $translator->t('COM_EVENTGALLERY_LIGHTBOX_SHARE');
        $lightboxConfiguration['KEY_DOWNLOAD'] = $translator->t('COM_EVENTGALLERY_LIGHTBOX_DOWNLOAD');
        $lightboxConfiguration['KEY_BUY'] = $translator->t('COM_EVENTGALLERY_LIGHTBOX_BUY');
        // the buy button of the lightbox on the slide of a video says "Buy video" (PhotoSwipeGallery.js)
        $lightboxConfiguration['KEY_BUY_VIDEO'] = $translator->t('COM_EVENTGALLERY_PRODUCT_BUY_VIDEO');
        $lightboxConfiguration['KEY_ZOOM'] = $translator->t('COM_EVENTGALLERY_LIGHTBOX_ZOOM');
        $lightboxConfiguration['KEY_PREVIOUS'] = $translator->t('COM_EVENTGALLERY_LIGHTBOX_PREVIOUS');
        $lightboxConfiguration['KEY_NEXT'] = $translator->t('COM_EVENTGALLERY_LIGHTBOX_NEXT');
        $lightboxConfiguration['KEY_PLAYSLIDESHOW'] = $translator->t('COM_EVENTGALLERY_LIGHTBOX_PLAYSLIDESHOW');
        $lightboxConfiguration['KEY_PAUSESLIDESHOW'] = $translator->t('COM_EVENTGALLERY_LIGHTBOX_PAUSESLIDESHOW');
        // the name of the lightbox, a modal dialog (photoswipe/LightboxModality.js)
        $lightboxConfiguration['KEY_LIGHTBOX_LABEL'] = $translator->t('COM_EVENTGALLERY_LIGHTBOX_LABEL');
        // the text of an image which does not load: the lightbox and the error state of a thumbnail (ThumbnailErrors.js)
        $lightboxConfiguration['KEY_IMAGE_LOAD_FAILED'] = $translator->t('COM_EVENTGALLERY_IMAGE_LOAD_FAILED');
        // the sentence of a dialog whose content could not be loaded (Overlay.js)
        $lightboxConfiguration['KEY_DIALOG_LOAD_FAILED'] = $translator->t('COM_EVENTGALLERY_DIALOG_LOAD_FAILED');
        // the names of the controls of the stage of the ajax layout which no other key names: the
        // zoom zone opens the lightbox like the zoom button of the single image page, the chip of
        // the cart connector (jsgallery/EventgalleryJSGallery2.js)
        $lightboxConfiguration['KEY_ZOOM_IMAGE'] = $translator->t('COM_EVENTGALLERY_SINGLEIMAGE_NAV_ZOOM');
        $lightboxConfiguration['KEY_CART_CONNECTOR'] = $translator->t('COM_EVENTGALLERY_CART_CONNECTOR');
        // the word a screen reader says while a dialog loads its content (Overlay.js)
        $lightboxConfiguration['KEY_LOADING'] = $translator->t('COM_EVENTGALLERY_EVENT_AJAX_LOADING');
        // the names of the arrows of a slider (slider/SliderTransformator.js)
        $lightboxConfiguration['KEY_SLIDER_PREVIOUS'] = $translator->t('COM_EVENTGALLERY_SLIDER_PREVIOUS');
        $lightboxConfiguration['KEY_SLIDER_NEXT'] = $translator->t('COM_EVENTGALLERY_SLIDER_NEXT');

        return $lightboxConfiguration;
    }

    /**
     * The addresses and the texts of the cart. The addresses are the platform's - a shell
     * builds them with its URL builder and hands them in by the names of CART_ADDRESSES -,
     * the texts are the application's.
     *
     * Every request which changes the cart carries the form token in the header the platform
     * names, "tokenHeader" (Port\CsrfInterface::header(): X-CSRF-Token on Joomla, X-WP-Nonce on
     * WordPress); a token which the address answers empty goes out without the header.
     * The scripts ask the address "tokenUrl" for it (a POST, utils/formToken.ts): the page
     * itself carries no token, because it can come out of a cache which holds it for the
     * visitor who rendered it - the page cache of the platform, a cached module, the cached
     * view of an article with a tag.
     *
     * @param array<string, string> $addresses name => address, every name of CART_ADDRESSES
     * @return array<string, string>
     */
    public static function cartConfiguration(array $addresses): array
    {
        $translator = Container::translator();

        $cartConfiguration = [];
        foreach (self::CART_ADDRESSES as $name) {
            if (!isset($addresses[$name]) || !\is_string($addresses[$name])) {
                throw new \InvalidArgumentException('The cart configuration of a page needs the address ' . json_encode($name, Quoted::FLAGS) . '.');
            }
            $cartConfiguration[$name] = $addresses[$name];
        }
        $cartConfiguration['tokenHeader'] = Container::csrf()->header();
        $cartConfiguration['removeLinkTitle'] = $translator->t('COM_EVENTGALLERY_CART_ITEM_REMOVE');
        // the word of the second step of the remove chip of the mini cart, the one of the cart row
        $cartConfiguration['removeConfirmTitle'] = $translator->t('COM_EVENTGALLERY_LINEITEM_DELETE');
        $cartConfiguration['removeAllItemsWarning'] = $translator->t('COM_EVENTGALLERY_CART_FORM_REMOVE_ALL_CONFIRM');

        return $cartConfiguration;
    }

    /**
     * The addresses of the assets the scripts build markup with: the icon sprite.
     *
     * @return array{icons: string}
     */
    public static function assets(string $spriteUrl): array
    {
        return ['icons' => $spriteUrl];
    }

    /**
     * The inline style of the option "Colour scheme": the containers of the frontend
     * (COLOR_SCHEME_CONTAINERS) get the color-scheme the option names, so light-dark() in the
     * tokens resolves to it inside them and nowhere else. "template" (the default) writes
     * nothing: the scheme of the template - on WordPress, of the theme - is what Event Gallery
     * follows then. Until the review of the bar of the mini cart the buy bar was missing here:
     * moved out of the wrapper of the page, it stayed light on a page the option made dark.
     *
     * @param string $scheme template, light, dark or auto (the visitor's preference)
     * @return string the style, empty for "template" and for a value the option does not know
     */
    public static function colorSchemeStyle(string $scheme): string
    {
        $schemes = ['light' => 'light', 'dark' => 'dark', 'auto' => 'light dark'];
        if (!isset($schemes[$scheme])) {
            return '';
        }

        return implode(', ', self::COLOR_SCHEME_CONTAINERS) . ' { color-scheme: ' . $schemes[$scheme] . '; }';
    }
}
