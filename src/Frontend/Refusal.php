<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Frontend;

defined('ABSPATH') || exit;

/**
 * Something a tag asked for which the plugin cannot do: a value, no text. Whoever shows a tag
 * - the shortcode - makes the notice a manager of the site reads from it, and decides where it
 * stands; a visitor is never shown one (Tags, TagOutput).
 *
 * The plugin gets the application slice by slice, and a tag can ask for what has not come - an
 * event on Flickr or on a shared page - or for what the site does not have: a page which shows the event. Such a tag is not rendered another way without a
 * word - it is refused, and the refusal says which attribute it was and why.
 */
final class Refusal
{
    /** The tag lacks an attribute it cannot do without: `event`, and `file` for an image. */
    public const MISSING = 'missing';

    /**
     * The value links the page of an event, and no page of the site shows the event: an
     * event has its address below a placement page (Tags::hasAPage()). `mode=link` and
     * `linkmode=link`.
     */
    public const EVENT_PAGE = 'event_page';

    /**
     * The event is protected, and the tag shows the locked placeholder - without the link to
     * the page of the event, where a visitor would enter the password: no page of the site
     * shows the event. The one refusal which comes with markup.
     */
    public const LOCKED_LINK = 'locked_link';

    /**
     * Rendering the tag reached a class of the application which has not moved into the
     * plugin (Plugin::notInThePlugin()): an event on Flickr or on a shared page is one.
     * $detail names the class.
     */
    public const NOT_IN_THE_PLUGIN = 'not_in_the_plugin';

    /**
     * @param string $reason    one of the constants of this class
     * @param string $attribute the attribute of the tag the refusal is about
     * @param string $value     the value the tag gave it; '' for an attribute which is missing
     * @param string $detail    what a reason adds: the class which is not in the plugin
     */
    public function __construct(
        public readonly string $reason,
        public readonly string $attribute = '',
        public readonly string $value = '',
        public readonly string $detail = ''
    ) {
    }
}
