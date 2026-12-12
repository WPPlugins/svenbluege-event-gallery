<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Helper;

defined('ABSPATH') || exit;

/**
 * The heading of a card of an event: one level below the title of the page or the section
 * it stands in. On a page of the component the page title is the h1, so a card is an h2; below
 * the eyebrow heading "Galleries" of a categories page, an h2 which the page prints when
 * subcategories stand above the events (categories/default, the maintainer's answer 55), a card
 * is an h3; in a module the title of the module is the h3 of Joomla's module chrome, so a card is
 * an h4 (concepts/frontend-design.md, "Lists", "Headings"). One decision for the two card
 * snippets.
 */
final class CardHeading
{
    /**
     * @param object $view the template's $this; its rendermode says "module" in a module, its
     *                     eventsBelowTitle that the events stand below the heading "Galleries"
     * @return string the tag name: h2 on a page, h3 below "Galleries", h4 in a module
     */
    public static function tag(object $view): string
    {
        if (isset($view->rendermode) && $view->rendermode === 'module') {
            return 'h4';
        }

        return empty($view->eventsBelowTitle) ? 'h2' : 'h3';
    }
}
