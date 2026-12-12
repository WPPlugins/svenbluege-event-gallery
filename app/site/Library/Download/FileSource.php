<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Download;

use Svenbluege\Component\Eventgallery\Site\Library\Access\DownloadSize;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\File\File;

defined('ABSPATH') || exit;

/**
 * Where the bytes of a file come from: one source per folder type, which provides the
 * large image or the original as a file on the local disk (LocalCopy). The access policy
 * decides which size a visitor gets; the source only knows how to fetch it. The download
 * route, the purchased files, the ZIP of an order and the images embedded into mails all
 * fetch through here; until 7.0.0 each of them had its own fetch per storage.
 *
 * The event of a file names its source (Folder::fileSource()), so that a platform which
 * carries only the local events loads no class of the other storages.
 */
abstract class FileSource
{
    /** seconds a fetch from outside the server may take: enough for a large image or a video */
    public const TIMEOUT = 30;

    protected File $file;

    final public function __construct(File $file)
    {
        $this->file = $file;
    }

    /**
     * The source of the storage of the file's event.
     */
    public static function for(File $file): self
    {
        return $file->getFolder()->fileSource($file);
    }

    /**
     * The file in the size the policy decided.
     *
     * @throws \Exception when the file could not be fetched
     */
    public function fetch(DownloadSize $size): LocalCopy
    {
        return $size === DownloadSize::Original ? $this->fetchOriginal() : $this->fetchLarge();
    }

    /**
     * The large image, COM_EVENTGALLERY_IMAGE_ORIGINAL_MAX_WIDTH; for a video the file.
     *
     * @throws \Exception when the file could not be fetched
     */
    abstract public function fetchLarge(): LocalCopy;

    /**
     * The uploaded file, or what the storage has closest to it.
     *
     * @throws \Exception when the file could not be fetched
     */
    abstract public function fetchOriginal(): LocalCopy;

    /**
     * A thumbnail of the image - for a video its still - in a size of the thumbnail set
     * (SizeSet): the cached thumbnail of a local file, the object of the thumbnail bucket of
     * S3, the image of that size at Flickr or Google Photos. It is the file the storage has;
     * Library\Helper\MailThumbnail makes a JPEG of it for the mails.
     *
     * @param int $size a size of the thumbnail set
     * @param int $timeout seconds a fetch from Flickr or Google Photos may take
     * @throws \Exception when the file could not be fetched
     */
    abstract public function fetchThumbnail(int $size, int $timeout = self::TIMEOUT): LocalCopy;

    /**
     * The address a mail thumbnail of this width is sent on to, for a storage which hands out a
     * JPEG of that size itself (Flickr has the sizes, Google renders one on request); null when
     * the route makes the JPEG of the thumbnail (Helper\MailThumbnail).
     */
    public function mailThumbnailAddress(int $width): ?string
    {
        return null;
    }

    /**
     * A new temporary file in the folder the platform keeps the files of a request in
     * (Port\PathsInterface::temporary()).
     */
    protected function temporaryPath(): string
    {
        return tempnam(Container::paths()->temporary(), 'eg_dl');
    }
}
