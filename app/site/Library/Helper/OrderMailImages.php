<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Helper;

use Svenbluege\Component\Eventgallery\Site\Library\Common\SafeName;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Download\LocalCopy;
use Svenbluege\Component\Eventgallery\Site\Library\File\File;
use Svenbluege\Component\Eventgallery\Site\Library\Port\LoggerInterface;

defined('ABSPATH') || exit;

/**
 * The thumbnails a mail about an order carries inside it: the template says src="cid:eg_item_1"
 * and the picture travels in the mail under that content id, so a mail program shows it at once -
 * also one which loads no pictures from the internet, and also for an event which is protected.
 * Until 7.0.0 the mails linked the mail thumbnail route of the site.
 *
 * The first COM_EVENTGALLERY_MAIL_IMAGES_MAX_COUNT line items get a content id in the data of the
 * mail (addressAt()). Once the mail is rendered, fetchFor() fetches the pictures the mail really
 * shows - the shipped mails about a payment and a shipping show none, a template of a site owner
 * may - as the mail thumbnail (MailThumbnail: 160 pixels, a JPEG), as long as the bytes stay
 * within COM_EVENTGALLERY_MAIL_IMAGES_MAX_BYTES and the fetching within
 * COM_EVENTGALLERY_MAIL_IMAGES_MAX_SECONDS: a mail is sent at the checkout, which must not wait
 * long or run out of time on a shared host. A picture which cannot be had - a file which is gone,
 * a service which does not answer, a limit reached - leaves its row without a picture
 * (withPictures() for a second rendering) and never fails the mail. The bytes are kept in memory,
 * so the copies are released at once and the same pictures go out with the copy to the admins.
 */
final class OrderMailImages
{
    /** the content id of the line item at a position starts with this; the position counts from 1 */
    const CID_PREFIX = 'eg_item_';

    /** @var array<int, File> position (from 0) => the file of a line item which may have its picture */
    private array $files = [];

    /** @var array<int, array> position => inline image as sendMail() takes them */
    private array $images = [];

    /** @var array<int, bool> position => true for a picture the mail shows but could not get */
    private array $missing = [];

    /** @var callable (File $file, int $timeout): LocalCopy */
    private $fetch;

    private int $maxSeconds;

    private function __construct(?callable $fetch, ?int $maxSeconds)
    {
        $this->fetch = $fetch ?? static fn (File $file, int $timeout): LocalCopy => MailThumbnail::fetch($file, COM_EVENTGALLERY_IMAGE_THUMBNAIL_IN_MAIL_WIDTH, $timeout);
        $this->maxSeconds = $maxSeconds ?? COM_EVENTGALLERY_MAIL_IMAGES_MAX_SECONDS;
    }

    /**
     * A mail without pictures.
     */
    public static function none(): self
    {
        return new self(null, null);
    }

    /**
     * The pictures the first line items of the order may have. Nothing is fetched yet.
     *
     * @param mixed $order an Order; what counts is getLineItems()
     * @param callable|null $fetch (File $file, int $timeout): LocalCopy, the JPEG of the file;
     *                             MailThumbnail::fetch() unless a test hands in its own
     * @param int|null $maxSeconds the time the fetching may take, COM_EVENTGALLERY_MAIL_IMAGES_MAX_SECONDS
     */
    public static function of($order, ?callable $fetch = null, ?int $maxSeconds = null): self
    {
        $result = new self($fetch, $maxSeconds);
        $lineitems = $order === null ? null : $order->getLineItems();
        if (!is_iterable($lineitems)) {
            return $result;
        }

        $position = 0;
        foreach ($lineitems as $lineitem) {
            if ($position >= COM_EVENTGALLERY_MAIL_IMAGES_MAX_COUNT) {
                break;
            }

            $file = method_exists($lineitem, 'getFile') ? $lineitem->getFile() : null;
            if ($file instanceof File) {
                $result->files[$position] = $file;
            }

            $position++;
        }

        return $result;
    }

    /**
     * What the data of the mail says for the picture of the line item at the position (from 0):
     * its cid: address, or "" for a line item without a picture in the mail.
     */
    public function addressAt(int $position): string
    {
        return isset($this->files[$position]) && !isset($this->missing[$position]) ? 'cid:' . self::CID_PREFIX . ($position + 1) : '';
    }

    /**
     * Fetches the pictures the rendered mail shows, in their order, within the limits.
     *
     * @param string $html the rendered body
     * @return bool true when the mail shows a picture it cannot have: render it again with
     *              withPictures()
     */
    public function fetchFor(string $html): bool
    {
        if (!preg_match_all('/cid:' . preg_quote(self::CID_PREFIX, '/') . '(\d+)(?![0-9])/', $html, $matches)) {
            return false;
        }

        $positions = array_unique(array_map(static fn ($number) => (int) $number - 1, $matches[1]));
        sort($positions);

        $deadline = microtime(true) + $this->maxSeconds;
        $bytes = 0;
        foreach ($this->images as $image) {
            $bytes += strlen($image['data']);
        }

        foreach ($positions as $position) {
            if (!isset($this->files[$position]) || isset($this->images[$position]) || isset($this->missing[$position])) {
                continue;
            }

            $file = $this->files[$position];
            $remaining = $deadline - microtime(true);
            if ($remaining <= 0) {
                $this->missing[$position] = true;
                continue;
            }

            try {
                $copy = ($this->fetch)($file, max(1, min(MailThumbnail::REMOTE_TIMEOUT, (int) ceil($remaining))));
                try {
                    $data = (string) file_get_contents($copy->path);
                } finally {
                    $copy->release();
                }
            } catch (\Throwable $e) {
                Container::logger()->log(LoggerInterface::GENERAL, LoggerInterface::WARNING, 'The order mail shows ' . $file->getFolderName() . '/' . $file->getFileName() . ' without its thumbnail: ' . $e->getMessage());
                $this->missing[$position] = true;
                continue;
            }

            if ($data === '' || $bytes + strlen($data) > COM_EVENTGALLERY_MAIL_IMAGES_MAX_BYTES) {
                $this->missing[$position] = true;
                continue;
            }

            $bytes += strlen($data);
            $this->images[$position] = [
                'data' => $data,
                'cid' => self::CID_PREFIX . ($position + 1),
                'name' => self::nameOf($file),
                'mime' => 'image/jpeg',
            ];
        }

        return count(array_intersect($positions, array_keys($this->missing))) > 0;
    }

    /**
     * The data of the mail with "" for every picture it cannot have, for the second rendering.
     *
     * @param \stdClass $data the data of an order mail (EmailTemplateManager::createOrderMailData())
     * @return \stdClass
     */
    public function withPictures($data)
    {
        if (!isset($data->order->imagelineitems) || !is_array($data->order->imagelineitems)) {
            return $data;
        }

        foreach (array_values($data->order->imagelineitems) as $position => $lineitem) {
            if (is_object($lineitem)) {
                $lineitem->thumburl = $lineitem->thumburl_large = $lineitem->imageurl = $this->addressAt($position);
            }
        }

        return $data;
    }

    /**
     * The pictures as EmailTemplateManager::sendMail() embeds them.
     *
     * @return array[] each with data, cid, name and mime
     */
    public function inlineImages(): array
    {
        ksort($this->images);

        return array_values($this->images);
    }

    /**
     * How many pictures the mail carries.
     */
    public function count(): int
    {
        return count($this->images);
    }

    /**
     * The name of the picture in the mail: the file name with the extension of a JPEG.
     */
    private static function nameOf(File $file): string
    {
        $name = SafeName::file(pathinfo((string) $file->getFileName(), PATHINFO_FILENAME));

        return ($name === '' ? 'image' : $name) . '.jpg';
    }
}
