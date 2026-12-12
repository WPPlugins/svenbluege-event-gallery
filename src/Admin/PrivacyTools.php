<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Admin;

use Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface;
use Svenbluege\Component\Eventgallery\Administrator\Library\Gdpr\PersonalData;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Eventgallery\WordPress\Platform\WordPressMemberAddresses;
use Svenbluege\Eventgallery\WordPress\Platform\WordPressTranslator;

defined('ABSPATH') || exit;

/**
 * Event Gallery in the privacy tools of WordPress - Tools > Export Personal Data and Erase
 * Personal Data (concepts/gdpr.md, "On WordPress"). WordPress checks the request and the
 * capability of its tools before it calls the two callbacks, in admin-ajax.php, where the
 * translator does not read the language file of the backend by itself: both speak in its keys.
 *
 * - The exporter hands out what the page GDPR exports (Library\Gdpr\PersonalData::export()):
 *   a group per section, an item per cart, order, user, report and download.
 * - The eraser removes the member address of the account with the address (the user meta of
 *   Platform\WordPressMemberAddresses), the carts with the address and the address of the image
 *   reports. The orders stay - the shop needs them for its books - and WordPress gets the sentence
 *   why; the download log stays as well, it is cleared as a whole on Joomla too.
 */
final class PrivacyTools
{
    /** The key of the exporter and of the eraser among those of WordPress. */
    public const KEY = 'eventgallery';

    /** The group ids of the sections of the export, in its order. */
    private const GROUPS = ['carts', 'orders', 'users', 'image-reports', 'downloads'];

    public static function register(): void
    {
        add_filter('wp_privacy_personal_data_exporters', [self::class, 'exporters']);
        add_filter('wp_privacy_personal_data_erasers', [self::class, 'erasers']);
        add_action('admin_init', [self::class, 'policy']);
    }

    /**
     * The section of Event Gallery in the privacy policy guide (Settings > Privacy > Policy Guide):
     * a hint with the link to the chapter GDPR of the manual, no text to copy into a policy
     * (concepts/gdpr.md, "On WordPress"). WordPress wants the call on admin_init.
     */
    public static function policy(): void
    {
        self::inTheBackend(static function (): array {
            $translator = Container::translator();
            $link = '<a href="' . esc_url($translator->t('COM_EVENTGALLERY_HELP_URL') . '/gdpr') . '">'
                . esc_html($translator->t('COM_EVENTGALLERY_GDPR_WORDPRESS_PRIVACY_POLICY_GUIDE_LINK')) . '</a>';
            $sentence = esc_html($translator->t('COM_EVENTGALLERY_GDPR_WORDPRESS_PRIVACY_POLICY_GUIDE'));

            wp_add_privacy_policy_content('Event Gallery', '<p class="privacy-policy-tutorial">' . str_replace('%s', $link, $sentence) . '</p>');

            return [];
        });
    }

    /**
     * @param array<string, array> $exporters
     * @return array<string, array>
     */
    public static function exporters($exporters): array
    {
        $exporters = (array) $exporters;
        $exporters[self::KEY] = ['exporter_friendly_name' => 'Event Gallery', 'callback' => [self::class, 'export']];

        return $exporters;
    }

    /**
     * @param array<string, array> $erasers
     * @return array<string, array>
     */
    public static function erasers($erasers): array
    {
        $erasers = (array) $erasers;
        $erasers[self::KEY] = ['eraser_friendly_name' => 'Event Gallery', 'callback' => [self::class, 'erase']];

        return $erasers;
    }

    /**
     * The data of the address as groups of WordPress: the name of a section is the label of its
     * group. Everything in one page.
     *
     * shortcut: one page for every row of the address; page by the rows when an address holds thousands of them
     *
     * @return array{data: array<int, array{group_id: string, group_label: string, item_id: string, data: array<int, array{name: string, value: string}>}>, done: bool}
     */
    public static function export($email, $page = 1): array
    {
        return self::inTheBackend(static fn (): array => self::exportOf(trim((string) $email)));
    }

    private static function exportOf(string $email): array
    {
        $data = [];
        if (PersonalData::isEmail($email)) {
            $i = 0;
            foreach ((new PersonalData())->export($email) as $label => $items) {
                $group = 'eventgallery-' . self::GROUPS[$i++];
                foreach ($items as $n => $item) {
                    $data[] = [
                        'group_id' => $group,
                        'group_label' => (string) $label,
                        'item_id' => $group . '-' . $n,
                        'data' => array_map(static fn ($name, $value): array => ['name' => (string) $name, 'value' => self::value($value)], array_keys($item), $item),
                    ];
                }
            }
        }

        return ['data' => $data, 'done' => true];
    }

    /**
     * Removes the personal data of the address which nobody needs to keep, and names the orders,
     * which stay. Everything in one page.
     *
     * @return array{items_removed: bool, items_retained: bool, messages: string[], done: bool}
     */
    public static function erase($email, $page = 1): array
    {
        return self::inTheBackend(static fn (): array => self::eraseOf(trim((string) $email)));
    }

    private static function eraseOf(string $email): array
    {
        if (!PersonalData::isEmail($email)) {
            return ['items_removed' => false, 'items_retained' => false, 'messages' => [], 'done' => true];
        }

        $removed = 0;
        $user = get_user_by('email', $email);
        if ($user instanceof \WP_User) {
            foreach (WordPressMemberAddresses::META as $key) {
                $removed += delete_user_meta($user->ID, $key) ? 1 : 0;
            }
        }
        $data = new PersonalData();
        $removed += $data->deleteCarts($email);
        $removed += $data->removeAddressOfReports($email);

        $retained = self::orders($email) > 0;

        return [
            'items_removed' => $removed > 0,
            'items_retained' => $retained,
            'messages' => $retained ? [Container::translator()->t('COM_EVENTGALLERY_GDPR_ERASER_ORDERS_RETAINED')] : [],
            'done' => true,
        ];
    }

    /** Runs the callback with the language file of the backend answering first. */
    private static function inTheBackend(callable $callback): array
    {
        $translator = Container::translator();

        return $translator instanceof WordPressTranslator ? $translator->withTheBackend($callback) : $callback();
    }

    /** The number of orders with the address. */
    private static function orders(string $email): int
    {
        $db = Container::get(DatabaseInterface::class);

        return (int) $db->setQuery($db->getQuery(true)
            ->select('COUNT(*)')
            ->from($db->quoteName('#__eventgallery_order'))
            ->where($db->quoteName('email') . ' = :email')
            ->bind(':email', $email))->loadResult();
    }

    /**
     * A value of the export as the text of a field: a nested value (an address, a method) as
     * lines of "Label: value". The table of WordPress allows <br> in a value, so each line is
     * escaped here and the lines are joined by it.
     */
    private static function value(mixed $value): string
    {
        if (!\is_array($value)) {
            return \is_scalar($value) || $value === null ? (string) $value : (string) wp_json_encode($value);
        }

        $lines = [];
        foreach ($value as $name => $part) {
            $lines[] = esc_html($name . ': ' . (\is_scalar($part) || $part === null ? (string) $part : (string) wp_json_encode($part)));
        }

        return implode('<br>', $lines);
    }
}
