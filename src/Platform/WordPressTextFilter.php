<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Platform;

use Svenbluege\Component\Eventgallery\Site\Library\Port\TextFilterInterface;

defined('ABSPATH') || exit;

/**
 * The text filter on WordPress: the function WordPress has for a text of several lines which
 * comes from outside, the one it has for the words of a text with markup, and the filter of
 * the content of a post for a text an editor wrote, which a page shows with its markup.
 */
final class WordPressTextFilter implements TextFilterInterface
{
    /**
     * sanitize_textarea_field(): every tag is removed, a script or a style with what it
     * holds, and a `<` which opens no tag is written as an entity. Line breaks stay, the
     * spaces around the text go. A text which is no UTF-8 comes back empty, and a percent
     * sign followed by two hexadecimal digits (`%3C`) is removed - a title has that next to
     * never.
     */
    public function plain(string $text): string
    {
        return (string) sanitize_textarea_field($text);
    }

    /**
     * wp_strip_all_tags(): PHP's strip_tags() after a script or a style element went with
     * what it holds, and without the white space around the text. Line breaks inside the text
     * stay, no entity is decoded or written, and a `<` which opens no tag stays.
     */
    public function withoutTags(string $text): string
    {
        return (string) wp_strip_all_tags($text);
    }

    /**
     * wp_kses_post(): the text as it is written, without what WordPress takes out of the
     * content of a post - the tags of a script, a style or a frame (what stood between them
     * stays, as text), the handler of an event, the scheme of an address which runs a script.
     * The words and the markup of an editor stay as they are: no paragraph is made of a line
     * break, no quote is curled, no tag is closed for the editor. A `&` which starts no entity
     * comes back as one. What the filter makes of a text which is no markup - "a < b and 5 > 3"
     * reads as a tag to it - is its own business, as for every text WordPress prints.
     *
     * Nothing else runs over it. No shortcode: a text of an event which holds [eventgallery]
     * would show an event inside the text of an event, and its own inside itself. No
     * the_content: the filters of other plugins put share buttons and related posts below
     * whatever passes it. The context, which tells a plugin of Joomla what the text is, has
     * nobody to tell here
     * (source/documentation_internal/decisions/output-contract.md).
     */
    public function prepared(string $text, string $context): string
    {
        return (string) wp_kses_post($text);
    }

    /**
     * wp_kses_post(), which the build writes where a template says richText(): the title and
     * the caption of an image reach the lightbox with what they reach a page with. Nothing of
     * the plugin writes a title with markup yet - what an image says about itself is stored
     * without (plain()) -, so today this is what stands between the lightbox and a row
     * somebody wrote another way.
     */
    public function richText(string $text): string
    {
        return (string) wp_kses_post($text);
    }

    /**
     * wp_kses_post(), the filter of the content of a post, for a text an editor saves in a form
     * of the dashboard (the title and the text of an event, D24 of the WordPress edition): a
     * script, the handler of an event and an address which runs a script are not stored.
     */
    public function stored(string $text): string
    {
        return (string) wp_kses_post($text);
    }
}
