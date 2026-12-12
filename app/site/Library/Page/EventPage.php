<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Page;

use Svenbluege\Component\Eventgallery\Site\Library\Access\ImageAccess;
use Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Database\Localizablestring;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FolderFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\Folder;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\FolderProtection;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\OpenGraph;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\Route;

defined('ABSPATH') || exit;

/**
 * The page of an event: its images in one of the six layouts, with the paging, the way back to
 * the list it was opened from, and what the page tells the document. It is the data
 * preparation of Site\View\Event\HtmlView of the Joomla component as a class which names no
 * platform (PageResult says what a page assembler is).
 *
 * The request names the event (`folder`), a category it was opened in (`catid`) and, after a
 * password form, a password; the layout is the one the page is asked for (see the
 * constructor). The answers:
 *
 * | The request                                              | Answer                              |
 * |----------------------------------------------------------|-------------------------------------|
 * | a category which is not published                        | NotFound                            |
 * | no such event, or one which is not published             | NotFound                            |
 * | an event which is not in the category of the request     | NotFound                            |
 * | a visitor who may not see the event                      | what AccessGate answers: a Redirect to the password page or the login, a Refused (`noaccess`, 403) |
 * | a password in the address of an event the visitor may see | Redirect to the address without it |
 * | anything else                                            | Render                              |
 *
 * The page of a refused visitor holds the options of the page (`config`, `currentItemid`,
 * `catid`, `category`) beside its ways out and nothing of the event: no images, no pathway, no
 * title, no description, no Open Graph tags, no hit.
 *
 * The page of a protected event - one with a password, or one not everybody may see - says
 * `noindex, follow` to the visitor who is in, in every layout and on every page of its
 * paging, whatever the placement says about robots (ProtectedEvent).
 *
 * The properties of a Render are what the layouts of `tmpl/event` and their snippets read:
 *
 * - `config`: the configuration of the placement;
 * - `currentItemid`: the id of the placement, which the addresses of the page carry;
 * - `catid`: the category of the request, `root` for none;
 * - `category`: that category as the platform knows it, null where it knows none;
 * - `paging`: the paging of the images (View\Paging), with the page sizes a visitor may choose;
 * - `entries`: the images of the page (File[]) - all of them for the layout `ajaxpaging` and
 *   where the option "Use event paging" is off -, `entriesCount` their number;
 * - `folder`: the event;
 * - `backLink`: the plain address of the page of the list the event stands on, for the back
 *   button; '' while the option "Show back button" is off or the placement is no list.
 *
 * The layout of the answer is the layout the templates are looked up by. Where an option of
 * Joomla names it with the template whose overrides apply (`_:imagelist`,
 * `cassiopeia:grid`) the answer keeps that part in front (Joomla's view takes both from it);
 * layoutName() is the name alone.
 *
 * What a platform may do its own way it does in the source it hands in
 * (EventPageSourceInterface); without one shared code does it (EventPageSource):
 *
 * - the paging: which page of the images the request asks for, at which size, and the
 *   address of every page and size. The size a visitor chose is the platform's
 *   (Port\ApplicationInterface::pageSize());
 * - the images of the page;
 * - the list the event stands in, for the back button: the events of the placement, all of
 *   them. Joomla hands in the events model, which keeps the list in the cache of Joomla.
 *
 * The category of the request, the categories below it and the steps of the breadcrumbs which
 * lead to the category of the event are the taxonomy of the platform (Port\TaxonomyInterface).
 * Where it knows no category, an address which names one the event is not in is not found,
 * and the breadcrumbs name the event only.
 *
 * The password a form sent is not this class's: EventUnlock answers it before the page is
 * assembled.
 */
final class EventPage
{
    /** The layouts whose images are shuffled where the options or the event say so. */
    private const SHUFFLED_LAYOUTS = ['ajaxpaging', 'imagelist', 'grid', 'tiles'];

    private ?string $layout;

    private EventPageSourceInterface $source;

    /**
     * @param string|null $layout the layout the page is asked for, by its name (`default`,
     *        `grid`, ...). Joomla hands in the layout of its view - which is the layout of the
     *        request unless a caller set another one; without one it is `layout` of the
     *        request, `default` where the request names none
     * @param EventPageSourceInterface|null $source the paging, the images and the list of the
     *        platform; shared code's without one
     */
    public function __construct(?string $layout = null, ?EventPageSourceInterface $source = null)
    {
        $this->layout = $layout;
        $this->source = $source ?? new EventPageSource();
    }

    public function assemble(Placement $placement): PageResult
    {
        $request = Container::application();
        $translator = Container::translator();
        $config = $placement->configuration();

        [$template, $layout] = $this->layoutOf($placement);

        // the category the event was opened in: none and 0 are the root
        $catid = $request->inputInt('catid', null);
        if ($catid == 0) {
            $catid = 'root';
        }
        $category = Container::taxonomy()->category($catid === 'root' ? 0 : (int) $catid);
        if ($category != null && $category->published != 1) {
            return new NotFound($translator->t('JGLOBAL_CATEGORY_NOT_FOUND'));
        }

        // the layout `default` was renamed to `pageable` and is the image list since
        if ($layout === 'default') {
            $layout = 'imagelist';
        }

        $folder = FolderFactory::getInstance()->getFolder($request->inputString('folder', ''));
        if (!is_object($folder) || $folder->isPublished() != 1) {
            return new NotFound($translator->t('COM_EVENTGALLERY_EVENT_NO_PUBLISHED_MESSAGE'));
        }

        if ($catid != 'root' && $folder->getCategoryId() != $catid && !$this->isBelow($folder, $catid, $config)) {
            return new NotFound($translator->t('COM_EVENTGALLERY_EVENT_INVALID_CATEGORY_MESSAGE'));
        }

        // what the page holds whoever asks: the options of the placement and the category
        $properties = [
            'config' => $config,
            'currentItemid' => $placement->id(),
            'catid' => $catid,
            'category' => $category,
        ];

        // EventUnlock unlocked the event when the request carried the right password; here the
        // visitor either may see it, or is sent to the login or the password page, or gets the
        // page of a refused visitor
        $answer = AccessGate::answer(
            ImageAccess::getInstance()->withConfig($config)->canSee($folder),
            $placement,
            Route::createEventPageRoute($folder->getFolderName()),
            Route::createPasswordRoute($folder->getFolderName())
        );
        if ($answer instanceof Refused) {
            return new Refused($answer->message(), self::withTemplate($template, (string) $answer->layout()), $properties + $answer->properties(), $answer->head());
        }
        if ($answer !== null) {
            return $answer;
        }

        // the password leaves the address
        if (FolderProtection::isPasswordEntered($request->inputString('password', ''))) {
            return Redirect::to(Route::createEventPageRoute($folder->getFolderName()));
        }

        $paging = $this->source->paging($folder, $catid, $placement);
        $all = $layout === 'ajaxpaging' || !$config->getEventsList()->doEventPaging();
        $entries = $this->source->images($folder, $all, $paging, $config);

        if (($config->getEventsList()->doShuffleImages() || $folder->doShuffleImages())
            && !$config->getEventsList()->doEventPaging()
            && in_array($layout, self::SHUFFLED_LAYOUTS, true)) {
            shuffle($entries);
        }

        $folder->countHits();

        $head = new Head(Container::document());
        $this->breadcrumbs($head, $folder, $placement);

        $properties += [
            'paging' => $paging,
            'entries' => $entries,
            'entriesCount' => count($entries),
            'folder' => $folder,
            'backLink' => $config->getEventsList()->doUseBackButton() ? $this->backLink($folder, $category, $placement) : '',
        ];

        $this->describe($head, $folder, $placement);
        OpenGraph::addEventTags($folder, $config, $head);
        // the last word about robots: a protected event is nothing for a search engine,
        // whatever its placement says - and nothing for a cache
        ProtectedEvent::tell($head, $folder);
        ProtectedEvent::shown($folder);

        return new Render(self::withTemplate($template, $layout), $properties, $head);
    }

    /**
     * The name of a layout as the templates are looked up by it: the layout of an answer
     * without the template an option of Joomla names in front of it (`_:imagelist`).
     */
    public static function layoutName(?string $layout): string
    {
        // as the view of Joomla reads `template:layout`
        $parts = explode(':', (string) $layout);

        return count($parts) > 1 ? $parts[1] : $parts[0];
    }

    /**
     * The layout of the page: the layout the page is asked for, and for `default` - no layout
     * asked for - the layout of the options, or the one the placement itself names where it
     * is a placement of ours (an event which is linked directly). A page which only stands in
     * is asked for no layout. `simple` is the name the layout `grid` had until 6.0.1: links
     * and bookmarks still carry it, and no template has that name.
     *
     * @return array{0: string|null, 1: string} the template the layout was named with, null
     *         when it was named alone, and the name of the layout
     */
    private function layoutOf(Placement $placement): array
    {
        $template = null;
        $layout = self::layoutName($this->layout ?? Container::application()->inputString('layout', 'default'));

        if (!$placement->hasPage()) {
            // just in case the page which stands in sets something else
            $layout = 'default';
        }

        if ($layout === 'default' && $option = $placement->configuration()->getEventsList()->getEventLayout()) {
            if ($placement->isOwn() && $placement->query('layout') !== null) {
                $option = $placement->query('layout');
            }
            $option = (string) $option;
            $layout = self::layoutName($option);
            if (str_contains($option, ':')) {
                $template = explode(':', $option)[0];
            }
        }

        if ($layout === 'simple') {
            $layout = 'grid';
        }

        return [$template, $layout];
    }

    private static function withTemplate(?string $template, string $layout): string
    {
        return $template === null ? $layout : $template . ':' . $layout;
    }

    /**
     * Whether the event is in a category below the category of the request, where the options
     * list the events of the categories below a category with it.
     */
    private function isBelow(Folder $folder, int|string $catid, Main $config): bool
    {
        if (!$config->getCategories()->doShowItemsPerCategoryRecursive()) {
            return false;
        }

        return in_array((int) $folder->getCategoryId(), Container::taxonomy()->categoriesBelow((int) $catid), true);
    }

    /**
     * The breadcrumbs: below a category tree which is placed for another category than the
     * one of the event the categories from there down to it - never the category the
     * placement names itself -, then the event.
     */
    private function breadcrumbs(Head $head, Folder $folder, Placement $placement): void
    {
        $root = $placement->query('catid');
        if ($placement->view() == 'categories' && $root !== null && $root != $folder->getCategoryId()) {
            foreach (Container::taxonomy()->trail((int) $root, (int) $folder->getCategoryId(), $placement->id(), false) as [$name, $address]) {
                $head->addBreadcrumb((string) $name, (string) $address);
            }
        }

        $head->addBreadcrumb((string) $folder->getDisplayName());
    }

    /**
     * Where the back button of the event leads: the page of the list of the placement - a
     * list of events or of categories - on which the event stands. An event the list does not
     * hold counts as standing behind its last one.
     *
     * @return string the plain address, '' when the placement is neither list
     */
    private function backLink(Folder $folder, ?object $category, Placement $placement): string
    {
        $config = $placement->configuration();
        $entriesPerPage = $config->getEventsList()->getMaxEventsPerPage();
        $view = $placement->view();

        $catid = $config->getEventsList()->getCatId();
        if ($view == 'categories' && $category != null) {
            $catid = $category->id;
        }

        $pos = 0;
        foreach ($this->source->events($config, $catid) as $entry) {
            if ($entry->getId() == $folder->getId()) {
                break;
            }
            $pos++;
        }

        $limitstart = 0;
        if ($entriesPerPage > 0) {
            $limitstart = $pos - ($pos % $entriesPerPage);
        }

        $link = null;

        if ($view == 'events') {
            $link = Route::createPlacementRoute($placement->id(), null, (int) $limitstart);
        }

        if ($view == 'categories') {
            // the categories view uses the catid as query parameter, the events view as param
            $link = Route::createPlacementRoute($placement->id(), $category?->id, (int) $limitstart);
        }

        return $link === null ? '' : Container::urlBuilder()->url($link, false);
    }

    /**
     * What the page says about itself. A placement which shows this one event speaks for it:
     * its title and its description. Below any other placement - a list, a category tree, a
     * page of another extension - the event speaks: its name, its meta description, else its
     * text without the tags; so do an event below a placement without a title or without a
     * description. The platform adds the name of the site to the title. The keywords are those
     * of the event - and the title of the placement where the placement has keywords, as the
     * view of Joomla always said it -, the robots those of the placement; for a protected
     * event assemble() says its own behind them (ProtectedEvent).
     */
    private function describe(Head $head, Folder $folder, Placement $placement): void
    {
        $options = $placement->configuration()->getMenuItem();

        if ($placement->hasPage()) {
            $placement->configuration()->set('page_heading', $options->getPageTitle());
        }

        // whether the page of the request says that it shows something else than one event; a
        // page which only stands in says nothing
        $shows = $placement->hasPage() ? ($placement->query('view') ?? ($placement->view() === '' ? null : $placement->view())) : null;
        $showsSomethingElse = $shows !== null && strcmp((string) $shows, 'event') != 0;

        $title = $options->getPageTitle();
        if (empty($title) || $showsSomethingElse) {
            $title = $folder->getDisplayName();
        }
        $head->setTitle(empty($title) ? '' : (string) $title);

        $description = $options->getMetaDescription();
        if (empty($description) || $showsSomethingElse) {
            $description = (new Localizablestring($folder->getMetadata()->get('metadesc')))->get();
            if (empty($description)) {
                $description = Container::textFilter()->withoutTags((string) $folder->getText());
            }
        }
        $head->setDescription((string) $description);

        $keys = (new Localizablestring($folder->getMetadata()->get('metakey')))->get();
        if ($options->getMetaKeywords()) {
            $keys = $options->getPageTitle();
        }
        $head->setMeta('keywords', (string) $keys);

        if ($options->getRobots()) {
            $head->setMeta('robots', (string) $options->getRobots());
        }
    }
}
