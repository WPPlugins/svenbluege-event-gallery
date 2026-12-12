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
 * What a tag gives whoever shows it (Tags::event(), Tags::image()): the markup for every
 * visitor, and what the plugin could not do of what the tag asked for.
 *
 * - $html is what the page shows: the images, a text of the event, the locked placeholder -
 *   or nothing, for an event nobody may see, an event which does not exist, and a tag which
 *   was refused. Every value in it is escaped: the templates escape where they print, a text
 *   an editor wrote went through the filter of WordPress.
 * - $refusals is for a manager of the site and for nobody else. Empty when the tag was
 *   rendered as it was written.
 *
 * A tag which was refused has no markup; the one refusal which comes with markup is the
 * locked placeholder without its link (Refusal::LOCKED_LINK).
 */
final class TagOutput
{
    /**
     * @param string    $html     the markup, '' for nothing
     * @param bool      $block    whether the markup is a block - the images of an event, a
     *                            text with paragraphs, a figure - or nothing, and not a part
     *                            of a line of text (ContentTag\TagResult)
     * @param Refusal[] $refusals what the plugin could not do
     */
    public function __construct(
        public readonly string $html,
        public readonly bool $block = true,
        public readonly array $refusals = []
    ) {
    }

    /** A tag which is not rendered, with the reasons. */
    public static function refused(Refusal ...$refusals): self
    {
        return new self('', true, $refusals);
    }

    /** Whether the tag was not rendered because of what it asked for. */
    public function isRefused(): bool
    {
        return $this->html === '' && $this->refusals !== [];
    }
}
