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
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Database\Localizablestring;
use Svenbluege\Component\Eventgallery\Site\Library\File\File;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\FolderProtection;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\OpenGraph;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\Route;

defined('ABSPATH') || exit;

/**
 * The page of one image: the image the request names (`folder`, `file`) with its neighbours
 * for the navigation, the page a shared link opens (the layout `minipage`), the page of a
 * visitor who may not see the event (`noaccess`), and the fragments a script puts into a
 * dialog. It is the data preparation of Site\View\Singleimage\HtmlView of the Joomla
 * component as a class which names no platform (PageResult says what a page assembler is).
 *
 * What it answers, in the order it decides:
 *
 * | The request                                               | Answer                                      |
 * |-----------------------------------------------------------|---------------------------------------------|
 * | the category of the address is not published              | NotFound                                    |
 * | no such event, or it is not published                     | NotFound                                    |
 * | the visitor may not see the event                         | what AccessGate says: a Redirect to the password page (which is handed a password of the address) or to the login, or Refused |
 * | he may, and the event has no such image, or it is not published | NotFound                              |
 * | he may, and the address carries a password                | Redirect to the page without it             |
 * | a fragment                                                | Render in the layout of the request, `minipage` without one; the head holds the breadcrumbs only |
 * | a page                                                    | Render in the layout of the request; the head holds the breadcrumbs, the title, the description, the keywords, the robots and the Open Graph tags |
 *
 * The page of an image of a protected event - one with a password, or one not everybody may
 * see - says `noindex, follow` to the visitor who is in, whatever the placement says about
 * robots (ProtectedEvent). A fragment has no head.
 *
 * **The event is asked before the image is looked for** (#2024). A visitor who is not in - a
 * password he did not enter, user groups he is not in - gets the answer of the event for
 * every name: the same status, the same address of the password page, the same page
 * `noaccess`, whether the event has an image of that name or not. The address of the login
 * names the page he asked for, with the name as he wrote it, so that he comes back to the
 * image once he signed in; it is built the same way for every name. The password page is
 * the one of the event and carries no name of a file. Until then the image was looked for
 * first, and a name the event does not have was "not found" for everybody.
 *
 * A password in the address never unlocks anything here: a page of an image is only ever
 * asked for with GET. It is handed to the password page, which fills its form with it. A
 * password which was posted to the address of an image is not read at all: what a form sent
 * is never written into an address (as Page\EventUnlock has it for the page of an event).
 *
 * The properties are what `tmpl/singleimage/*.php` and their snippets read:
 *
 * - `config`: the configuration of the placement;
 * - `currentItemid`: the id of the placement, which the addresses of the page carry;
 * - `folder`, `file`: the event and the image;
 * - `model`: the image in its event - `file`, `folder`, `firstFile`, `prevFile`, `nextFile`,
 *   `lastFile`, `position`, `overallcount`, `currentLimitStart` (ImageInEvent, or the model
 *   of a platform with those properties);
 * - `position`: the place of the image, counted from 1;
 * - `catid`: the category the visitor came through, as the address names it, `root` without one;
 * - `category`: that category as the platform knows it, null without one.
 *
 * A Refused holds `config`, `currentItemid`, `catid`, `category` and `folder` beside the ways
 * out of the gate, and nothing of the image (`model`, `file` and `position` are not looked up
 * for a visitor who is not in): the template of the page prints none of them.
 *
 * Two things a platform may do its own way it does in the source it hands in
 * (ImagePageSourceInterface); without one shared code does them (ImagePageSource):
 *
 * - the image: the image of that name in the event of that name with its neighbours
 *   (ImageInEvent::find(), in the order of the options of the page, on the page of the event
 *   the options cut). Joomla hands in its model, whose page size is the one the visitor chose;
 * - the event of a name: the one the factory of the events has (FolderFactory). No platform
 *   hands in another; a test without a database does.
 *
 * The category the visitor came through, and the steps of the breadcrumbs which lead from it
 * to the event on a placement which shows a category tree, are the taxonomy of the platform
 * (Port\TaxonomyInterface): a category which is not published is not found, and where the
 * platform knows no category the breadcrumbs name the event and the image only.
 */
final class ImagePage
{
    /** The layout of the page a shared link opens, and of a fragment which names none. */
    public const MINIPAGE = 'minipage';

    private ImagePageSourceInterface $source;

    /**
     * @param bool $fragment whether the answer is a fragment a script puts into the page (the
     *        raw document of Joomla) and not a page: it has no head of its own, and its
     *        layout is `minipage` when the request names none
     * @param ImagePageSourceInterface|null $source the event and the image of the platform;
     *        shared code's without one
     */
    public function __construct(private readonly bool $fragment = false, ?ImagePageSourceInterface $source = null)
    {
        $this->source = $source ?? new ImagePageSource();
    }

    public function assemble(Placement $placement): PageResult
    {
        $request = Container::application();
        $translator = Container::translator();
        $config = $placement->configuration();
        $id = $placement->id();

        // the category the visitor came through; an address without one, or with a text, means the root
        $catid = $request->inputInt('catid');
        if ($catid == 0) {
            $catid = 'root';
        }
        $category = Container::taxonomy()->category($catid === 'root' ? 0 : (int) $catid);
        if ($category != null && $category->published != 1) {
            return new NotFound($translator->t('JGLOBAL_CATEGORY_NOT_FOUND'));
        }

        // The event first, and nothing of the image before the event let the visitor in: what
        // a visitor who is not in is answered is made of the event, the placement and the
        // two names as the request carries them, so it is the same for a name the event has
        // and for one it does not have.
        $folderName = $request->inputString('folder');
        $fileName = $request->inputString('file');
        $folder = $folderName === '' ? null : $this->source->event($folderName);
        if (!is_object($folder)) {
            return new NotFound($translator->t('COM_EVENTGALLERY_EVENT_NO_PUBLISHED_MESSAGE'));
        }

        // A single image is only ever requested with GET, so a password in the address must
        // not unlock anything here. It is handed to the password page, which prefills its
        // form with it. A password a form sent to this address is no part of an address: it
        // is not read. The names are written as an address carries them, and the name of
        // the file is the one which was asked for.
        $password = $request->method() === 'POST' ? '' : $request->inputString('password', '');
        // the addresses name the placement of the page, one without an id as `&Itemid=`
        $itemid = $id ?? '';
        $pageAddress = Route::createImageRoute($folder->getFolderName(), $fileName, $itemid);
        $passwordPageAddress = Route::createPasswordRoute($folder->getFolderName(), $itemid, FolderProtection::isPasswordEntered($password) ? $password : '');

        // may the visitor see the event: published, in its user groups, unlocked
        $answer = AccessGate::answer(ImageAccess::getInstance()->withConfig($config)->canSeeEvent($folder), $placement, $pageAddress, $passwordPageAddress);
        if ($answer instanceof Refused) {
            // the page of a refused visitor shows nothing of the event and holds nothing of
            // the image: no breadcrumbs, no title, no description, no Open Graph tags
            return new Refused($answer->message(), (string) $answer->layout(), $answer->properties() + [
                'config' => $config,
                'currentItemid' => $id,
                'catid' => $catid,
                'category' => $category,
                'folder' => $folder,
            ], $answer->head());
        }
        if ($answer !== null) {
            return $answer;
        }

        // the visitor is in: the image, which is there and published, or is not found
        $image = $this->source->image($folderName, $fileName, $config);
        $file = $image->file ?? null;
        if (!is_object($file) || $file->isPublished() != 1 || empty($file->getFileName())) {
            return new NotFound($translator->t('COM_EVENTGALLERY_SINGLEIMAGE_NO_PUBLISHED_MESSAGE'));
        }

        $properties = [
            'config' => $config,
            'currentItemid' => $id,
            'catid' => $catid,
            'category' => $category,
            'model' => $image,
            'file' => $file,
            'folder' => $folder,
            'position' => $image->position,
        ];

        // the visitor may see the image: the password leaves the address
        if (FolderProtection::isPasswordEntered($password)) {
            return Redirect::to($pageAddress);
        }

        // the head is made over the document of the platform: the Open Graph tags ask it for
        // the name of the site, and for the description when the page said none
        $head = new Head(Container::document());

        if ($placement->view() == 'categories') {
            foreach (Container::taxonomy()->trail($catid === 'root' ? 0 : (int) $catid, (int) $folder->getCategoryId(), $id, true) as [$name, $address]) {
                $head->addBreadcrumb((string) $name, (string) $address);
            }
        }
        $head->addBreadcrumb(
            (string) $folder->getDisplayName(),
            Container::urlBuilder()->url(Route::createEventPageRoute($folder->getFolderName(), $itemid))
        );
        $head->addBreadcrumb($image->position . ' / ' . $image->overallcount);

        if ($this->fragment) {
            return new Render($request->inputString('layout', self::MINIPAGE), $properties, $head);
        }

        $minipage = self::layoutOfTheRequest() == self::MINIPAGE;
        [$position, $count] = ImageInEvent::place($image->position, $image->overallcount ?? 0);

        $this->describe($head, $placement, $folder, $file, $position, $count);
        OpenGraph::addImageTags($folder, $file, $config, $position, $count, self::pageUrl($file, $id, $minipage), $head);
        if ($minipage) {
            // the page a shared link opens is for the networks and the visitors who follow a
            // link; a search engine finds the image on its page in the gallery
            $head->setMeta('robots', 'noindex, follow');
        }
        // the last word about robots: a protected event is nothing for a search engine,
        // whatever its placement says
        ProtectedEvent::tell($head, $folder);
        ProtectedEvent::shown($folder);

        return new Render(null, $properties, $head);
    }

    /**
     * What the page says about itself: the description of the event - its meta description,
     * else its text without tags, else the description of the placement -, the keywords of
     * the placement, else those of the event, the robots of the placement - for a protected
     * event assemble() says its own behind them (ProtectedEvent) -, and the title:
     * the title of the placement with the words which name the image - its title, its
     * caption or its place in the event - as plain text, since the document escapes its title
     * itself. The platform adds the name of the site. Where the request has a page of its
     * own, the title of the placement becomes its heading.
     */
    private function describe(Head $head, Placement $placement, object $folder, File $file, ?int $position, ?int $count): void
    {
        $config = $placement->configuration();
        $options = $config->getMenuItem();

        if ($placement->hasPage()) {
            $config->set('page_heading', $options->getPageTitle());
        }

        $titleParts = [];
        $pageTitle = trim((string) $options->getPageTitle());
        if (!empty($pageTitle)) {
            $titleParts[] = $pageTitle;
        }
        $titleParts[] = $file->getAltPlainText($position, $count);
        $title = implode(' - ', $titleParts);

        $description = (new Localizablestring($folder->getMetadata()->get('metadesc')))->get();
        if (!empty($description)) {
            $head->setDescription((string) $description);
        } elseif ($folder->getText()) {
            $head->setDescription(Container::textFilter()->withoutTags((string) $folder->getText()));
        } elseif ($options->getMetaDescription()) {
            $head->setDescription((string) $options->getMetaDescription());
        }

        if ($options->getMetaKeywords()) {
            $head->setMeta('keywords', (string) $options->getMetaKeywords());
        } else {
            $head->setMeta('keywords', (string) (new Localizablestring($folder->getMetadata()->get('metakey')))->get());
        }

        if ($options->getRobots()) {
            $head->setMeta('robots', (string) $options->getRobots());
        }

        // an empty title leaves the name of the site
        $head->setTitle(empty($title) ? '' : $title);
    }

    /**
     * The absolute address of this page, og:url: the page a shared link opens (without the
     * page it was shared from), or the page of the image on its placement.
     */
    private static function pageUrl(File $file, int|string|null $id, bool $minipage): string
    {
        $address = $minipage
            ? Route::createImageRoute($file->getFolderName(), $file->getFileName(), null, null, 'minipage')
            : Route::createImageRoute($file->getFolderName(), $file->getFileName(), $id ?? '');

        return Container::urlBuilder()->url($address, false, true);
    }

    /**
     * The layout the request asks for: `default` when it names none. An address may name the
     * theme whose override prints the layout in front of it (`theme:layout`); the layout is
     * what stands behind.
     */
    private static function layoutOfTheRequest(): string
    {
        $layout = Container::application()->inputString('layout', 'default');
        $parts = explode(':', $layout);

        return count($parts) > 1 ? $parts[1] : $layout;
    }
}
