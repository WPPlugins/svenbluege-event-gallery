<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Administrator\Library\Backend;

use Svenbluege\Component\Eventgallery\Site\Library\Common\SafeName;
use Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\Folder;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\FolderName;

defined('ABSPATH') || exit;

/**
 * What the upload screen prints of one event, the same on every platform: the template
 * (admin/tmpl/upload/default.php) asks this, and the view of the platform hands the rest - the
 * client, the size limit, the token and its header, where the summary leads, the addresses of
 * Google Photos and of Smart Search. See documentation_internal/concepts/upload-screen.md, "One
 * screen, two clients".
 *
 * The addresses of the two tasks are internal addresses, which the URL builder of the platform
 * makes the address of a task (Joomla) or of a route (the WordPress plugin). `view=upload` stays
 * in them: the site router of Joomla leaves that view alone, without it `folder` would become a
 * path segment.
 */
final class UploadScreen
{
    public function __construct(private readonly Folder $folder)
    {
    }

    /** The folder of the event. */
    public function folderName(): string
    {
        return (string) $this->folder->getFolderName();
    }

    /**
     * The name of the event, as the event list and the maintenance screens call it: its display
     * name, the folder where it has none.
     */
    public function eventName(): string
    {
        $name = trim((string) $this->folder->getDisplayName());

        return $name === '' ? $this->folderName() : $name;
    }

    /** Whether the card names the folder below the name: only where it says something the name does not. */
    public function namesTheFolder(): bool
    {
        return $this->eventName() !== $this->folderName();
    }

    /** Whether the folder of the event takes files: local and S3 events do, Flickr and Google Photos not. */
    public function takesFiles(): bool
    {
        return $this->folder->supportsFileUpload();
    }

    /**
     * Whether the folder has a plain name, which an upload takes: one folder name - with a blank
     * or an umlaut in it as well, which the sync takes since 7.0.0.
     */
    public function hasPlainName(): bool
    {
        return FolderName::isPlain($this->folderName());
    }

    /**
     * The folder name with what is not safe taken out (the rule of Joomla's Folder::makeSafe()):
     * what the warning of a folder without a plain name proposes.
     */
    public function safeFolderName(): string
    {
        return SafeName::folder($this->folderName());
    }

    /** The endings the server takes, for a person: "JPG, JPEG, PNG". */
    public function types(): string
    {
        return strtoupper(implode(', ', UploadLimits::allowedExtensions()));
    }

    /** The endings the server takes, as the JSON list the script reads. */
    public function extensionsJson(): string
    {
        return (string) json_encode(UploadLimits::allowedExtensions());
    }

    /** The value of the accept attribute of the file input. */
    public function accept(): string
    {
        return UploadLimits::acceptAttribute();
    }

    /**
     * The limit of a file for a sentence, or '' for no limit.
     *
     * @param int $maxFileSize the limit the view hands over, in bytes; 0 for none
     */
    public function limitText(int $maxFileSize): string
    {
        return $maxFileSize > 0 ? UploadLimits::formatBytes($maxFileSize) : '';
    }

    /** The edge in pixels an image is scaled down to before it is stored, when the user wants it. */
    public function resizeSize(): int
    {
        return (int) Main::getInstance()->getImage()->getResizeImageSize();
    }

    /** Whether *Scale images down* is ticked when the page opens. */
    public function resizes(): bool
    {
        return (bool) Main::getInstance()->getImage()->doResizeOnUpload();
    }

    /** The language of the page (the translator port), which the script formats numbers in. */
    public function locale(): string
    {
        return Container::translator()->tag();
    }

    /** The internal address of the upload of one file into this event. */
    public function uploadAddress(): string
    {
        return $this->taskAddress('upload.upload');
    }

    /** The internal address of the question which names of a selection the event has already. */
    public function existsAddress(): string
    {
        return $this->taskAddress('upload.exists');
    }

    /** The texts of the script and of the batch panel, as the JSON of data-i18n, not escaped. */
    public function texts(): string
    {
        return BatchTexts::json(UploadTexts::KEYS);
    }

    private function taskAddress(string $task): string
    {
        return 'index.php?option=com_eventgallery&view=upload&task=' . $task . '&format=json&folder=' . rawurlencode($this->folderName());
    }
}
