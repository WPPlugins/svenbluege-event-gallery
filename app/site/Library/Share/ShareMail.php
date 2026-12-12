<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Share;

use Svenbluege\Component\Eventgallery\Site\Library\Access\DownloadDecision;
use Svenbluege\Component\Eventgallery\Site\Library\Access\DownloadPurpose;
use Svenbluege\Component\Eventgallery\Site\Library\Access\DownloadSize;
use Svenbluege\Component\Eventgallery\Site\Library\Access\ImageAccess;
use Svenbluege\Component\Eventgallery\Site\Library\Common\Downloadlog;
use Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\File\File;
use Svenbluege\Component\Eventgallery\Site\Library\Form\EmailAddress;
use Svenbluege\Component\Eventgallery\Site\Library\Form\SiteForms;
use Svenbluege\Component\Eventgallery\Site\Library\Form\SiteFormsInterface;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\AttemptLimit;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\Route;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\ShareImageResolver;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\SharedImage;
use Svenbluege\Component\Eventgallery\Site\Library\Manager\EmailTemplateManager;
use Svenbluege\Component\Eventgallery\Site\Library\Page\FormAnswer;
use Svenbluege\Component\Eventgallery\Site\Library\Page\Redirect;
use Svenbluege\Component\Eventgallery\Site\Library\Port\LoggerInterface;

defined('ABSPATH') || exit;

/**
 * Sending an image by mail: what Site\Controller\SingleimageController::sendImageMail() of the Joomla
 * component decided, as a class which names no platform. It is an open endpoint - anybody who can
 * see the image can make the site send a mail to an address of his choice -, so every step is a
 * guard. The shell of a platform keeps what is its own - the form token, the message queue, the
 * redirect - and calls send() once the token is accepted; the answer is a FormAnswer
 * (Page\FormAnswer says what the shell does with each).
 *
 * The steps, in this order, each ending the request when it fails:
 *
 * 1. **The image** is looked up from the names the form posted (Share\ImageOfTheForm): the event
 *    before the file, so a visitor who may not see the event is answered the same for every name.
 * 2. **The policy** is asked about the image and the purpose `Mail` (ImageAccess::download()): the
 *    sharing button on, the event shareable, the channel *image by mail* on, and the size which may
 *    go out. The sharing dialog is never trusted. A refusal is a 403.
 * 3. **The form** `sharemail` of the form source: a recipient, optionally a name, a reply address and
 *    a message, and the consent to the privacy policy. What is wrong comes back with a sentence for
 *    every field, and costs nothing.
 * 4. **The limit**: one origin may send COM_EVENTGALLERY_MAX_SHARE_MAILS_PER_HOUR mails per hour
 *    (Helper\AttemptLimit, context `sharemail`: the attempts of an address, not of a session, which
 *    a bot throws away). The attempt is taken right before the mail is sent and given back when it
 *    could not be sent, so the limit counts mails which went out and a burst of parallel requests
 *    counts itself.
 * 5. **One recipient** which is an address; a reply address which is none is dropped.
 * 6. **The picture** in the size the policy decided; an original which is too large for a mail is
 *    replaced by the large image, and a picture which is still too large ends in a sentence.
 *
 * A mail which cannot be sent - the mailer throws when mail is switched off or the server refuses
 * - is a sentence for the visitor and a line in the log with the addresses replaced (the mailer names
 * them in its errors, and a visitor typed them); never an error page. A mail which went out is a line
 * in the download log, with the size which went out.
 */
final class ShareMail
{
    /** The content id the picture has inside the mail. */
    public const MAIL_IMAGE_CID = 'eg_shared_image';

    /** The name under which the mails of an origin are counted. */
    public const ATTEMPT_CONTEXT = 'sharemail';

    private SiteFormsInterface $forms;

    /**
     * @param SiteFormsInterface|null $forms where the form comes from; without it the engine
     */
    public function __construct(?SiteFormsInterface $forms = null)
    {
        $this->forms = $forms ?? new SiteForms();
    }

    /**
     * @param array<string, mixed> $post   what the form sent
     * @param string               $folder the name of the event the form named
     * @param string               $file   the name of the image the form named
     */
    public function send(array $post, string $folder, string $file): FormAnswer
    {
        $translator = Container::translator();

        $image = ImageOfTheForm::find($folder, $file);
        if ($image instanceof FormAnswer) {
            return $image;
        }

        $decision = ImageAccess::getInstance()->download($image, DownloadPurpose::Mail);
        if (!$decision->allowed) {
            return FormAnswer::ended(403, $translator->t('COM_EVENTGALLERY_EVENT_SHARING_NOT_ACTIVE'));
        }

        $form = $this->forms->form('sharemail');
        $data = $form->filter($post);
        if (!$form->validate($data)) {
            return FormAnswer::invalid($this->whatIsWrong($post, $form));
        }

        $back = Redirect::to(Route::createImageFormRoute('sharemail', $folder, $file));

        if (self::isBlocked()) {
            return FormAnswer::refused($back, $translator->t('COM_EVENTGALLERY_SHAREMAIL_TOO_MANY_REQUESTS'));
        }

        $recipient = trim((string) ($data['recipient_email'] ?? ''));
        if (!EmailAddress::isValid($recipient)) {
            return FormAnswer::refused($back, $translator->t('COM_EVENTGALLERY_SHAREMAIL_INVALID_RECIPIENT'));
        }

        $senderEmail = trim((string) ($data['sender_email'] ?? ''));
        if ($senderEmail !== '' && !EmailAddress::isValid($senderEmail)) {
            $senderEmail = '';
        }

        try {
            $sharedImage = $this->loadImageForSharing($image, $decision);
        } catch (\Exception $e) {
            self::logMailFailure('sendImageMail: could not provide the image ' . $folder . '/' . $file . ': ' . $e->getMessage());

            return FormAnswer::refused($back, $translator->t('COM_EVENTGALLERY_SHAREMAIL_SEND_FAILED'));
        }

        if ($sharedImage == null) {
            return FormAnswer::refused($back, $translator->t('COM_EVENTGALLERY_SHAREMAIL_IMAGE_TOO_LARGE'));
        }

        // taken before the mail is sent, so a burst of parallel requests counts itself; without
        // the table no mail goes out - it would be a relay of spam without a limit
        if (!AttemptLimit::reserveAttempt(self::ATTEMPT_CONTEXT, COM_EVENTGALLERY_MAX_SHARE_MAILS_PER_HOUR, true)) {
            $sharedImage->cleanup();

            return FormAnswer::refused($back, $translator->t('COM_EVENTGALLERY_SHAREMAIL_TOO_MANY_REQUESTS'));
        }

        // the mailer throws when a mail cannot go out (mail switched off, an SMTP error); the
        // visitor gets the sentence that the mail could not be sent instead of an error page
        try {
            $send = $this->mail($image, $sharedImage, $recipient, (string) ($data['sender_name'] ?? ''), $senderEmail, (string) ($data['message'] ?? ''));
        } catch (\Throwable $e) {
            $send = get_class($e) . ': ' . $e->getMessage();
        } finally {
            $sharedImage->cleanup();
        }

        if ($send === true) {
            $this->track($image, $sharedImage);

            return FormAnswer::accepted($back, $translator->t('COM_EVENTGALLERY_SHAREMAIL_SEND_SUCCESS'));
        }

        // a mail which did not go out costs no attempt
        AttemptLimit::releaseAttempt(self::ATTEMPT_CONTEXT);

        // the mailer names the recipient in its errors - an address a visitor typed
        $reason = str_ireplace(array_filter([$recipient, $senderEmail]), '<address>', (string) $send);
        self::logMailFailure('sendImageMail: could not send the mail for ' . $folder . '/' . $file . ': ' . $reason);

        return FormAnswer::refused($back, $translator->t('COM_EVENTGALLERY_SHAREMAIL_SEND_FAILED'));
    }

    /** Whether the origin of the request sent as many mails as it may within the hour. */
    public static function isBlocked(): bool
    {
        return AttemptLimit::isBlocked(self::ATTEMPT_CONTEXT, COM_EVENTGALLERY_MAX_SHARE_MAILS_PER_HOUR, true);
    }

    /**
     * Says what is wrong with a form the form source did not take: the recipient, the reply
     * address, the consent, or else what the form found (a failed captcha). Specific, because the
     * generic sentence of a form does not say what to correct.
     *
     * @param array<string, mixed> $post
     * @return string[]
     */
    private function whatIsWrong(array $post, object $form): array
    {
        $translator = Container::translator();
        $messages = [];

        $recipient = isset($post['recipient_email']) ? trim((string) $post['recipient_email']) : '';
        if (!EmailAddress::isValid($recipient)) {
            $messages[] = $translator->t('COM_EVENTGALLERY_SHAREMAIL_RECIPIENT_EMAIL_INVALID');
        }

        $sender = isset($post['sender_email']) ? trim((string) $post['sender_email']) : '';
        if (!empty($sender) && !EmailAddress::isValid($sender)) {
            $messages[] = $translator->t('COM_EVENTGALLERY_SHAREMAIL_SENDER_EMAIL_INVALID');
        }

        if (empty($post['accept_data_privacy'])) {
            $messages[] = $translator->t('COM_EVENTGALLERY_SHAREMAIL_ACCEPT_DATA_PRIVACY_REQUIRED');
        }

        // anything not caught above, for example a failed captcha
        if (empty($messages)) {
            foreach ($form->getErrors() as $error) {
                $messages[] = $error instanceof \Throwable ? $error->getMessage() : (string) $error;
            }
        }

        return $messages;
    }

    /**
     * Provides the image which is embedded into the mail, in the size the policy decided. An image
     * larger than the allowed maximum size is replaced by the large image; null if even that one
     * is too big.
     *
     * @throws \Exception
     */
    private function loadImageForSharing(File $file, DownloadDecision $decision): ?SharedImage
    {
        $maxSize = Main::getInstance()->getSocial()->getEmailImageMaxSizeInBytes();

        $sharedImage = ShareImageResolver::resolve($file, $decision->size);

        if ($sharedImage->getSize() <= $maxSize) {
            return $sharedImage;
        }

        // the original image is too large for a mail. Try the largest thumbnail instead.
        $sharedImage->cleanup();

        if (!$sharedImage->isOriginal()) {
            return null;
        }

        $sharedImage = ShareImageResolver::resolve($file, DownloadSize::Large);

        if ($sharedImage->getSize() > $maxSize) {
            $sharedImage->cleanup();

            return null;
        }

        return $sharedImage;
    }

    /**
     * @return bool|string true on success, otherwise the error message
     */
    private function mail(File $file, SharedImage $sharedImage, string $recipient, string $senderName, string $senderEmail, string $message): bool|string
    {
        $folder = $file->getFolder();
        $urls = Container::urlBuilder();

        if (Main::getInstance()->getSocial()->getSharingLinkType() == 'event') {
            $link = $urls->url(Route::createEventPageRoute($file->getFolderName()), false, true);
        } else {
            $link = $urls->url(Route::createImageRoute($file->getFolderName(), $file->getFileName(), null, null, 'minipage'), false, true);
        }

        $data = [
            'sitename' => Container::document()->siteName(),
            'message' => $message,
            'sender' => ['name' => $senderName, 'email' => $senderEmail],
            'recipient' => ['email' => $recipient],
            'image' => [
                'cid' => self::MAIL_IMAGE_CID,
                'filename' => $sharedImage->getFilename(),
                'title' => $file->getPlainTextTitle(true, false),
                'caption' => Container::textFilter()->withoutTags((string) $file->getFileCaption()),
                'eventname' => $folder->getDisplayName(),
                'link' => $link,
                'isoriginal' => $sharedImage->isOriginal() ? 1 : 0,
            ],
        ];
        $data = json_decode(json_encode($data), false);

        $inlineImages = [[
            'path' => $sharedImage->getPath(),
            'cid' => self::MAIL_IMAGE_CID,
            'name' => $sharedImage->getFilename(),
            'mime' => $sharedImage->getMime(),
        ]];

        $replyTo = $senderEmail !== '' ? [$senderEmail, $senderName] : null;

        return EmailTemplateManager::getInstance()->sendMail(
            'share_image',
            Container::translator()->tag(),
            true,
            $data,
            $recipient,
            false,
            $inlineImages,
            $replyTo
        );
    }

    /**
     * Writes the sent image into the download log: the size which went out, which may be the large
     * image although the policy allowed the original, when the original was too large for a mail.
     */
    private function track(File $file, SharedImage $sharedImage): void
    {
        $visitor = Container::identity()->current();

        Downloadlog::record(
            $file,
            $sharedImage->isOriginal() ? Downloadlog::TYPE_SHARE_EMAIL_ORIGINAL : Downloadlog::TYPE_SHARE_EMAIL_FULL,
            $visitor->isGuest() ? null : $visitor->id()
        );
    }

    private static function logMailFailure(string $message): void
    {
        Container::logger()->log(LoggerInterface::GENERAL, LoggerInterface::ERROR, $message);
    }
}
