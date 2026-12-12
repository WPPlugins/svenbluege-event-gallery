<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Port;

defined('ABSPATH') || exit;

/**
 * Rules of a stylesheet which the application writes while it renders a page - and which
 * therefore cannot stand in a stylesheet of the bundle: the columns the breakpoint editor of
 * the options sets for a list, per width of the window and scoped to the container of the page
 * part which renders the list (Common\CSSRenderer::rulesIn()).
 *
 * A template hands them over with $this->showBreakpoints() of the view context. How they reach
 * the page is the platform's: no template and no shared class prints a style element
 * (documentation_internal/concepts/output-contract.md, "The style of the breakpoints").
 *
 * - Joomla prints them where the template stands, as one style element in front of the list -
 *   what the snippets printed themselves until 7.0.0 (Platform\Joomla\JoomlaPageStyles).
 * - WordPress hands them to its enqueue API, as inline styles of the stylesheet of the bundle
 *   (the adapter of the plugin, Platform\WordPressPageStyles): in the head when they arrive
 *   before it, at the end of the body when a tag hands them over while the content is
 *   rendered. A platform like that wants to know the rules before it renders, and the rules of
 *   the lists of a tag depend on the options alone: ContentTag\TagContext::breakpointRules().
 */
interface PageStylesInterface
{
    /**
     * Hands rules to the page. The text is CSS, without a tag around it; the caller
     * guarantees that it holds nothing but selectors of the application and numbers.
     */
    public function show(string $css): void;
}
