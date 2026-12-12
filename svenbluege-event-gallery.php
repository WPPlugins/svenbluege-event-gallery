<?php
/**
 * Plugin Name:       Sven Bluege Event Gallery - Photo Gallery & Shop
 * Plugin URI:        https://www.svenbluege.de/wordpress-event-gallery
 * Description:       Photo galleries from a folder of your server, with a shop for your images built in.
 * Version:           7.0.0
 * Requires at least: 7.0
 * Requires PHP:      8.3.0
 * Author:            Sven Bluege
 * Author URI:        https://www.svenbluege.de
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       svenbluege-event-gallery
 * Domain Path:       /languages
 *
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

defined('ABSPATH') || exit;

// A request for a thumbnail (/?eventgallery_thumbnail=1&width=..&folder=..&file=..,
// src/Thumbnails/ThumbnailRoute.php) is answered with an image and nothing else. What the
// plugins which are loaded behind this file print - a notice or a deprecation of PHP, where
// the site shows them - stays in this buffer, and the answer drops it; without a buffer it
// went out at once, and the headers of the image with it. Such a request is answered as
// early as the visitor is known, in front of everything else which waits for plugins_loaded.
$eventgallery_thumbnail_request = filter_has_var(INPUT_GET, 'eventgallery_thumbnail');
if ($eventgallery_thumbnail_request) {
    ob_start();
}

// A network activation is refused: the plugin keeps its tables and options per site, so it is
// activated on each site of a network. WordPress writes the active plugins after this hook, so
// nothing stays active (source/documentation_internal/decisions/wordpress-edition.md).
register_activation_hook(__FILE__, static function (bool $network_wide = false): void {
    if ($network_wide) {
        wp_die(
            esc_html__('Event Gallery cannot be activated for the whole network. Activate it on each site of the network instead.', 'svenbluege-event-gallery'),
            '',
            ['back_link' => true]
        );
    }
});

// The plugin starts when every plugin is loaded, not while this file is read: only then is it
// known whether Event Gallery Extended is active as well, whatever the order in which
// WordPress loads the two.
add_action('plugins_loaded', static function () use ($eventgallery_thumbnail_request): void {
    // Event Gallery Extended is built from the same code and holds the same classes. When it
    // is active, it runs and this plugin does nothing; its main file defines this constant
    // (source/documentation_internal/concepts/editions.md).
    if (defined('EVENTGALLERY_EXTENDED_VERSION')) {
        // Extended answers the thumbnail, inside a buffer of its own: the one from above ends
        if ($eventgallery_thumbnail_request && ob_get_level() > 0) {
            ob_end_flush();
        }

        return;
    }

    // The libraries the plugin bundles, in a namespace of its own: the build writes them to
    // vendor-prefixed/. A copy without them - a broken upload, or the sources without a
    // build - must not take the site down: the plugin stays off and says so in the backend.
    $libraries = __DIR__ . '/vendor-prefixed/autoload.php';
    if (!is_file($libraries)) {
        // nothing answers the thumbnail: the buffer from above ends here
        if ($eventgallery_thumbnail_request && ob_get_level() > 0) {
            ob_end_flush();
        }
        add_action('admin_notices', static function (): void {
            echo '<div class="notice notice-error"><p>'
                . esc_html__('Event Gallery is incomplete: its folder vendor-prefixed is missing. Please install the plugin again from its zip file.', 'svenbluege-event-gallery')
                . '</p></div>';
        });

        return;
    }
    require $libraries;

    // the constants, the class loaders and the start, alike in both plugins (Plugin::start())
    require __DIR__ . '/src/Plugin.php';
    \Svenbluege\Eventgallery\WordPress\Plugin::start(__FILE__);
}, $eventgallery_thumbnail_request ? 0 : 10);
