<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Download;

use Svenbluege\Component\Eventgallery\Site\Library\Access\Decision;
use Svenbluege\Component\Eventgallery\Site\Library\Access\DownloadDecision;
use Svenbluege\Component\Eventgallery\Site\Library\Access\DownloadPurpose;
use Svenbluege\Component\Eventgallery\Site\Library\Access\ImageAccess;
use Svenbluege\Component\Eventgallery\Site\Library\Access\Reason;
use Svenbluege\Component\Eventgallery\Site\Library\Common\Downloadlog;
use Svenbluege\Component\Eventgallery\Site\Library\Common\Quoted;
use Svenbluege\Component\Eventgallery\Site\Library\Common\SafeName;
use Svenbluege\Component\Eventgallery\Site\Library\Common\ThumbnailResponse;
use Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FileFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\OrderFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\MailThumbnail;
use Svenbluege\Component\Eventgallery\Site\Library\ImageLineitem;
use Svenbluege\Component\Eventgallery\Site\Library\Order;

defined('ABSPATH') || exit;

/**
 * The routes which hand out files of the site, as one service with an explicit list of actions
 * which every shell calls - the download controller of Joomla, the download address of
 * WordPress (concepts/downloads-and-sharing.md):
 *
 * - `image`: the large image or the original of an image, as the access policy decides for the
 *   download button, or the share preview a crawler fetches (`is_for_sharing`);
 * - `purchase`: a purchased file of a paid order, rendered as its format says;
 * - `zip`: the ZIP of the digital files of a paid order;
 * - `mailthumb`: the thumbnail of a line item for the order pages and the mails.
 *
 * On Joomla every public method of a controller is a task; a shell which maps addresses to
 * actions needs a list it can trust, and ACTIONS is that list. An action takes the values the
 * request named, read and filtered by the shell, and answers a value (DownloadAnswer): the file,
 * a redirect or a refusal with its status and sentence. The decisions are the access policy's
 * (ImageAccess): the event before the file, the token of the order compared as a secret
 * (canOpenOrder()), the order paid (canDownloadOrder()), the line item looked up inside that
 * order - an id is a text and names no line item of another order -, and a digital format.
 *
 * What is not here is the shell's: how a refusal and a redirect are sent, and that no cache
 * keeps the answer. The video route stays with the shell of Joomla: it streams ranges of a
 * local video or redirects to S3.
 */
final class DownloadApi
{
    /** The actions, by the names the shells map their addresses to. */
    public const ACTIONS = ['image', 'purchase', 'zip', 'mailthumb'];

    /** the sentence of a request the route cannot answer; Joomla has never translated it */
    public const INVALID_REQUEST = 'Invalid Request.';

    private readonly Main $config;

    /**
     * @param Main|null $config the configuration of the request: the access policy decides with
     *                          it, and the download log asks it whether it is on; the options of
     *                          the component when left out
     */
    public function __construct(?Main $config = null)
    {
        $this->config = $config ?? Main::getInstance();
    }

    /**
     * Runs one action.
     *
     * @param string               $action one of ACTIONS
     * @param array<string, mixed> $input  the values of the request: `folder`, `file`,
     *                                     `is_for_sharing` (bool) for an image; `orderid`,
     *                                     `lineitemid`, `token` for an order; `size` and
     *                                     `server` (HTTP_IF_NONE_MATCH, HTTP_IF_MODIFIED_SINCE)
     *                                     for a mail thumbnail
     *
     * @throws \InvalidArgumentException for an action which is not in ACTIONS
     */
    public function handle(string $action, array $input = []): DownloadAnswer
    {
        if (!in_array($action, self::ACTIONS, true)) {
            throw new \InvalidArgumentException('The downloads have no action ' . json_encode($action, Quoted::FLAGS) . '.');
        }

        return $this->$action($input);
    }

    /**
     * The answer to a refusal of the policy: a 404 for what the visitor may not see, so a
     * locked or unpublished image looks like no image; a 403 for a download which is switched
     * off - or the redirect of "Original File Access" when the option names one -; and an
     * invalid request for an order the token does not open, an order which is not paid or is
     * canceled or refused, and a line item which is a print.
     */
    public static function refusal(Decision $decision): DownloadAnswer
    {
        $translator = Container::translator();

        switch ($decision->reason) {
            case Reason::NOT_PUBLISHED:
                return DownloadAnswer::refused(404, $translator->t('COM_EVENTGALLERY_SINGLEIMAGE_NO_PUBLISHED_MESSAGE'));
            case Reason::NOT_VISIBLE:
            case Reason::LOCKED:
                return DownloadAnswer::refused(404, $translator->t('COM_EVENTGALLERY_EVENT_NO_PUBLISHED_MESSAGE'));
            case Reason::DOWNLOAD_OFF:
                $redirectUrl = $decision instanceof DownloadDecision ? (string) $decision->redirectUrl : '';

                return $redirectUrl !== ''
                    ? DownloadAnswer::redirect($redirectUrl)
                    : DownloadAnswer::refused(403, $translator->t('COM_EVENTGALLERY_EVENT_NO_DOWNLOAD_ALLOWED'));
            case Reason::SHARING_OFF:
            case Reason::UNSUPPORTED:
                return DownloadAnswer::refused(403, $translator->t('COM_EVENTGALLERY_EVENT_SHARING_NOT_ACTIVE'));
            default:
                return self::invalid();
        }
    }

    /**
     * The download of an image: the large image or the original, as the policy decides for the
     * purpose Button - for a video the video -, or the share preview of a crawler
     * (`is_for_sharing`): the large image, for a video its still, shown rather than saved and
     * not logged.
     */
    private function image(array $input): DownloadAnswer
    {
        $folderName = self::text($input, 'folder');
        $fileName = self::text($input, 'file');
        $purpose = !empty($input['is_for_sharing']) ? DownloadPurpose::SharePreview : DownloadPurpose::Button;

        // The event is asked before the file is looked for: a visitor who may not see the
        // event is answered the same for every name, whether the event has a file of it or
        // not. A name the event of a visitor who is in does not have is "not found".
        $see = $this->access()->canSeeNamed($folderName, $fileName);
        if (!$see->allowed) {
            return self::refusal($see);
        }

        $file = FileFactory::getInstance()->getFile($folderName, $fileName);

        $decision = $this->access()->download($file, $purpose);
        if (!$decision->allowed) {
            return self::refusal($decision);
        }

        $config = $this->config;

        return DownloadAnswer::file(static function () use ($file, $purpose, $decision, $config): void {
            // The share preview of a video is its still in the large size, as a JPEG: a network
            // shows no preview card for a video file, and a crawler would fetch the whole video.
            // The download button keeps sending the video (the maintainer: "Ja, das Video").
            $copy = $purpose === DownloadPurpose::SharePreview && !$file->isImage()
                ? MailThumbnail::fetch($file, COM_EVENTGALLERY_IMAGE_ORIGINAL_MAX_WIDTH, FileSource::TIMEOUT)
                : FileSource::for($file)->fetch($decision->size);
            try {
                $name = $decision->attachment ? FileResponse::nameWithExtension($file->getFileName(), $copy->path) : null;
                $sent = FileResponse::getInstance()->send($copy->path, $name);
            } finally {
                $copy->release();
            }

            // the log says what the visitor got, so it is written once every byte went out
            if ($sent && $decision->logType !== null) {
                $visitor = Container::identity()->current();
                Downloadlog::record($file, $decision->logType, $visitor->isGuest() ? null : $visitor->id(), '', $config);
            }
        });
    }

    /**
     * The download of a purchased file: the original of the storage, rendered as the format of
     * the line item says (PurchasedFile), when the order is paid and the token opens it.
     */
    private function purchase(array $input): DownloadAnswer
    {
        $token = self::text($input, 'token');
        $order = self::order($input);

        $open = $this->access()->canOpenOrder($order, $token);
        if (!$open->allowed) {
            return self::refusal($open);
        }

        $lineitem = $order->getLineItem(self::text($input, 'lineitemid'));
        if (!$lineitem instanceof ImageLineitem || $lineitem->getFile() === null) {
            return self::invalid();
        }

        $file = $lineitem->getFile();

        $decision = $this->access()->download($file, DownloadPurpose::Purchase, null, $order, $token, $lineitem);
        if (!$decision->allowed) {
            return self::refusal($decision);
        }

        $config = $this->config;

        return DownloadAnswer::file(static function () use ($file, $order, $lineitem, $decision, $config): void {
            $original = FileSource::for($file)->fetchOriginal();
            $rendered = PurchasedFile::render($original, $lineitem);
            try {
                $name = SafeName::file($order->getDocumentNumber() . '-' . $lineitem->getId() . '-' . $lineitem->getImageType()->getDisplayName() . '-' . $file->getFileName());
                $sent = FileResponse::getInstance()->send($rendered->path, FileResponse::nameWithExtension($name, $rendered->path));
            } finally {
                $rendered->release();
                $original->release();
            }

            if ($sent) {
                Downloadlog::record($file, $decision->logType, $order->getRegisteredUserId(), (string) $order->getId(), $config);
            }
        });
    }

    /**
     * The ZIP of the digital files of a paid order (OrderZip), each rendered as the buyer bought
     * it, and one log row per file. The ZIP is a temporary file of the request, removed through
     * the disk of the platform once it went out.
     */
    private function zip(array $input): DownloadAnswer
    {
        $order = self::order($input);

        $decision = $this->access()->canDownloadOrder($order, self::text($input, 'token'));
        if (!$decision->allowed) {
            return self::refusal($decision);
        }

        $config = $this->config;

        return DownloadAnswer::file(static function () use ($order, $config): void {
            $path = OrderZip::build($order, true, static function (ImageLineitem $lineitem) use ($order) {
                return $lineitem->getFile()->getFolderName() . '/' . $order->getDocumentNumber() . '-' . $lineitem->getImageType()->getId() . '-' . $lineitem->getFile()->getFileName();
            });

            try {
                $sent = FileResponse::getInstance()->send($path, $order->getDocumentNumber() . '.zip', 'application/octet-stream');
            } finally {
                if (is_file($path)) {
                    Container::disk()->delete($path);
                }
            }

            if ($sent) {
                foreach ($order->getLineItems() as $lineitem) {
                    if ($lineitem instanceof ImageLineitem && $lineitem->getFile() !== null && $lineitem->getImageType() !== null && $lineitem->getImageType()->isDigital()) {
                        Downloadlog::record($lineitem->getFile(), Downloadlog::TYPE_PURCHASE_FILE, $order->getRegisteredUserId(), (string) $order->getId(), $config);
                    }
                }
            }
        });
    }

    /**
     * The thumbnail of a line item for whoever holds the token of the order: the order pages of
     * the site, and the mails of an order sent before 7.0.0 (the mails embed their thumbnails
     * since). Always a JPEG (MailThumbnail), also for a browser which accepts WebP and for an
     * original which is no JPEG: mail programs show JPEG everywhere. Two sizes and nothing
     * else: the address is public to whoever has the mail, and a free width would let it ask
     * for thumbnails of any size.
     */
    private function mailthumb(array $input): DownloadAnswer
    {
        $order = self::order($input);

        $open = $this->access()->canOpenOrder($order, self::text($input, 'token'));
        if (!$open->allowed) {
            return self::refusal($open);
        }

        $lineitem = $order->getLineItem(self::text($input, 'lineitemid'));
        $file = $lineitem?->getFile();
        if ($file === null) {
            return self::invalid();
        }

        $width = self::text($input, 'size') === 'large'
            ? COM_EVENTGALLERY_IMAGE_THUMBNAIL_IN_MAIL_LARGE_WIDTH
            : COM_EVENTGALLERY_IMAGE_THUMBNAIL_IN_MAIL_WIDTH;

        // The sizes at Flickr are JPEG files, and Google renders one on request.
        $address = FileSource::for($file)->mailThumbnailAddress($width);
        if ($address !== null) {
            return DownloadAnswer::redirect($address);
        }

        $server = is_array($input['server'] ?? null) ? $input['server'] : [];

        // A local or an S3 thumbnail may be a WebP, so the route hands out the JPEG itself -
        // private, like every thumbnail the order of one buyer opens (ThumbnailResponse).
        return DownloadAnswer::file(static function () use ($file, $width, $server): void {
            $copy = MailThumbnail::fetch($file, $width);
            try {
                $response = ThumbnailResponse::prepare($copy->path, $server);
                if ($response === null) {
                    throw new \Exception(Container::translator()->t('COM_EVENTGALLERY_EVENT_CACHEFILE_NOT_FOUND'));
                }
                $response->send();
            } finally {
                $copy->release();
            }
        });
    }

    /**
     * The access policy with the configuration of the request.
     */
    private function access(): ImageAccess
    {
        return ImageAccess::getInstance()->withConfig($this->config);
    }

    /**
     * The order the request names by its id - a text, bound as one -, null for none.
     */
    private static function order(array $input): ?Order
    {
        $id = self::text($input, 'orderid');

        return $id === '' ? null : OrderFactory::getInstance()->getOrderById($id);
    }

    private static function invalid(): DownloadAnswer
    {
        return DownloadAnswer::refused(DownloadAnswer::INVALID, self::INVALID_REQUEST);
    }

    /**
     * A value of the request as the text it is; '' for none and for a list.
     */
    private static function text(array $input, string $name): string
    {
        $value = $input[$name] ?? '';

        return is_scalar($value) ? (string) $value : '';
    }
}
