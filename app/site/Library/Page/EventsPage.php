<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Page;

defined('ABSPATH') || exit;

/**
 * The page of the events: the list a placement shows, cut to the page of the request, with
 * its paging and what the page tells the document. It is the data preparation of
 * Site\View\Events\HtmlView of the Joomla component as a class which names no platform
 * (PageResult says what a page assembler is).
 *
 * The answer is always a Render which leaves the layout of the request alone (the page has
 * one layout, `default`, and the layout of the list is an option). Its properties are what
 * `tmpl/events/default.php` and its snippets read:
 *
 * - `config`: the configuration of the placement;
 * - `currentItemid`: the id of the placement, which the addresses of the page carry;
 * - `entries`: the events of the page (Folder[]);
 * - `paging`: the paging of the list (View\Paging).
 *
 * Two things a platform may do its own way it does in the source it hands in
 * (EventsPageSourceInterface); without one shared code does them (EventsPageSource):
 *
 * - the list: the events the visitor may see in their order, all of them. Joomla hands in the
 *   events model, which keeps the list in the cache of Joomla;
 * - the paging: which page of the list the request asks for, and the address of every page.
 *   Joomla hands in its own pagination with its links (View\EventPagination::pagingOf()).
 *   The page of the events never reads the request itself: a platform whose addresses count
 *   pages (WordPress, `.../page/3/`) hands in a paging which knows that.
 */
final class EventsPage
{
    private EventsPageSourceInterface $source;

    /**
     * @param EventsPageSourceInterface|null $source the list and the paging of the platform;
     *        shared code's without one
     */
    public function __construct(?EventsPageSourceInterface $source = null)
    {
        $this->source = $source ?? new EventsPageSource();
    }

    public function assemble(Placement $placement): PageResult
    {
        $config = $placement->configuration();

        // the whole list for the paging, then the events of the page the paging settled on (a
        // start beyond the end lands on the last page)
        $all = $this->source->events($config);
        $size = max(0, (int) $config->getEventsList()->getMaxEventsPerPage());
        $paging = $this->source->paging(count($all), $size, $placement);
        $entries = array_slice($all, $paging->start(), $paging->pageSize() > 0 ? $paging->pageSize() : null);

        return new Render(null, [
            'config' => $config,
            'currentItemid' => $placement->id(),
            'paging' => $paging,
            'entries' => $entries,
        ], $this->head($placement));
    }

    /**
     * What the page says about itself is what the placement says: its title - which is the
     * heading of the page as well, where the request has a page of its own -, its
     * description, its keywords and its robots. The platform adds the name of the site to
     * the title; a placement without a title leaves the name of the site.
     */
    private function head(Placement $placement): Head
    {
        $config = $placement->configuration();
        $options = $config->getMenuItem();

        if ($placement->hasPage()) {
            $config->set('page_heading', $options->getPageTitle());
        }

        $head = new Head();
        $title = $options->getPageTitle();
        $head->setTitle(empty($title) ? '' : (string) $title);

        if ($options->getMetaDescription()) {
            $head->setDescription((string) $options->getMetaDescription());
        }
        if ($options->getMetaKeywords()) {
            $head->setMeta('keywords', (string) $options->getMetaKeywords());
        }
        if ($options->getRobots()) {
            $head->setMeta('robots', (string) $options->getRobots());
        }

        return $head;
    }
}
