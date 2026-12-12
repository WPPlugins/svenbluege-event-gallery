<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Page;

use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FolderFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\Route;

defined('ABSPATH') || exit;

/**
 * The password page of an event: the form a visitor who meets a locked event is sent to. It
 * is the data preparation of Site\View\Password\HtmlView of the Joomla component as a class
 * which names no platform (PageResult says what a page assembler is).
 *
 * **Which event has a form.** A published event which has a password (the maintainer,
 * 2026-10-13; decisions/event-protection.md). The form shows
 * the name of the event and its password hint, so it exists only where a visitor is asked
 * for a password:
 *
 * | The event the request names                                        | Answer                              |
 * |--------------------------------------------------------------------|-------------------------------------|
 * | none, no such event, not published (or outside its publishing      | NotFound - one answer, the sentence |
 * | window), without a password - also one limited to user groups      | of an event which is not published  |
 * | published, with a password, the visitor is not in its user groups  | Redirect to the page of the event,  |
 * |                                                                    | which sends him to the login or     |
 * |                                                                    | refuses him (AccessGate)            |
 * | published, with a password, the visitor is in its user groups      | Render: the form                    |
 *
 * The order is the one of the page of an event (Access\ImageAccess::canSeeEvent()): published,
 * then the user groups, then the lock. A visitor outside the user groups of an event with a
 * password signs in first and is asked for the password after that, as on the page of the
 * event. Every address the application writes for the form - the gate of the page of an
 * event and of an image, EventUnlock - is written for an event which has one.
 *
 * Until 2026-10-13 the form answered for every event which has a row, and an event which
 * does not exist sent the visitor to the start of the site.
 *
 * The page does not ask the lock: whether the visitor unlocked the event is not read, and a
 * visitor who did gets the form again (a shell may send him to the event instead, as the
 * plugin for WordPress does).
 *
 * The form is nothing for a search engine: it says `noindex, follow`, for every event and
 * whatever the placement says about robots, and its head holds nothing of the text of the
 * event (ProtectedEvent has the rule). Until 2026-10-13 it said no robots of its own on
 * Joomla, and the text of the event was the description of the page.
 *
 * The form is sent to the page of the event (`formaction`), never to this page: what happens
 * to a posted password - the captcha, the limit of the attempts, the lock, the way back here
 * with a message - belongs to the page of the event (Site\Controller\EventController on
 * Joomla).
 *
 * The answer is a Render which leaves the layout of the request alone, with what
 * `tmpl/password/default.php` reads:
 *
 * - `config`: the configuration of the placement;
 * - `folder`: the event;
 * - `file`: the name of the image the request names, as a text (the page the visitor wanted);
 * - `formaction`: the address of the page of the event, as a template prints it;
 * - `password`: the password a link carried, which the field shows so that the visitor only
 *   has to send the form. It unlocks nothing by itself.
 *
 * The captcha of the form is the platform's and no property: the view of Joomla sets its form
 * beside (`$this->form`).
 */
final class PasswordPage
{
    /** @var callable(string): ?object */
    private $event;

    /**
     * @param null|callable(string): ?object $event the event of a name, null when there is
     *        none; without it the event of the factory
     */
    public function __construct(?callable $event = null)
    {
        $this->event = $event ?? static fn (string $name) => FolderFactory::getInstance()->getFolder($name);
    }

    public function assemble(Placement $placement): PageResult
    {
        $request = Container::application();
        $config = $placement->configuration();

        $file = $request->inputString('file', '');
        $folder = ($this->event)($request->inputString('folder', ''));

        // no event with a form: one answer, whatever the name is the name of
        if (!is_object($folder) || !$folder->isPublished() || !$folder->hasPassword()) {
            return new NotFound(Container::translator()->t('COM_EVENTGALLERY_EVENT_NO_PUBLISHED_MESSAGE'));
        }

        // not in its user groups: the page of the event says what he gets, before any password
        if (!$folder->isVisible()) {
            return Redirect::to(Route::createEventPageRoute($folder->getFolderName()));
        }

        // the form of a protected event: no cache keeps it, or it would greet who unlocked the
        // event with the form again (ProtectedEvent)
        Container::application()->doNotCache();

        return new Render(null, [
            'config' => $config,
            'folder' => $folder,
            'file' => $file,
            'formaction' => Container::urlBuilder()->url(Route::createEventPageRoute($folder->getFolderName())),
            'password' => $request->inputString('password', ''),
        ], $this->head($placement, $folder));
    }

    /**
     * The title of the page is the name of the event, else the title of the placement, else
     * the name of the site; its description the description of the placement, never the text
     * of the event: who reads the form is not in. The robots are `noindex, follow`. Where the
     * request has a page of its own the title of the placement becomes its heading.
     */
    private function head(Placement $placement, object $folder): Head
    {
        $options = $placement->configuration()->getMenuItem();

        if ($placement->hasPage()) {
            $placement->configuration()->set('page_heading', $options->getPageTitle());
        }

        $title = $options->getPageTitle();
        if ($folder->getDisplayName()) {
            $title = $folder->getDisplayName();
        }

        $head = new Head();
        $head->setTitle(empty($title) ? '' : (string) $title);

        if ($options->getMetaDescription()) {
            $head->setDescription((string) $options->getMetaDescription());
        }
        $head->setMeta('robots', ProtectedEvent::ROBOTS);

        return $head;
    }
}
