<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Frontend;

use Svenbluege\Component\Eventgallery\Site\Library\Page\PageResult;
use Svenbluege\Eventgallery\WordPress\Addresses\PageRequest;

defined('ABSPATH') || exit;

/**
 * A kind of page of the plugin: the list of events, the page of an event, the page of an
 * image, the event access page. Pages::TYPES holds them in the order they are asked; a new
 * page is a class of this kind and its line there.
 *
 * Every moment of a request which needs to know the page asks the same list (Pages::typeOf()):
 * who answers on `wp`, which template is rendered before the head, and what the shortcode or
 * block of a placement prints. The first type which answers a request is its page.
 */
interface PageType
{
    /** Whether the request is a page of this type. */
    public static function answers(PageRequest $request): bool;

    /**
     * The answer to the request, given on `wp` (PageRequest::answerWith()); null for a request
     * which is not this type's, or which this type leaves to WordPress.
     */
    public static function answer(PageRequest $request): ?PageResult;

    /**
     * The page of the request among the templates of the plugin (PageView::PAGES); a layout the
     * answer names replaces the part behind the slash (Pages::html()).
     */
    public static function templateFor(PageRequest $request): string;

    /**
     * What the shortcode or block of the placement prints for a request of this type: the page,
     * and the notes for who may edit the page.
     *
     * @return array{0: string, 1: string[]} the markup and the notes
     */
    public static function show(PageRequest $request): array;
}
