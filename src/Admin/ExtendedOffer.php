<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Admin;

use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Eventgallery\WordPress\Platform\WordPressTranslator;

defined('ABSPATH') || exit;

/**
 * The offer of Event Gallery Extended in the free plugin (concepts/editions.md, "On WordPress"):
 * the banner and the badges of the overview, the line below the payment and the shipping methods,
 * and the link in the row of the plugin on Plugins. Every place leads to the comparison of the
 * editions on svenbluege.de. Only on pages of the plugin and in its own row, never as a notice of
 * the dashboard: guideline 11 of WordPress.org. The paid plugin shows none of it.
 */
final class ExtendedOffer
{
    /** The comparison of the editions on the website, the one address every place of the offer uses. */
    public const COMPARE_URL = 'https://www.svenbluege.de/wordpress-event-gallery#compare';

    /**
     * The benefits of the banner, what the paid plugin adds on WordPress: the keys of the
     * sentences, each with its `_LEAD` in bold (admin/tmpl/snippets/overview/extended.php).
     */
    public const BENEFITS = [
        'COM_EVENTGALLERY_OVERVIEW_BENEFIT_PAYMENT',
        'COM_EVENTGALLERY_OVERVIEW_BENEFIT_DOWNLOADS',
        'COM_EVENTGALLERY_OVERVIEW_BENEFIT_STORAGE',
        'COM_EVENTGALLERY_OVERVIEW_BENEFIT_TRANSFER',
        'COM_EVENTGALLERY_OVERVIEW_BENEFIT_BLOCKS',
    ];

    /** Whether the plugin shows the offer: the free plugin, never the paid one. */
    public static function shown(): bool
    {
        return !Container::features()->extended();
    }

    /** The link to the comparison in the row of the free plugin on the page Plugins. */
    public static function register(): void
    {
        if (self::shown()) {
            add_filter('plugin_action_links_' . plugin_basename(EVENTGALLERY_PLUGIN_FILE), [self::class, 'actionLinks']);
        }
    }

    /**
     * @param array<string, string> $links the links of the row
     *
     * @return array<string, string>
     */
    public static function actionLinks($links): array
    {
        return (array) $links + ['extended' => '<a href="' . esc_url(self::COMPARE_URL) . '" target="_blank" rel="noopener">' . esc_html(self::backendText('COM_EVENTGALLERY_EXTENDED_UPGRADE')) . '</a>'];
    }

    /** A text of the backend on a page of the dashboard which is not ours (Plugins). */
    public static function backendText(string $key): string
    {
        $translator = Container::translator();

        return $translator instanceof WordPressTranslator ? (string) $translator->withTheBackend(static fn (): string => $translator->t($key)) : $translator->t($key);
    }
}
