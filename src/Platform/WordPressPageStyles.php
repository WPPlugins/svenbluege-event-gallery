<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Platform;

use Svenbluege\Component\Eventgallery\Site\Library\Port\PageStylesInterface;
use Svenbluege\Component\Eventgallery\Site\Library\View\PageAssets;
use Svenbluege\Eventgallery\WordPress\Frontend\Assets;

defined('ABSPATH') || exit;

/**
 * The rules a template hands to the page, on WordPress: the columns the breakpoint editor
 * sets for a list (Port\PageStylesInterface). They go through the enqueue API, as inline
 * styles of the stylesheet of the bundle - the plugin prints no style element of its own
 * (Joomla prints one where the list stands, Platform\Joomla\JoomlaPageStyles).
 *
 * Where WordPress prints them depends on when they arrive:
 *
 * - before the stylesheet of the bundle is printed: behind it, in one style element with its
 *   other inline styles. That is the head for rules which are handed over before the head
 *   (Frontend\Tags::enqueue(), which knows the rules of a tag from the options of the site),
 *   and the end of the body for a page which loads the bundle from its content;
 * - after the stylesheet was printed - a tag in the content of a page whose bundle stands in
 *   the head, with rules nobody handed over before: in a style of their own (LATE), which
 *   WordPress prints with the late styles at the end of the body. The list has the columns
 *   of the stylesheet until then.
 *
 * Rules which were handed over are not added a second time: three tags of a page hand over
 * the same rules three times.
 */
final class WordPressPageStyles implements PageStylesInterface
{
    /** The handle of the rules which arrive after the stylesheet of the bundle was printed. */
    public const LATE = Assets::HANDLE . '-late';

    public function show(string $css): void
    {
        $css = trim($css);
        if ($css === '') {
            return;
        }

        // rules for a list mean a page which shows one: it needs the bundle
        Assets::enqueue();

        $stylesheet = Assets::handle(PageAssets::STYLESHEET);
        if (self::has($stylesheet, $css)) {
            return;
        }
        if (!wp_style_is($stylesheet, 'done')) {
            wp_add_inline_style($stylesheet, $css);

            return;
        }

        if (!wp_style_is(self::LATE, 'registered')) {
            // a style without a file: WordPress prints its inline rules alone
            wp_register_style(self::LATE, false, [], EVENTGALLERY_VERSION);
        }
        if (!self::has(self::LATE, $css)) {
            wp_add_inline_style(self::LATE, $css);
        }
        wp_enqueue_style(self::LATE);
    }

    /** Whether a style has these rules among its inline styles already. */
    private static function has(string $handle, string $css): bool
    {
        return \in_array($css, (array) wp_styles()->get_data($handle, 'after'), true);
    }
}
