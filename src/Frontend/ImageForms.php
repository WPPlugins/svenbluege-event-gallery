<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Frontend;

use Svenbluege\Component\Eventgallery\Site\Library\Access\DownloadPurpose;
use Svenbluege\Component\Eventgallery\Site\Library\Access\ImageAccess;
use Svenbluege\Component\Eventgallery\Site\Library\Access\SharingChannel;
use Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\File\File;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\Folder;
use Svenbluege\Component\Eventgallery\Site\Library\Form\SiteForms;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\AttemptLimit;
use Svenbluege\Component\Eventgallery\Site\Library\Page\FormAnswer;
use Svenbluege\Component\Eventgallery\Site\Library\Page\NotFound;
use Svenbluege\Component\Eventgallery\Site\Library\Page\PageResult;
use Svenbluege\Component\Eventgallery\Site\Library\Page\Redirect;
use Svenbluege\Component\Eventgallery\Site\Library\Page\Render;
use Svenbluege\Component\Eventgallery\Site\Library\Report\ImageReport;
use Svenbluege\Component\Eventgallery\Site\Library\Share\ShareMail;
use Svenbluege\Eventgallery\WordPress\Addresses\Address;
use Svenbluege\Eventgallery\WordPress\Addresses\PageRequest;
use Svenbluege\Eventgallery\WordPress\Captcha\Captcha;
use Svenbluege\Eventgallery\WordPress\Platform\Input;

defined('ABSPATH') || exit;

/**
 * The two forms about an image on WordPress: the image by mail and the report - the layouts
 * `sharemail` and `report` of the view "singleimage" of the Joomla component. Each is the
 * address of the image with a variable (Address::FORM_SHAREMAIL, FORM_REPORT), and the form
 * posts to the address it stands on. ImageDisplay hands a request which names one to this
 * class once the lock of the event was asked and the image found.
 *
 * What is decided is shared code's: the policy of the image, the limit of the mails, the
 * consent, the mails (Share\ShareMail, Report\ImageReport; they answer a Page\FormAnswer).
 * What is the shell's is here:
 *
 * | The request                                                | Answer                                         |
 * |------------------------------------------------------------|------------------------------------------------|
 * | an image of a protected event                              | 303 to the page of the image: a protected      |
 * |                                                            | event shares and reports nothing, as the       |
 * |                                                            | dialog says (Rest\ShareRoute)                  |
 * | the way is off for the image (the policy of the image: the |                                                |
 * | sharing, the channel, the event, the size; for the report  | NotFound: one refusal, as for the dialog       |
 * | the channel *Image Reporting*)                             |                                                |
 * | the form                                                   | Render: the form, which the visitor sends      |
 * | the form, posted from another site                         | 303 to the form, note `again`; nothing taken   |
 * | the form, posted, the captcha not solved                   | Render: the form as it was sent, with the      |
 * |                                                            | sentence of the captcha; nothing taken         |
 * | the form, posted, not right                                | Render: the form as it was sent, with a        |
 * |                                                            | sentence for every field which is wrong        |
 * | the form, posted, taken or refused                         | 303 to the form, note of the sentence          |
 * | the form, posted, and no such image                        | NotFound                                       |
 *
 * **Never cached, never indexed**: every branch says "do not cache" (the page of a form is
 * the visitor's: its sentence, what he typed), and the page says `noindex, nofollow`.
 *
 * **Which image is the address's**: the form posts to the address of its image and the image
 * is the one of that address, never a name in the body - the hidden fields of the template are
 * printed for Joomla and ignored here.
 *
 * **What the body is**: the fields the form of the component names, read one by one as they
 * were typed (filter_input()), and nothing else - a field the form does not name is not
 * read.
 *
 * **The sentence of an answer** travels as a word (Address::IMAGE_FORM_NOTES, SENTENCES) and
 * is printed from the language files, as the notes of the cart page: a redirect never carries a
 * text, and a reload sends nothing again.
 *
 * **Protection**: no form token (WordPressCsrf: a request which another site made is refused;
 * nothing else is known about a visitor who is not signed in), then the captcha of a plugin where
 * the site has one (Captcha\Captcha: the filters `eventgallery_captcha_markup` and
 * `eventgallery_captcha_verify`; the form engine of the plugin leaves the field of the type
 * captcha out, decision D25). A captcha which was not solved takes nothing and costs no attempt.
 * What stands in their place on a site without a captcha is the limit per origin: the mails of the
 * image by mail are limited by shared code (ShareMail, eight an hour), the reports - which on
 * Joomla have the captcha only - by this class (REPORTS_PER_HOUR an hour), counted when a report
 * was taken.
 */
final class ImageForms
{
    /** The reports one origin may send within the hour: what the captcha is on Joomla. */
    public const REPORTS_PER_HOUR = 10;

    /** The name under which the reports of an origin are counted (Helper\AttemptLimit). */
    public const ATTEMPT_CONTEXT = 'report';

    /**
     * The sentence of each word an answer of a form says (Address::IMAGE_FORM_NOTES), by the key
     * of the language files - the keys the shared code answers with.
     */
    public const SENTENCES = [
        'sent' => 'COM_EVENTGALLERY_SHAREMAIL_SEND_SUCCESS',
        'reported' => 'COM_EVENTGALLERY_MESSAGES_REPORT_SAVE_SUCCESS',
        'recipient' => 'COM_EVENTGALLERY_SHAREMAIL_INVALID_RECIPIENT',
        'toolarge' => 'COM_EVENTGALLERY_SHAREMAIL_IMAGE_TOO_LARGE',
        'failed' => 'COM_EVENTGALLERY_SHAREMAIL_SEND_FAILED',
        'reportfailed' => 'COM_EVENTGALLERY_MESSAGES_REPORT_SAVE_ERROR',
        'mails' => 'COM_EVENTGALLERY_SHAREMAIL_TOO_MANY_REQUESTS',
        'attempts' => 'COM_EVENTGALLERY_PASSWORD_TOO_MANY_ATTEMPTS',
        Address::NOTE_AGAIN => 'COM_EVENTGALLERY_FORM_TOKEN_EXPIRED',
    ];

    /** The words which are no refusal. */
    private const GOOD = ['sent', 'reported'];

    /**
     * The answer to a request for one of the forms of an image.
     *
     * @param Render $assembled the page of the image as the shared assembler made it
     */
    public static function answer(PageRequest $request, Render $assembled, File $image, Folder $event, Main $config): PageResult
    {
        // the page of a form is the visitor's own, in every branch
        Container::application()->doNotCache();

        $folder = (string) $event->getFolderName();
        $name = (string) $image->getFileName();
        if (PrivatePage::isProtected($event)) {
            return Redirect::toUrl(Address::url($request->page, $folder, $name));
        }
        if (!self::isOffered($request->form, $image, $config)) {
            return new NotFound('This image has no such form.');
        }

        if (Container::application()->method() === 'POST') {
            return self::posted($request, $assembled, $folder, $name);
        }

        return self::page($request, $assembled, []);
    }

    /**
     * What the shortcode or block prints for a request this class answered: the page, with the
     * sentence the last answer said in front of it, and without the heading of the template -
     * the theme prints the title of the page, the headline of the form, as the H1.
     *
     * @param string $html what the page rendered
     */
    public static function decorate(string $html, PageRequest $request, Render $result): string
    {
        $html = (string) preg_replace('~\s*<h1 class="eg-title page-title">.*?</h1>~s', '', $html, 1);

        $sentences = [];
        $warnings = $result->property('formSentences');
        if (\is_array($warnings)) {
            foreach ($warnings as $sentence) {
                $sentences[] = ['warning', 'invalid', (string) $sentence];
            }
        } elseif (isset(self::SENTENCES[$request->note])) {
            $sentences[] = [
                \in_array($request->note, self::GOOD, true) ? 'success' : 'danger',
                $request->note,
                Container::translator()->t(self::SENTENCES[$request->note]),
            ];
        }

        $html = Captcha::insert($html, $request->form);

        return $sentences === [] ? $html : FormNotice::ofTheForm($html, $sentences);
    }

    /**
     * Whether the image has the form: the policy of the image says so. The image by mail is
     * the question of its purpose - the sharing, the channel, the event, the size which may go
     * out -, the report the question of its channel. Asked for the form and for what it sends.
     */
    private static function isOffered(string $form, File $image, Main $config): bool
    {
        $access = ImageAccess::getInstance()->withConfig($config);

        return $form === Address::FORM_SHAREMAIL
            ? $access->download($image, DownloadPurpose::Mail)->allowed
            : $access->canShare($image, SharingChannel::Report)->allowed;
    }

    /** The form of the component the request is about: `sharemail` or `message` (the report). */
    private static function formOf(PageRequest $request): object
    {
        return (new SiteForms())->form($request->form === Address::FORM_SHAREMAIL ? 'sharemail' : 'message');
    }

    /**
     * The page with the form: what the visitor typed in it, the sentences for what is wrong,
     * `noindex`, and the headline as the title of the page.
     *
     * @param array<string, string> $typed    what the visitor sent, by the name of the field
     * @param string[]|null         $sentences one for every field which is wrong
     */
    private static function page(PageRequest $request, Render $assembled, array $typed, ?array $sentences = null): Render
    {
        $translator = Container::translator();
        $isMail = $request->form === Address::FORM_SHAREMAIL;

        $form = self::formOf($request);
        $form->bind($typed);
        // what the browser says when a field is not right, in place of "This value is not valid"
        if ($isMail) {
            $form->setFieldAttribute('recipient_email', 'data-validation-text', $translator->t('COM_EVENTGALLERY_SHAREMAIL_RECIPIENT_EMAIL_INVALID'));
            $form->setFieldAttribute('sender_email', 'data-validation-text', $translator->t('COM_EVENTGALLERY_SHAREMAIL_SENDER_EMAIL_INVALID'));
        } else {
            $form->setFieldAttribute('email', 'data-validation-text', $translator->t('COM_EVENTGALLERY_MESSAGES_EMAIL_INVALID'));
            $form->setFieldAttribute('message', 'data-validation-text', $translator->t('COM_EVENTGALLERY_MESSAGES_MESSAGE_REQUIRED'));
        }

        $properties = $assembled->properties();
        $properties[$isMail ? 'shareMailForm' : 'messageForm'] = $form;
        if ($sentences !== null) {
            $properties['formSentences'] = $sentences;
        }

        $head = $assembled->head();
        $head->setTitle($translator->t($isMail ? 'COM_EVENTGALLERY_SHAREMAIL_HEADLINE' : 'COM_EVENTGALLERY_MESSAGES_REPORT_HEADLINE'));
        $head->setMeta('robots', 'noindex, nofollow');
        $image = $assembled->property('file');
        if ($image instanceof File) {
            $head->setCanonical(Address::url($request->page, (string) $image->getFolderName(), (string) $image->getFileName()));
        }

        return new Render($request->form, $properties, $head);
    }

    /**
     * The answer to the form which was posted.
     */
    private static function posted(PageRequest $request, Render $assembled, string $folder, string $name): PageResult
    {
        // a form which a page of another site sent is not the visitor's own: nothing is taken
        if (!Container::csrf()->check()) {
            return self::back($request, $folder, $name, Address::NOTE_AGAIN);
        }

        $isMail = $request->form === Address::FORM_SHAREMAIL;
        $post = self::body($request);

        // before anything is taken or counted: a captcha which was not solved costs no attempt
        if (!Captcha::verify($request->form)) {
            return self::page($request, $assembled, $post, [Container::translator()->t('COM_EVENTGALLERY_CAPTCHA_FAILED')]);
        }

        // without the table no report is taken: each one mails the administrators
        if (!$isMail && !AttemptLimit::reserveAttempt(self::ATTEMPT_CONTEXT, self::REPORTS_PER_HOUR, true)) {
            return self::back($request, $folder, $name, 'attempts');
        }

        $answer = $isMail
            ? (new ShareMail())->send($post, $folder, $name)
            : (new ImageReport())->submit($post, $folder, $name);

        if (!$isMail && !$answer->isAccepted()) {
            // a report which was not taken costs no attempt
            AttemptLimit::releaseAttempt(self::ATTEMPT_CONTEXT);
        }

        return self::applied($answer, $request, $assembled, $post, $folder, $name);
    }

    /**
     * What the answer of shared code says to the visitor: the request ends, the form comes
     * back with its sentences, or the visitor goes back to the form with the word of the
     * sentence.
     *
     * @param array<string, string> $post
     */
    private static function applied(FormAnswer $answer, PageRequest $request, Render $assembled, array $post, string $folder, string $name): PageResult
    {
        if ($answer->isEnd()) {
            return new NotFound((string) $answer->message());
        }
        if ($answer->isInvalid()) {
            return self::page($request, $assembled, $post, $answer->messages());
        }

        $isMail = $request->form === Address::FORM_SHAREMAIL;
        $word = self::wordOf((string) $answer->message());
        if ($word === '') {
            $word = $answer->isAccepted() ? ($isMail ? 'sent' : 'reported') : ($isMail ? 'failed' : 'reportfailed');
        }

        return self::back($request, $folder, $name, $word);
    }

    /**
     * The fields the form of the component names, as the visitor typed them: the body of the
     * request as PHP received it, in front of the slashes WordPress adds. A field the form does
     * not name is not read, and a field which is a list is none.
     *
     * @return array<string, string>
     */
    private static function body(PageRequest $request): array
    {
        $post = [];
        foreach (self::formOf($request)->getFieldset() as $field) {
            $value = Input::typed(INPUT_POST, (string) $field->fieldname);
            if (\is_string($value)) {
                $post[(string) $field->fieldname] = $value;
            }
        }

        return $post;
    }

    /**
     * The word of the sentence an answer said - the one of SENTENCES whose text it is; '' for
     * any other: a refusal never travels as a text.
     */
    private static function wordOf(string $sentence): string
    {
        $translator = Container::translator();
        foreach (self::SENTENCES as $word => $key) {
            if ($translator->t($key) === $sentence) {
                return $word;
            }
        }

        return '';
    }

    /** The visitor goes back to the form of the image, which says what the last time said. */
    private static function back(PageRequest $request, string $folder, string $name, string $word): Redirect
    {
        return Redirect::toUrl(Address::url($request->page, $folder, $name, 1, null, [Address::VAR_FORM => $request->form, Address::VAR_NOTE => $word]));
    }
}
