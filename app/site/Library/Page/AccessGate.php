<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Page;

use Svenbluege\Component\Eventgallery\Site\Library\Access\Decision;
use Svenbluege\Component\Eventgallery\Site\Library\Access\Reason;
use Svenbluege\Component\Eventgallery\Site\Library\Container;

defined('ABSPATH') || exit;

/**
 * What a page of a protected event answers when the visitor may not see it: the page of an
 * event and the page of one image ask it with the decision of the access policy
 * (`ImageAccess::canSee($folder)`), and return its answer as their own when it has one.
 *
 * Until 2026-10-12 the two views of Joomla did this themselves through a trait
 * (Common\ProtectedEventViewTrait::requireAccess(), removed when both pages were
 * assembled); the gate returns the answer instead of sending it - the same decisions,
 * addresses, status and title:
 *
 * | Decision                                   | Answer                                                    |
 * |--------------------------------------------|-----------------------------------------------------------|
 * | allowed                                    | none: the page goes on                                    |
 * | locked (a password)                        | Redirect to the password page                             |
 * | not visible (user groups), a guest         | Redirect to the login, which brings him back to the page  |
 * | not visible, a visitor who is signed in    | Refused: the layout `noaccess`, 403, its ways out         |
 * | anything else (not published)              | NotFound                                                  |
 *
 * The page of a refused visitor shows nothing of the event: the assembler returns the answer
 * as it is - no pathway, no title of the event, no description, no Open Graph tags, no hit.
 */
final class AccessGate
{
    /** The layout of the page of a refused visitor (snippets/noaccess.php). */
    public const LAYOUT = 'noaccess';

    /**
     * @param Decision  $decision            what the access policy says about the event
     * @param Placement $placement           the placement of the request, for the way back
     * @param string    $pageAddress         the internal address of this page, for the return after the login
     * @param string    $passwordPageAddress the internal address of the password page of the event
     *
     * @return PageResult|null null when the visitor may see the event
     */
    public static function answer(Decision $decision, Placement $placement, string $pageAddress, string $passwordPageAddress): ?PageResult
    {
        if ($decision->allowed) {
            return null;
        }

        if ($decision->because(Reason::LOCKED)) {
            return Redirect::to($passwordPageAddress);
        }

        if ($decision->because(Reason::NOT_VISIBLE)) {
            $loginUrl = Container::identity()->loginUrl(Container::urlBuilder()->url($pageAddress, false));
            if (Container::identity()->current()->isGuest()) {
                return Redirect::toUrl($loginUrl);
            }

            return self::refused($placement, $loginUrl);
        }

        return new NotFound(Container::translator()->t('COM_EVENTGALLERY_EVENT_NO_PUBLISHED_MESSAGE'));
    }

    /**
     * The page of a signed-in visitor outside the user groups of an event: the way back is
     * the list of events or categories the page belongs to; any other placement - an event,
     * which may be this one, a page which shows nothing of ours, a page which only stands in
     * - is no list of galleries, and the way back is the home page then. Both ways out are
     * plain addresses, which the snippet escapes once where it prints them. The title names
     * nothing of the event; the platform adds the name of the site.
     */
    private static function refused(Placement $placement, string $loginUrl): Refused
    {
        $isList = $placement->isList();

        $head = new Head();
        $head->setTitle(Container::translator()->t('COM_EVENTGALLERY_NOACCESS_TITLE'));

        return new Refused(
            Container::translator()->t('COM_EVENTGALLERY_EVENT_NOACCESS'),
            self::LAYOUT,
            [
                'noAccessBackHome' => !$isList,
                'noAccessBackLink' => $isList
                    ? Container::urlBuilder()->url('index.php?Itemid=' . (int) $placement->id(), false)
                    : Container::urlBuilder()->home(),
                'noAccessLoginLink' => $loginUrl,
            ],
            $head
        );
    }
}
