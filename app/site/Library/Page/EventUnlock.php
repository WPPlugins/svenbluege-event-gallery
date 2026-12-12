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
use Svenbluege\Component\Eventgallery\Site\Library\Folder\Folder;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\FolderProtection;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\PasswordAttemptLimit;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\Route;

defined('ABSPATH') || exit;

/**
 * What a request for the page of an event does with a password it carries, before the page is
 * assembled (EventPage): the one place a password of a visitor reaches the lock of an event
 * (Helper\FolderProtection::isAccessAllowed()). Until 2026-10-12 it was the body of
 * Site\Controller\EventController::display() of the Joomla component, which now asks here and
 * applies the answer - line for line the same decisions:
 *
 * | The request                                                           | Answer                                                    |
 * |-----------------------------------------------------------------------|-----------------------------------------------------------|
 * | no password                                                           | go on; the page protects itself (AccessGate)              |
 * | an event which is not published, whatever the request carries         | go on: the page is not found, and no password is compared |
 * | a password in an address (no POST), the event is locked for the visitor | to the password page, which puts the password into its form |
 * | a password, and the check of the form of the platform fails           | to the password page, without the password                |
 * | a wrong password, or no attempt left                                  | to the password page, without the password, with a sentence |
 * | the right password                                                    | the event is unlocked for the visitor; go on              |
 *
 * A link which carries the password never unlocks anything on its own. It passes neither the
 * check of a form nor a deliberate action of the visitor, and following a link is something a
 * crawler or a preview bot does too. The password is handed to the password page, which puts
 * it into the form; from there the visitor submits it like any other password, and that
 * request is protected. Somebody who unlocked the event before is spared that detour: opening
 * the link a second time shows the gallery again.
 *
 * Whether a request carries a password is FolderProtection::isPasswordEntered() - `0` is one -,
 * and the comparison is the lock's; nothing here compares a password.
 *
 * It names no platform, sends nothing and writes no message. Where the visitor is sent on
 * instead of the page it answers what a form which was sent is answered with everywhere
 * (FormAnswer: a Redirect, and the sentence of a refusal with its kind), and the shell applies
 * it its own way - Joomla with the redirect of its controller and the message queue. A page
 * which is not open the shell keeps out of a cache of markup (isOpen()).
 */
final class EventUnlock
{
    private function __construct(private readonly bool $open, private readonly ?FormAnswer $answer = null)
    {
    }

    /**
     * @param null|callable(): bool $formCheck what the form of the platform checks beside the
     *        password before the password counts - on Joomla the captcha of the password form;
     *        false when the check fails. It is asked only for a request with a password, and
     *        says itself what failed. A check which fails is not a wrong password: it costs
     *        no attempt. Without one nothing is checked
     */
    public static function attempt(?callable $formCheck = null): self
    {
        $request = Container::application();
        $password = $request->inputString('password', '');
        $folder = FolderFactory::getInstance()->getFolder($request->inputString('folder', ''));

        $isSubmittedForm = strtoupper($request->method()) == 'POST';

        // whether the request carries a password - `0` is one (FolderProtection::isPasswordEntered())
        $passwordEntered = FolderProtection::isPasswordEntered($password);

        // An event which is not published has no page and no password form, whatever the
        // request carries: the lock is not asked about it, so its password cannot be tried
        // either. The page answers "not found" (EventPage).
        if (is_object($folder) && !$folder->isPublished()) {
            return new self(false);
        }

        // A link with the password: the password page takes it from here. The read only check
        // keeps somebody who already unlocked this event out of that detour.
        if (is_object($folder) && $passwordEntered && !$isSubmittedForm
            && !$folder->isAccessible()) {
            return new self(false, FormAnswer::accepted(Redirect::to(self::passwordPage($folder, $password))));
        }

        // The password came out of a POST body here, so it is deliberately not put back into the
        // address of the password page. The visitor enters it again together with the check.
        if (is_object($folder) && $passwordEntered && $formCheck !== null && !$formCheck()) {
            return new self(false, FormAnswer::accepted(Redirect::to(self::passwordPage($folder))));
        }

        // this is needed only if someone entered a password; the page protects itself
        $accessAllowed = FolderProtection::isAccessAllowed($folder, $password);
        if ($passwordEntered && !$accessAllowed) {
            // Telling the visitor that they ran out of attempts is friendlier than repeating that
            // the password is wrong - especially since a correct password is refused as well while
            // the limit is in effect.
            $message = PasswordAttemptLimit::isBlocked()
                ? Container::translator()->t('COM_EVENTGALLERY_PASSWORD_TOO_MANY_ATTEMPTS')
                : Container::translator()->t('COM_EVENTGALLERY_PASSWORD_FORM_ERROR');

            return new self(false, FormAnswer::refused(Redirect::to(self::passwordPage($folder)), $message));
        }

        return new self((bool) $accessAllowed);
    }

    /**
     * Whether the event is open for the visitor: it has no password, he unlocked it before, or
     * this request did. A page which is not open is nothing a cache of markup keeps.
     */
    public function isOpen(): bool
    {
        return $this->open;
    }

    /**
     * Where the visitor is sent instead of the page - the password page of the event -, and,
     * for a password which did not open the event, the sentence which says why (a refused
     * answer). A link with a password and a failed check of the form send him there without
     * a sentence of ours. Null when the page goes on.
     */
    public function answer(): ?FormAnswer
    {
        return $this->answer;
    }

    /**
     * @param Folder $folder
     * @param string $password prefills the form of the password page. Only a password which
     *                         was in the address anyway, never one which arrived in a POST body
     *
     * @return string the internal address of the password page of the event
     */
    private static function passwordPage($folder, string $password = ''): string
    {
        return Route::createPasswordRoute($folder->getFolderName(), null, FolderProtection::isPasswordEntered($password) ? $password : '');
    }
}
