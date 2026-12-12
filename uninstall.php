<?php
/**
 * Runs when the plugin is deleted in the backend of WordPress.
 *
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

defined('WP_UNINSTALL_PLUGIN') || exit;

// What the plugin stores is kept on uninstall unless the site owner switched on "Delete all
// data when the plugin is deleted" (delete_data_on_uninstall), and never removed while the other
// edition of Event Gallery is installed. The folders of the events with the images always stay
// (source/documentation_internal/architecture/wordpress-plugin.md, "Uninstall and the readme").

// Both plugins hold this file. While the other one is installed - active or not -, it uses the
// same options and capabilities, and nothing is removed. WordPress is asked for it
// (validate_plugin()): the folder of this plugin may be a link to a place outside of the plugins.
$eventgallery_other = basename(__DIR__) === 'eventgallery-extended' ? 'svenbluege-event-gallery' : 'eventgallery-extended';
if (validate_plugin($eventgallery_other . '/' . $eventgallery_other . '.php') === 0) {
    return;
}

// The switch of the page Options. The file runs without the autoloader and without the driver
// of the database, so it asks $wpdb itself; no value comes from a visitor.
$eventgallery_settings = get_option('eventgallery_settings');
if (is_array($eventgallery_settings) && !empty($eventgallery_settings['delete_data_on_uninstall'])) {
    global $wpdb;

    // The page "Galleries" the plugin made, while it still shows Event Gallery. The pages of the
    // shop stay: no option names them.
    $eventgallery_page = get_post((int) get_option('eventgallery_page_galleries'));
    if ($eventgallery_page instanceof WP_Post && $eventgallery_page->post_type === 'page'
        && (str_contains($eventgallery_page->post_content, '[eventgallery') || str_contains($eventgallery_page->post_content, 'wp:eventgallery/'))) {
        wp_delete_post($eventgallery_page->ID, true);
    }

    // The categories and tags. A deleted plugin registered no taxonomy, and wp_delete_term()
    // takes only a registered one (Setup\Taxonomies needs the autoloader).
    foreach (['eventgallery_category', 'eventgallery_tag'] as $eventgallery_taxonomy) {
        if (!taxonomy_exists($eventgallery_taxonomy)) {
            register_taxonomy($eventgallery_taxonomy, 'eventgallery_event');
        }
        $eventgallery_terms = get_terms(['taxonomy' => $eventgallery_taxonomy, 'hide_empty' => false, 'fields' => 'ids']);
        foreach (is_array($eventgallery_terms) ? $eventgallery_terms : [] as $eventgallery_term) {
            wp_delete_term((int) $eventgallery_term, $eventgallery_taxonomy);
        }
    }

    // The addresses of the buyers and the page sizes of the lists, of every user.
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one statement on uninstall; the cache is flushed below
    $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->usermeta} WHERE meta_key LIKE %s", $wpdb->esc_like('eventgallery_') . '%'));

    // The tables of the plugin, by their prefix.
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- the tables of the plugin on uninstall
    $eventgallery_tables = $wpdb->get_col($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($wpdb->prefix . 'eventgallery_') . '%'));
    foreach ($eventgallery_tables as $eventgallery_table) {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- the site owner asked for the removal of the tables
        $wpdb->query($wpdb->prepare('DROP TABLE IF EXISTS %i', $eventgallery_table));
    }

    // Every option of the plugin - the settings, the version of the tables, the state below -
    // and the answers of the updater of the paid plugin.
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one statement on uninstall; the cache is flushed below
    $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s", $wpdb->esc_like('eventgallery_') . '%', $wpdb->esc_like('_site_transient_eventgallery_update_') . '%', $wpdb->esc_like('_site_transient_timeout_eventgallery_update_') . '%'));
    wp_cache_flush();

    // The thumbnails. Never the folder of the images (eventgallery), beside it: the photos of
    // the site owner are no data of the plugin. WP_Filesystem() would pick FTP for root.
    $eventgallery_thumbnails = wp_get_upload_dir()['basedir'] . '/eventgallery_generated';
    if (is_dir($eventgallery_thumbnails) && !is_link($eventgallery_thumbnails)) {
        require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-base.php';
        require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-direct.php';
        $eventgallery_disk = new WP_Filesystem_Direct(null);
        // Not rmdir($folder, true): it follows a link into its target and empties it. A link is
        // removed as a file, as WordPressDisk::removeFolder() does.
        $eventgallery_remove = static function (string $folder) use (&$eventgallery_remove, $eventgallery_disk): void {
            // An unreadable folder stays: (array) false is [false], the child "$folder/" again.
            $eventgallery_entries = scandir($folder);
            if ($eventgallery_entries === false) {
                return;
            }
            foreach (array_diff($eventgallery_entries, ['.', '..']) as $eventgallery_entry) {
                $eventgallery_child = $folder . '/' . $eventgallery_entry;
                if (is_dir($eventgallery_child) && !is_link($eventgallery_child)) {
                    $eventgallery_remove($eventgallery_child);
                } else {
                    wp_delete_file($eventgallery_child);
                }
            }
            $eventgallery_disk->rmdir($folder);
        };
        $eventgallery_remove($eventgallery_thumbnails);
    }
}

delete_option('eventgallery_version');
delete_option('eventgallery_schema_error');
// What Event Gallery wrote down about its work (Platform\WordPressLogger).
delete_option('eventgallery_log');
// The pages which hold a list of events or one event, as the plugin read them from the
// content of the pages (Addresses\PlacementRegistry), the page "Galleries" it was told to
// make - the page itself stays, it is a page of the site -, and the signature of its rewrite
// rules (Addresses\Rules). The rules leave with the next save of the permalinks.
delete_option('eventgallery_placements');
delete_option('eventgallery_page_galleries');
delete_option('eventgallery_rules');
// The next moment a publishing window opens or closes, which tells when the sitemaps a plugin
// for search engines kept are out of date (Sitemap\Sitemaps).
delete_option('eventgallery_sitemap_until');
// The Download ID of the paid plugin, which its updater sends (Admin\LicenceScreens).
delete_option('eventgallery_download_id');

// The capabilities of Event Gallery, out of every role (Setup\Capabilities). The file runs
// without the autoloader of the plugin, and loads the class unless it is loaded already.
if (!class_exists(\Svenbluege\Eventgallery\WordPress\Setup\Capabilities::class, false)) {
    require __DIR__ . '/src/Setup/Capabilities.php';
}
\Svenbluege\Eventgallery\WordPress\Setup\Capabilities::revoke();

// Without the switch the tables stay, and with them the option which says which version they
// have (eventgallery_schema_version): a shop is not deleted by deleting a plugin.
