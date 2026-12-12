<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Report;

use Svenbluege\Component\Eventgallery\Site\Library\Access\DownloadSize;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\File\File;
use Svenbluege\Component\Eventgallery\Site\Library\Form\EmailAddress;
use Svenbluege\Component\Eventgallery\Site\Library\Form\SiteForms;
use Svenbluege\Component\Eventgallery\Site\Library\Form\SiteFormsInterface;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\Route;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\ShareImageResolver;
use Svenbluege\Component\Eventgallery\Site\Library\Manager\EmailTemplateManager;
use Svenbluege\Component\Eventgallery\Site\Library\Page\FormAnswer;
use Svenbluege\Component\Eventgallery\Site\Library\Page\Redirect;
use Svenbluege\Component\Eventgallery\Site\Library\Port\LoggerInterface;
use Svenbluege\Component\Eventgallery\Site\Library\Share\ImageOfTheForm;

defined('ABSPATH') || exit;

/**
 * The report of an image: what Site\Controller\SingleimageController::saveReport() of the Joomla
 * component decided, as a class which names no platform. A report is a public form - anybody who
 * can see the image can send one -, which is stored and mailed to the administrators. The shell of
 * a platform keeps what is its own - the form token, the message queue, the redirect - and calls
 * submit() once the token is accepted; the answer is a FormAnswer (Page\FormAnswer says what the
 * shell does with each).
 *
 * **The image comes from the names the form posted**, and is looked up first
 * (Share\ImageOfTheForm): a name which is no image the visitor may see ends the request with a 404,
 * the event before the file, so every name of an event the visitor may not see answers the same.
 *
 * **The form** is the form `message` of the form source (the engine, or the forms of Joomla
 * with their captcha). What it takes is stored: only its fields - the message and the optional
 * address - and the image found, never the request, which could pick the id of the row or the
 * status the administrators keep track of. A form it does not take comes back with a sentence for
 * every field which is wrong, and costs nothing; a browser checks the same before it sends.
 *
 * **The mail** is for the people who run the site: in the default language of the site, not in
 * the one the visitor browsed in; with the picture inside the mail, because its address would
 * answer "not found" exactly when an administrator needs to see what was reported - an event with
 * a password or for a group. What the visitor typed is data as it was typed; escaping is the job
 * of the template. A mail which cannot be sent - mail switched off, an SMTP error - stops nothing:
 * the report is stored already, the reason is in the log, and the visitor is told that the report
 * was received when it was stored **or** mailed. Only a report which was neither stored nor
 * mailed is an error.
 */
final class ImageReport
{
    /** The content id the picture has inside the mail to the administrators. */
    public const MAIL_IMAGE_CID = 'eg_reported_image';

    private SiteFormsInterface $forms;

    /**
     * @param SiteFormsInterface|null $forms where the form comes from; without it the engine
     */
    public function __construct(?SiteFormsInterface $forms = null)
    {
        $this->forms = $forms ?? new SiteForms();
    }

    /**
     * @param array<string, mixed> $post   what the form sent: its fields; the names of the image are the next two arguments
     * @param string               $folder the name of the event the form named
     * @param string               $file   the name of the image the form named
     */
    public function submit(array $post, string $folder, string $file): FormAnswer
    {
        $image = ImageOfTheForm::find($folder, $file);
        if ($image instanceof FormAnswer) {
            return $image;
        }

        $form = $this->forms->form('message');
        $data = $form->filter($post);
        if (!$form->validate($data)) {
            return FormAnswer::invalid($this->whatIsWrong($post, $form));
        }

        $row = Container::records()->save('Message', [
            'folder' => $image->getFolderName(),
            'file' => $image->getFileName(),
            'message' => $data['message'],
            'email' => isset($data['email']) ? $data['email'] : '',
        ]);

        $send = $this->mail($image, (string) $data['message'], (string) ($data['email'] ?? ''));
        if ($send !== true) {
            self::logMailFailure('saveReport: the mail about the report of ' . $image->getFolderName() . '/' . $image->getFileName() . ' could not be sent: ' . $send);
        }

        $back = Redirect::to(Route::createImageFormRoute('report', $image->getFolderName(), $image->getFileName()));

        $translator = Container::translator();
        if ($row !== false || $send === true) {
            return FormAnswer::accepted($back, $translator->t('COM_EVENTGALLERY_MESSAGES_REPORT_SAVE_SUCCESS'));
        }

        return FormAnswer::refused($back, $translator->t('COM_EVENTGALLERY_MESSAGES_REPORT_SAVE_ERROR'));
    }

    /**
     * Says what is wrong with a report the form did not take: the address, the message, the
     * consent, or else what the form found (a failed captcha).
     *
     * @param array<string, mixed> $post
     * @return string[]
     */
    private function whatIsWrong(array $post, object $form): array
    {
        $translator = Container::translator();
        $messages = [];

        $email = isset($post['email']) ? trim((string) $post['email']) : '';
        if ($email !== '' && !EmailAddress::isValid($email)) {
            $messages[] = $translator->t('COM_EVENTGALLERY_MESSAGES_EMAIL_INVALID');
        }

        if (!isset($post['message']) || trim((string) $post['message']) === '') {
            $messages[] = $translator->t('COM_EVENTGALLERY_MESSAGES_MESSAGE_REQUIRED');
        }

        if (empty($post['accept_data_privacy'])) {
            $messages[] = $translator->t('COM_EVENTGALLERY_MESSAGES_ACCEPT_DATA_PRIVACY_REQUIRED');
        }

        if (empty($messages)) {
            foreach ($form->getErrors() as $error) {
                $messages[] = $error instanceof \Throwable ? $error->getMessage() : (string) $error;
            }
        }

        return $messages;
    }

    /**
     * Tells the administrators about a report, with the email template "report_image".
     *
     * @return bool|string true on success, otherwise the error message. It never throws: the mailer
     *                     throws when a mail cannot go out, and the report is stored at this point.
     */
    private function mail(File $file, string $message, string $email): bool|string
    {
        $folder = $file->getFolder();

        // The picture travels with the mail; no picture is better than no mail.
        try {
            $sharedImage = ShareImageResolver::resolve($file, DownloadSize::Large);
        } catch (\Throwable $e) {
            $sharedImage = null;
        }

        $urls = Container::urlBuilder();
        $data = [
            'sitename' => Container::document()->siteName(),
            'report' => [
                'email' => $email,
                'message' => $message,
                'folder' => $file->getFolderName(),
                'file' => $file->getFileName(),
                'title' => $file->getPlainTextTitle(true, false),
                'eventname' => $folder->getDisplayName(),
                'cid' => $sharedImage === null ? '' : self::MAIL_IMAGE_CID,
                'link' => $urls->url(Route::createImageRoute($file->getFolderName(), $file->getFileName()), false, true),
                'backendlink' => $urls->root() . Route::createAdministrationRoute('messages'),
            ],
        ];
        $data = json_decode(json_encode($data), false);

        $replyTo = EmailAddress::isValid($email) ? $email : null;

        $inlineImages = [];
        if ($sharedImage !== null) {
            $inlineImages[] = [
                'path' => $sharedImage->getPath(),
                'cid' => self::MAIL_IMAGE_CID,
                'name' => $sharedImage->getFilename(),
                'mime' => $sharedImage->getMime(),
            ];
        }

        try {
            return EmailTemplateManager::getInstance()->sendMailToAdmins('report_image', Container::translator()->defaultTag(), $data, $replyTo, $inlineImages);
        } catch (\Throwable $e) {
            return get_class($e) . ': ' . $e->getMessage();
        } finally {
            if ($sharedImage !== null) {
                $sharedImage->cleanup();
            }
        }
    }

    private static function logMailFailure(string $message): void
    {
        Container::logger()->log(LoggerInterface::GENERAL, LoggerInterface::ERROR, $message);
    }
}
