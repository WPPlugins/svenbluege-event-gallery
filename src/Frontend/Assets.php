<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Frontend;

use Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main;
use Svenbluege\Component\Eventgallery\Site\Library\Design\ThemeStore;
use Svenbluege\Component\Eventgallery\Site\Library\View\Icons;
use Svenbluege\Component\Eventgallery\Site\Library\View\PageAssets;
use Svenbluege\Eventgallery\WordPress\Rest\CartRoute;
use Svenbluege\Eventgallery\WordPress\Rest\HitRoute;

defined('ABSPATH') || exit;

/**
 * The frontend bundle on a page of WordPress: the WordPress shell over View\PageAssets, which
 * says for both platforms what a page of Event Gallery needs - the files and the configuration
 * the scripts read from the page. Here it goes through the enqueue API: the stylesheet and
 * the script are registered under the handle of the plugin, the configuration is handed to
 * the script as inline data before it, the theme of the design editor and the colour scheme
 * to the stylesheet as inline styles. The plugin prints no script and no style element of its own.
 *
 * Nothing happens until something asks: a page without a gallery registers nothing, reads no
 * text and no option. Whatever shows a gallery calls enqueue() - a tag does (Tags), and a page
 * which knows before its head that it holds a tag calls Tags::enqueue(), which also hands the
 * rules of the breakpoints of the lists to the stylesheet.
 *
 * The address which counts the view of an image is a route of the REST API (Rest\HitRoute); the
 * script asks the configuration for it and names no platform. The cart configuration - the ten
 * addresses of the cart routes and of the token (Rest\CartRoute::addresses()) - is handed in
 * where the site sells (TagView::offersTheCart()); a site with the cart off gets none, and the
 * scripts of the cart find nothing to do. It is the same for every guest, so a page a cache
 * keeps carries no cart of a visitor and no token: the scripts fetch the token after the page
 * has loaded (architecture/wordpress-cart.md).
 */
final class Assets
{
    /**
     * The slug of the plugin, with which every handle starts (handle()). The script and the
     * stylesheet of the frontend have it as their handle, and their inline data hangs on it.
     */
    public const HANDLE = 'eventgallery';

    /**
     * The media folder of Event Gallery in the folder of the plugin: what is
     * media/com_eventgallery on Joomla. The build copies the files webpack wrote into it
     * (build-manifest.json), under the paths View\PageAssets names: media/dist/eventgallery.js.
     */
    public const MEDIA = 'media';

    /**
     * Loads the bundle on the page which is being built: the stylesheet, the script, and
     * with them the configuration and the colour scheme.
     *
     * Called before WordPress prints the head (on wp_enqueue_scripts, or earlier in the
     * request), the stylesheet and the script stand in the head, the script as a classic
     * script, where it lays the lists out while the page is parsed (View\PageAssets::files()
     * says why). Called later - from a shortcode while the content is rendered -, WordPress
     * prints both at the end of the body: the page works, and shows the thumbnails without
     * their styles until then. So what knows before the head that the page holds a gallery
     * calls this then, and the call from the content is the net below it.
     */
    public static function enqueue(): void
    {
        self::register();

        foreach (PageAssets::files() as $asset) {
            if ($asset['kind'] === 'style') {
                wp_enqueue_style(self::handle($asset['file']));
            } else {
                wp_enqueue_script(self::handle($asset['file']));
            }
        }
    }

    /**
     * Loads the script of the cart page behind the bundle (PageAssets::CART_SCRIPT): it changes the
     * rows of the page, and reads the addresses and the texts the bundle was handed
     * (PageAssets::CART). Only the page of the cart loads it, and only while it shows the cart;
     * it stands at the end of the body, as the script of the page does on Joomla.
     */
    public static function enqueueCartPage(): void
    {
        self::register();

        $handle = self::handle(PageAssets::CART_SCRIPT);
        if (!wp_script_is($handle, 'registered')) {
            wp_register_script($handle, self::address(PageAssets::CART_SCRIPT), [self::handle(PageAssets::SCRIPT)], self::version(PageAssets::CART_SCRIPT), ['in_footer' => true]);
        }
        wp_enqueue_script($handle);
    }

    /**
     * Loads the script of the change page of the checkout behind the bundle
     * (PageAssets::CHECKOUT_SCRIPT): it switches the address blocks with the shipping method,
     * offers the states of the chosen country and moves the focus to the first field the last save
     * refused. Only the change page loads it, at the end of the body, as on Joomla.
     */
    public static function enqueueCheckoutChange(): void
    {
        self::register();

        $handle = self::handle(PageAssets::CHECKOUT_SCRIPT);
        if (!wp_script_is($handle, 'registered')) {
            wp_register_script($handle, self::address(PageAssets::CHECKOUT_SCRIPT), [self::handle(PageAssets::SCRIPT)], self::version(PageAssets::CHECKOUT_SCRIPT), ['in_footer' => true]);
        }
        wp_enqueue_script($handle);
    }

    /**
     * Registers the stylesheet and the script with their inline data and tells the icons
     * where the sprite is. Once per page: a second call finds the script registered.
     */
    public static function register(): void
    {
        $script = self::handle(PageAssets::SCRIPT);
        if (wp_script_is($script, 'registered')) {
            return;
        }

        foreach (PageAssets::files() as $asset) {
            $handle = self::handle($asset['file']);
            if ($asset['kind'] === 'style') {
                wp_register_style($handle, self::address($asset['file']), [], self::version($asset['file']));
            } else {
                // "head": not in the footer, and no strategy - neither deferred nor async
                wp_register_script($handle, self::address($asset['file']), [], self::version($asset['file']), ['in_footer' => $asset['position'] !== 'head']);
            }
        }

        $sprite = self::spriteAddress();
        Icons::setSpriteUrl($sprite);

        $config = Main::getInstance();

        // the address which counts a view of an image, and the addresses of the cart where the site sells
        $cartAddresses = TagView::offersTheCart($config) ? CartRoute::addresses() : null;
        foreach (PageAssets::configuration($config->getLightbox(), $sprite, HitRoute::address(), $cartAddresses) as $name => $value) {
            wp_add_inline_script($script, PageAssets::statement($name, (string) wp_json_encode($value)), 'before');
        }

        // the theme of the design editor, at zero specificity after the tokens of the stylesheet
        $themeStyle = ThemeStore::style();
        if ($themeStyle !== '') {
            wp_add_inline_style(self::handle(PageAssets::STYLESHEET), $themeStyle);
        }

        // the colour scheme the option sets on the containers of the frontend; "template" -
        // follow the theme - writes nothing
        $colorSchemeStyle = PageAssets::colorSchemeStyle($config->getGeneral()->getColorScheme());
        if ($colorSchemeStyle !== '') {
            wp_add_inline_style(self::handle(PageAssets::STYLESHEET), $colorSchemeStyle);
        }
    }

    /**
     * The handle of a file of the bundle: its name without the folder and the extension,
     * which starts with the slug of the plugin as everything the plugin puts into a space it
     * shares - dist/eventgallery.js and dist/eventgallery.css are "eventgallery".
     */
    public static function handle(string $file): string
    {
        $name = pathinfo($file, PATHINFO_FILENAME);

        return str_starts_with($name, self::HANDLE) ? $name : self::HANDLE . '-' . $name;
    }

    /**
     * The address of the icon sprite, by its path, without scheme and host: an <svg><use> draws
     * a symbol of a file of the page's own origin only, and the path is that on a site which
     * answers under two hosts or serves its plugins from another one.
     */
    public static function spriteAddress(): string
    {
        return (string) wp_parse_url(self::address(PageAssets::SPRITE), PHP_URL_PATH)
            . '?ver=' . rawurlencode(self::version(PageAssets::SPRITE));
    }

    /**
     * The address of a file of the media folder of the plugin.
     *
     * @param string $file the path below the media folder, for example dist/eventgallery.js
     */
    public static function address(string $file): string
    {
        return plugins_url(self::MEDIA . '/' . $file, EVENTGALLERY_PLUGIN_FILE);
    }

    /**
     * What WordPress appends to the address of a file as "ver". The version of the plugin
     * alone stays the same while a site installs another build of that version (a development
     * build, a zip built again), and a browser would keep the script and the styles of the
     * old build; the time of the file changes with every installation. A file which is not
     * there has no time.
     *
     * @param string $file the path below the media folder
     */
    public static function version(string $file): string
    {
        $path = \dirname(EVENTGALLERY_PLUGIN_FILE) . '/' . self::MEDIA . '/' . $file;

        return is_file($path) ? EVENTGALLERY_VERSION . '-' . filemtime($path) : EVENTGALLERY_VERSION;
    }
}
