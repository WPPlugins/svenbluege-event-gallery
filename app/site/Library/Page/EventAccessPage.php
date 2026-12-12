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
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FolderFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\Route;

defined('ABSPATH') || exit;

/**
 * The event access page: the landing page a photographer hands out together with a password.
 * A visitor enters the password and ends up in the event it belongs to, without knowing its
 * address. It is the data preparation of Site\View\Eventaccess\HtmlView of the Joomla
 * component as a class which names no platform (PageResult says what a page assembler is).
 *
 * Two layouts:
 *
 * - `default`, the form. It names no event and reads no state of the visitor;
 * - `choose`, the chooser: the events the password opened which the visitor entered last,
 *   when it opened more than one (Port\VisitorStateInterface::matchedEvents(), which
 *   EventAccessEntry wrote). The list is not trusted: every event of it is asked for again,
 *   and one which is gone or which the visitor may not see - no longer published, locked
 *   again, limited to other user groups - is left out. A chooser with nothing to choose from
 *   - opened directly, or the state is gone - sends the visitor back to the form.
 *
 * The answer is a Render which leaves the layout alone, with what `tmpl/eventaccess/*.php`
 * read:
 *
 * - `config`: the configuration of the placement;
 * - `formaction`: where the form is sent, as a template prints it;
 * - `folders`: the events of the chooser, an empty list on the form.
 *
 * The page tells the document the title and the description of the placement, and that no
 * search engine indexes it. The captcha and the form token are the platform's and no
 * properties: the view of Joomla sets its form beside (`$this->form`).
 *
 * The page does not say that no cache may keep it: on Joomla its controller says so for the
 * whole page (Controller\SessionPageTrait). A shell which prints the chooser has to.
 */
final class EventAccessPage
{
    /** The layout of the chooser. */
    public const CHOOSE = 'choose';

    /** @var callable(mixed): ?object */
    private $event;

    /** @var callable(object, Main): bool */
    private $maySee;

    /**
     * @param string|null $layout the layout the shell settled on (the view of Joomla knows
     *        it); without it the layout the request names
     * @param null|callable(mixed): ?object $event the event of a name, null when there is
     *        none; without it the event of the factory
     * @param null|callable(object, Main): bool $maySee whether the visitor may see an event
     *        with the configuration of the page; without it the access policy
     */
    public function __construct(private readonly ?string $layout = null, ?callable $event = null, ?callable $maySee = null)
    {
        $this->event = $event ?? static fn ($name) => FolderFactory::getInstance()->getFolder($name);
        $this->maySee = $maySee ?? static fn (object $folder, Main $config): bool => ImageAccess::getInstance()->withConfig($config)->canSee($folder)->allowed;
    }

    public function assemble(Placement $placement): PageResult
    {
        $config = $placement->configuration();
        $layout = $this->layout ?? Container::application()->inputString('layout', 'default');
        $folders = [];

        if ($layout == self::CHOOSE) {
            $folders = $this->matchedEvents($config);

            // Somebody opened the chooser directly or the state of the visitor is gone. There
            // is nothing to pick from, so the visitor goes back to the form.
            if (count($folders) == 0) {
                return Redirect::to(Route::createEventAccessRoute());
            }
        }

        return new Render(null, [
            'config' => $config,
            'formaction' => Container::urlBuilder()->url(Route::createEventAccessRoute('eventaccess.submit')),
            'folders' => $folders,
        ], $this->head($placement));
    }

    /**
     * The events the state of the visitor holds for the chooser, each asked for again: an
     * event which got unpublished or locked in the meantime disappears.
     *
     * @return object[]
     */
    private function matchedEvents(Main $config): array
    {
        $folders = [];

        foreach (Container::visitorState()->matchedEvents() as $name) {
            $folder = ($this->event)($name);

            if (!is_object($folder) || !($this->maySee)($folder, $config)) {
                continue;
            }

            $folders[] = $folder;
        }

        return $folders;
    }

    private function head(Placement $placement): Head
    {
        $options = $placement->configuration()->getMenuItem();

        $head = new Head();
        $title = $options->getPageTitle();
        $head->setTitle(empty($title) ? '' : (string) $title);

        if ($options->getMetaDescription()) {
            $head->setDescription((string) $options->getMetaDescription());
        }

        // a landing page which only holds a password form has nothing a search engine should index
        $head->setMeta('robots', 'noindex, nofollow');

        return $head;
    }
}
