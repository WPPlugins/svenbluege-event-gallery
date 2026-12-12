<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Administrator\Library\Overview;

use Svenbluege\Component\Eventgallery\Site\Library\Container;

defined('ABSPATH') || exit;

/**
 * What the overview page of the backend links to, in groups. The page is the one place which
 * leads to every area: an area which gets a menu item or a view of its own belongs in here too.
 * See documentation_internal/concepts/backend-overview.md, "The groups".
 *
 * A group is a title key, an icon class and its items. An item is a label and a description
 * (language keys), an address, and:
 *
 * - `external`: the address is a web address which opens in a new window; else it is an internal
 *   address (index.php?option=...), plain with a bare "&", which the template turns into a URL
 *   of the platform;
 * - `extended`: an area the free version limits or lacks (it gets a badge there, `badgeTitle`
 *   says which of the two);
 * - `id`: lets the template add something to a single item (the events get the frontend preview
 *   and the guided tour, the articles the way to start);
 * - `area`: the area of the backend the item leads to (BackendViewContextInterface::AREAS). A
 *   platform which does not offer the area does not link it;
 * - `emphasis`: the keys of the words the description names in italics, where it has its
 *   placeholders (%1$s, %2$s): a translation holds no markup.
 */
final class OverviewGroups
{
    /**
     * The groups in their order, with the items the platform offers: an item whose area $offers
     * says no to is left out, and so is a group without items. Without $offers every item.
     *
     * @param callable(string): bool|null $offers whether the platform has an area
     *
     * @return array<int, array{title: string, icon: string, items: array<int, array<string, mixed>>}>
     */
    public static function groups(?callable $offers = null): array
    {
        $groups = [];
        foreach (self::all() as $group) {
            if ($offers !== null) {
                $group['items'] = array_values(array_filter($group['items'], static fn (array $item): bool => (bool) $offers($item['area'])));
            }
            if ($group['items'] !== []) {
                $groups[] = $group;
            }
        }

        return $groups;
    }

    /**
     * Every group with every item the user may use.
     *
     * @return array<int, array{title: string, icon: string, items: array<int, array<string, mixed>>}>
     */
    private static function all(): array
    {
        $view = static fn (string $name): string => 'index.php?option=com_eventgallery&view=' . $name;

        $item = static function (string $label, string $description, string $url, string $area, array $more = []): array {
            return $more + ['label' => $label, 'description' => $description, 'url' => $url, 'external' => false, 'extended' => false,
                'badgeTitle' => 'COM_EVENTGALLERY_EXTENDED_BADGE_TITLE', 'id' => '', 'area' => $area, 'emphasis' => []];
        };

        $helpUrl = Container::translator()->t('COM_EVENTGALLERY_HELP_URL');

        // the options of a component open with core.admin or core.options, not with core.manage
        // (com_config on Joomla), so whoever may not use the link does not get it. The GDPR
        // export asks for the same.
        $visitor = Container::identity()->current();
        $mayEditOptions = $visitor->may('core.admin') || $visitor->may('core.options');
        $optionsItems = $mayEditOptions
            ? [$item('COM_EVENTGALLERY_MENU_OPTIONS', 'COM_EVENTGALLERY_OVERVIEW_OPTIONS_DESC', 'index.php?option=com_config&view=component&component=com_eventgallery', 'options')]
            : [];
        // the look of the whole site, so the same permission; the free version shows the page
        // with the offer of Extended, the card with the badge
        $designItems = $mayEditOptions
            ? [$item('COM_EVENTGALLERY_SUBMENU_DESIGN', 'COM_EVENTGALLERY_SUBMENU_DESIGN_DESC', $view('design'), 'design', ['extended' => true, 'badgeTitle' => 'COM_EVENTGALLERY_EXTENDED_BADGE_TITLE_ONLY', 'id' => 'design'])]
            : [];
        $transferItems = $mayEditOptions
            ? [$item('COM_EVENTGALLERY_SUBMENU_TRANSFER', 'COM_EVENTGALLERY_OVERVIEW_TRANSFER_DESC', $view('transfer'), 'transfer', ['extended' => true, 'badgeTitle' => 'COM_EVENTGALLERY_EXTENDED_BADGE_TITLE_ONLY', 'id' => 'transfer'])]
            : [];
        $gdprItems = $mayEditOptions
            ? [$item('COM_EVENTGALLERY_SUBMENU_GDPR', 'COM_EVENTGALLERY_OVERVIEW_GDPR_DESC', $view('gdpr'), 'gdpr')]
            : [];

        return [
            [
                'title' => 'COM_EVENTGALLERY_OVERVIEW_GROUP_MAIN',
                'icon' => 'icon-image',
                'items' => [
                    $item('COM_EVENTGALLERY_SUBMENU_EVENTS', 'COM_EVENTGALLERY_SUBMENU_EVENTS_DESC', $view('events'), 'events', ['id' => 'events']),
                    // The content plugin has no view of its own, so this is where a site owner
                    // learns that it exists. The free version does not ship it at all.
                    $item('COM_EVENTGALLERY_OVERVIEW_ARTICLES', 'COM_EVENTGALLERY_OVERVIEW_ARTICLES_DESCRIPTION', $helpUrl . '/content-plugin', 'articles',
                        ['external' => true, 'extended' => true, 'badgeTitle' => 'COM_EVENTGALLERY_EXTENDED_BADGE_TITLE_ONLY', 'id' => 'articles',
                            // the names of the two editor buttons, in italics where the description has its placeholders
                            'emphasis' => ['COM_EVENTGALLERY_OVERVIEW_ARTICLES_BUTTON_EVENT', 'COM_EVENTGALLERY_OVERVIEW_ARTICLES_BUTTON_IMAGE']]),
                    $item('COM_EVENTGALLERY_SUBMENU_ORDERS', 'COM_EVENTGALLERY_SUBMENU_ORDERS_DESC', $view('orders'), 'orders'),
                    $item('COM_EVENTGALLERY_SALESSTATISTICS', 'COM_EVENTGALLERY_OVERVIEW_SALESSTATISTICS_DESC', $view('salesstatistics'), 'salesstatistics'),
                    $item('COM_EVENTGALLERY_SUBMENU_DOWNLOADLOG', 'COM_EVENTGALLERY_SUBMENU_DOWNLOADLOG_DESC', $view('downloadlog'), 'downloadlog'),
                    $item('COM_EVENTGALLERY_SUBMENU_MESSAGES', 'COM_EVENTGALLERY_OVERVIEW_MESSAGES_DESC', $view('messages'), 'messages'),
                ],
            ],
            [
                'title' => 'COM_EVENTGALLERY_OVERVIEW_GROUP_CONFIGURATION',
                'icon' => 'icon-cogs',
                'items' => array_merge($optionsItems, $designItems, [
                    $item('COM_EVENTGALLERY_SUBMENU_CATEGORIES', 'COM_EVENTGALLERY_SUBMENU_CATEGORIES_DESC', 'index.php?option=com_categories&view=categories&extension=com_eventgallery', 'categories'),
                    $item('COM_EVENTGALLERY_SUBMENU_S3ACCOUNTS', 'COM_EVENTGALLERY_SUBMENU_S3ACCOUNTS_DESC', $view('s3accounts'), 's3accounts'),
                    $item('COM_EVENTGALLERY_SUBMENU_GOOGLEPHOTOSACCOUNTS', 'COM_EVENTGALLERY_SUBMENU_GOOGLEPHOTOSACCOUNTS_DESC', $view('googlephotosaccounts'), 'googlephotosaccounts', ['extended' => true]),
                    $item('COM_EVENTGALLERY_SUBMENU_FLICKRACCOUNTS', 'COM_EVENTGALLERY_SUBMENU_FLICKRACCOUNTS_DESC', $view('flickraccounts'), 'flickraccounts', ['extended' => true]),
                    $item('COM_EVENTGALLERY_SUBMENU_WATERMARKS', 'COM_EVENTGALLERY_SUBMENU_WATERMARKS_DESC', $view('watermarks'), 'watermarks'),
                ]),
            ],
            [
                'title' => 'COM_EVENTGALLERY_OVERVIEW_GROUP_TOOLS',
                'icon' => 'icon-tools',
                'items' => array_merge([
                    $item('COM_EVENTGALLERY_SUBMENU_SYNC_DATABASE', 'COM_EVENTGALLERY_OVERVIEW_SYNC_DATABASE_DESC', $view('sync'), 'sync'),
                    $item('COM_EVENTGALLERY_SUBMENU_THUMBNAILGENERATOR', 'COM_EVENTGALLERY_OVERVIEW_THUMBNAILGENERATOR_DESC', $view('thumbnailgenerator'), 'thumbnailgenerator'),
                    $item('COM_EVENTGALLERY_SUBMENU_CLEAR_CACHE', 'COM_EVENTGALLERY_OVERVIEW_CLEAR_CACHE_DESC', $view('cache'), 'cache'),
                    $item('COM_EVENTGALLERY_SUBMENU_SYSTEMCHECK', 'COM_EVENTGALLERY_OVERVIEW_SYSTEMCHECK_DESC', $view('systemcheck'), 'systemcheck'),
                ], $gdprItems, $transferItems),
            ],
            [
                'title' => 'COM_EVENTGALLERY_OVERVIEW_GROUP_ORDER',
                'icon' => 'icon-cart',
                'items' => [
                    $item('COM_EVENTGALLERY_SUBMENU_IMAGETYPES', 'COM_EVENTGALLERY_SUBMENU_IMAGETYPES_DESC', $view('imagetypes'), 'imagetypes'),
                    $item('COM_EVENTGALLERY_SUBMENU_IMAGETYPEGROUPS', 'COM_EVENTGALLERY_SUBMENU_IMAGETYPEGROUPS_DESC', $view('imagetypegroups'), 'imagetypegroups'),
                    $item('COM_EVENTGALLERY_SUBMENU_IMAGETYPESETS', 'COM_EVENTGALLERY_SUBMENU_IMAGETYPESETS_DESC', $view('imagetypesets'), 'imagetypesets'),
                    $item('COM_EVENTGALLERY_SUBMENU_ORDERSTATUSES', 'COM_EVENTGALLERY_SUBMENU_ORDERSTATUSES_DESC', $view('orderstatuses'), 'orderstatuses'),
                    $item('COM_EVENTGALLERY_SUBMENU_SURCHARGES', 'COM_EVENTGALLERY_SUBMENU_SURCHARGES_DESC', $view('surcharges'), 'surcharges'),
                    $item('COM_EVENTGALLERY_SUBMENU_PROMOTIONS', 'COM_EVENTGALLERY_SUBMENU_PROMOTIONS_DESC', $view('promotions'), 'promotions'),
                    $item('COM_EVENTGALLERY_SUBMENU_SHIPPINGMETHODS', 'COM_EVENTGALLERY_SUBMENU_SHIPPINGMETHODS_DESC', $view('shippingmethods'), 'shippingmethods'),
                    $item('COM_EVENTGALLERY_SUBMENU_PAYMENTMETHODS', 'COM_EVENTGALLERY_SUBMENU_PAYMENTMETHODS_DESC', $view('paymentmethods'), 'paymentmethods'),
                    $item('COM_EVENTGALLERY_SUBMENU_EMAILTEMPLATES', 'COM_EVENTGALLERY_SUBMENU_EMAILTEMPLATES_DESC', $view('emailtemplates'), 'emailtemplates'),
                ],
            ],
            [
                'title' => 'COM_EVENTGALLERY_OVERVIEW_GROUP_HELP',
                'icon' => 'icon-question-circle',
                'items' => [
                    // the manual itself; the page which only linked it is gone
                    $item('COM_EVENTGALLERY_SUBMENU_DOCUMENTATION', 'COM_EVENTGALLERY_SUBMENU_DOCUMENTATION_DESC', $helpUrl, 'help', ['external' => true]),
                    $item('COM_EVENTGALLERY_GETTING_STARTED_HEADLINE', 'COM_EVENTGALLERY_OVERVIEW_GETTING_STARTED_DESC', 'https://www.youtube.com/watch?v=thBzzk-LTl4', 'help', ['external' => true]),
                    $item('COM_EVENTGALLERY_SUPPORT_TRACKER', 'COM_EVENTGALLERY_OVERVIEW_SUPPORT_DESC', 'https://www.svenbluege.de/support', 'help', ['external' => true]),
                    $item('COM_EVENTGALLERY_OVERVIEW_WEBSITE', 'COM_EVENTGALLERY_OVERVIEW_WEBSITE_DESC', 'https://www.svenbluege.de', 'help', ['external' => true]),
                    $item('COM_EVENTGALLERY_NEWSLETTER_TITLE', 'COM_EVENTGALLERY_OVERVIEW_NEWSLETTER_DESC', 'https://eepurl.com/dt-rfH', 'help', ['external' => true]),
                ],
            ],
        ];
    }
}
