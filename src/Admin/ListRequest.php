<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Admin;

use Svenbluege\Component\Eventgallery\Administrator\Library\Backend\ListDefinition;
use Svenbluege\Component\Eventgallery\Administrator\Library\Backend\ListState;
use Svenbluege\Eventgallery\WordPress\Platform\Input;

defined('ABSPATH') || exit;

/**
 * The state of a list screen of the dashboard, from the address of its request (N5 of the
 * WordPress edition; architecture/wordpress-backend.md, "The list state"):
 *
 * - the search, the filters, the sort and the page are words of the address - `filter[...]`,
 *   `list[fullordering]`, `limitstart` -, read from what PHP received (filter_input(), so without
 *   the slashes of WordPress), and kept only as the state of the list takes them
 *   (Backend\ListState: a filter of the definition, a column of the definition, a start of 0 or
 *   more). A link, a bookmark and the back button of the browser keep a filtered list; nothing
 *   is kept in a session.
 * - the page size is the Screen Option *Number of items per page* of the list, the user meta
 *   `eventgallery_<view>_per_page` of the user (N15): 20 without one, at most 500. `limit` in the
 *   address changes nothing.
 *
 * A list screen asks for the Screen Option with `perPage` in its entry of Screens::SCREENS; the
 * filter `set-screen-option` stores what the user chose (saveOption()).
 */
final class ListRequest
{
    /** The page size of a user who chose none. */
    public const DEFAULT_PER_PAGE = 20;

    /** The largest page size a user can choose: a page of a list stays one request of the database. */
    public const MAX_PER_PAGE = 500;

    /** The user meta of the page size of a list, `eventgallery_events_per_page`. */
    public static function optionOf(string $view): string
    {
        if (!AdminRequest::isView($view)) {
            throw new \InvalidArgumentException('A list is named by its view in small letters.');
        }

        return 'eventgallery_' . $view . '_per_page';
    }

    /**
     * The state of a list from the request PHP received and the page size of the user.
     *
     * @param int|null $user the user; null for the one of the request
     */
    public static function current(ListDefinition $definition, ?int $user = null): ListState
    {
        return self::of($definition, self::wordsOfTheRequest(), self::perPage($definition->name, $user ?? get_current_user_id()));
    }

    /**
     * The state of a list of one page from the request PHP received: a list without the Screen
     * Option of the page size (the promotions).
     */
    public static function onePage(ListDefinition $definition): ListState
    {
        return self::of($definition, self::wordsOfTheRequest(), 0);
    }

    /**
     * The state of a list from the words a form of the list posted - the search tools stand
     * inside it -, on one page: what a task which answers with every row of the filter reads
     * (Export of the download log).
     */
    public static function posted(ListDefinition $definition): ListState
    {
        return self::of($definition, self::wordsOfTheRequest(INPUT_POST), 0);
    }

    /**
     * The state of a list from the words of a request and a page size.
     *
     * @param array<string, mixed> $words `filter`, `list` and `limitstart`, as the address has them
     */
    public static function of(ListDefinition $definition, array $words, int $perPage): ListState
    {
        return ListState::fromRequest($definition, [
            'filter' => $words['filter'] ?? [],
            'list' => $words['list'] ?? [],
            'limitstart' => $words['limitstart'] ?? 0,
        ], $perPage);
    }

    /**
     * The page size a user chose for a list in its Screen Options: 20 without a choice, at most
     * 500.
     */
    public static function perPage(string $view, int $user): int
    {
        $stored = $user > 0 ? get_user_meta($user, self::optionOf($view), true) : '';

        return self::size($stored) ?? self::DEFAULT_PER_PAGE;
    }

    /**
     * Asks WordPress for the Screen Option *Number of items per page* of a list, in its words,
     * on the screen of the request (on `load-` of the admin page).
     */
    public static function addScreenOption(string $view): void
    {
        add_screen_option('per_page', ['default' => self::DEFAULT_PER_PAGE, 'option' => self::optionOf($view)]);
    }

    /**
     * The filter `set-screen-option`: the page size of a list of Event Gallery as the user meta
     * stores it - a whole number from 1 to 500, a larger one 500; nothing for a value which is
     * no size. An option of another plugin is left as the filter got it.
     *
     * @param mixed  $keep   what the filter got: false, or what another filter said
     * @param string $option the user meta of the option
     * @param mixed  $value  what the user entered
     *
     * @return mixed the value to store; false stores nothing
     */
    public static function saveOption($keep, $option, $value)
    {
        if (!\is_string($option) || !preg_match('/^eventgallery_[a-z]{1,40}_per_page$/', $option)) {
            return $keep;
        }

        return self::size($value) ?? false;
    }

    /**
     * The words of the list in the address of the request, or in its body: the search and the
     * filters, the sort, the first row of the page.
     *
     * @param int $input INPUT_GET for the address, INPUT_POST for a posted form
     *
     * @return array<string, mixed>
     */
    private static function wordsOfTheRequest(int $input = INPUT_GET): array
    {
        $filter = Input::texts($input, 'filter');
        $list = Input::texts($input, 'list');
        $start = filter_input($input, 'limitstart', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);

        return [
            'filter' => \is_array($filter) ? $filter : [],
            'list' => \is_array($list) ? $list : [],
            'limitstart' => \is_int($start) ? $start : 0,
        ];
    }

    /** A page size: a whole number of 1 or more, at most MAX_PER_PAGE; null for anything else. */
    private static function size(mixed $value): ?int
    {
        if (\is_int($value)) {
            $size = $value;
        } elseif (\is_string($value) && preg_match('/^\s*\d{1,9}\s*$/', $value)) {
            $size = (int) $value;
        } else {
            return null;
        }

        return $size < 1 ? null : min($size, self::MAX_PER_PAGE);
    }
}
