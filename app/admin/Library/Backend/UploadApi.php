<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Administrator\Library\Backend;

use Svenbluege\Component\Eventgallery\Site\Library\Common\ImageProcessor;
use Svenbluege\Component\Eventgallery\Site\Library\Common\MediaHelper;
use Svenbluege\Component\Eventgallery\Site\Library\Common\Quoted;
use Svenbluege\Component\Eventgallery\Site\Library\Common\SafeName;
use Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Exception\NotEnoughMemoryException;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FileFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FolderFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\Folder;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\FolderName;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\LocalFolder;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\ImageMemory;

defined('ABSPATH') || exit;

/**
 * The upload as the scripts reach it: one service with an explicit list of actions, which every
 * shell calls - the upload tasks of both clients of Joomla (Controller\UploadTaskTrait), the REST
 * routes of the WordPress plugin (Rest\AdminRoutes). The shape of SyncApi.
 *
 * - `upload` (`folder`, `file`, `doresize`, `overwrite`): stores one file in an event. `file` is
 *   the uploaded file as PHP hands it to the shell (`name`, `tmp_name`, `error`). A file the
 *   event has already is refused with 409 and `exists`, `filename` unless `overwrite` is true -
 *   the screen asks first. The answer is `filename` (the safe name it was stored under),
 *   `thumbUrl`, `warning`, `replaced`, `indexWarning`.
 * - `exists` (`folder`, `names`): which of the names the event has already, compared the way they
 *   would be stored: `existing`.
 *
 * A refusal is an error with its status and its fields (ToolAnswer::error()); a file of a kind or
 * with a content the application does not take is a 415. A refusal is an answer, not an
 * exception: the message of an exception of shared code is a fixed text, and these sentences
 * name the file. Any throwable passes through: the shell writes it to its log and answers 500
 * with a general sentence - what went wrong is for the site owner, not for who uploads.
 *
 * Who may upload, the token and the size of the request are the shell's questions, asked before
 * any work: on Joomla `core.edit`, because a publisher uploads from the frontend.
 *
 * A shell which takes less than every image and video gives the service its filter: the REST
 * routes of the plugin refuse a video, and a file or an event folder which is a link (a file
 * stored over a link would land where the link points). A file the filter refuses is a 415 with
 * the sentence of its reason, before anything is stored or replaced.
 */
final class UploadApi
{
    /** The actions, by the names the shells map their addresses to. */
    public const ACTIONS = ['upload', 'exists'];

    /** The longest name of a file: the column `file` of #__eventgallery_file is a varchar(125). */
    public const MAX_FILENAME_LENGTH = 125;

    /** The status of a file of a kind, or with a content, the application does not take. */
    public const UNSUPPORTED = 415;

    /** fn (string $folder, string $file, string $uploaded): ?string - the filter of the shell, or null for none. */
    private ?\Closure $refuses;

    /**
     * @param callable|null $refuses fn (string $folder, string $file, string $uploaded): ?string,
     *                               asked with the event folder, the safe name the file would get
     *                               and the path of the uploaded file: the sentence why the file
     *                               is not taken, or null when it is. Without it every image and
     *                               video of an allowed kind is taken, as on Joomla.
     */
    public function __construct(?callable $refuses = null)
    {
        $this->refuses = $refuses === null ? null : \Closure::fromCallable($refuses);
    }

    /**
     * Runs one action.
     *
     * @param string               $action one of ACTIONS
     * @param array<string, mixed> $input  the values of the request the action reads
     *
     * @throws \InvalidArgumentException for an action which is not in ACTIONS
     */
    public function handle(string $action, array $input = []): ToolAnswer
    {
        if (!in_array($action, self::ACTIONS, true)) {
            throw new \InvalidArgumentException('The upload has no action ' . json_encode($action, Quoted::FLAGS) . '.');
        }

        return $this->$action($input);
    }

    private function upload(array $input): ToolAnswer
    {
        $file = $input['file'] ?? null;

        return self::store(
            (string) ($input['folder'] ?? ''),
            is_array($file) ? $file : null,
            ($input['doresize'] ?? false) === true,
            ($input['overwrite'] ?? false) === true,
            $this->refuses
        );
    }

    private function exists(array $input): ToolAnswer
    {
        return self::existing((string) ($input['folder'] ?? ''), (array) ($input['names'] ?? []));
    }

    /**
     * Stores an uploaded file in an event. It says what it did and leaves the answer to the
     * shell: it prints nothing and never ends the request.
     *
     * @param array|null $uploaded  the file as PHP hands it over: name, tmp_name, error
     * @param bool       $overwrite whether the file may replace a file the event has already.
     *                              Without it such a file is refused with a 409 and nothing is
     *                              stored: a script which does not know about the question can
     *                              not replace a file by accident.
     * @param callable|null $refuses the filter of the shell (__construct()); a refused file is a 415
     *
     * @return ToolAnswer the data `filename`, `thumbUrl`, `warning`, `replaced`, `indexWarning`,
     *                    or the refusal with its status
     */
    public static function store(string $folderName, ?array $uploaded, bool $doResize, bool $overwrite, ?callable $refuses = null): ToolAnswer
    {
        $translator = Container::translator();
        $folder = self::uploadFolder($folderName);
        if ($folder instanceof ToolAnswer) {
            return $folder;
        }

        if (empty($uploaded)) {
            return ToolAnswer::error(400, $translator->t('COM_EVENTGALLERY_EVENT_UPLOAD_ERROR_NO_FILE'));
        }

        $error = self::uploadError((int) ($uploaded['error'] ?? UPLOAD_ERR_OK));
        if ($error !== null) {
            return $error;
        }

        $filename = SafeName::file((string) ($uploaded['name'] ?? ''));
        // the name the folder stores it under: a new name gets its inner extensions marked
        // (`x.php.jpg` as `x.php_.jpg`), a name the event has stays and is replaced
        if ($folder instanceof LocalFolder) {
            $filename = $folder->nameForUpload($filename);
        }
        $tmpFilename = (string) ($uploaded['tmp_name'] ?? '');

        if (strlen($filename) > self::MAX_FILENAME_LENGTH) {
            return ToolAnswer::error(400, $translator->t('COM_EVENTGALLERY_EVENT_UPLOAD_ERROR_NAME_TOO_LONG', $filename));
        }

        if (!LocalFolder::isShown($filename)) {
            return ToolAnswer::error(self::UNSUPPORTED, $translator->t('COM_EVENTGALLERY_EVENT_UPLOAD_ERROR_TYPE', $filename, join(', ', COM_EVENTGALLERY_ALLOWED_FILE_EXTENSIONS)));
        }

        $mediaHelper = new MediaHelper();
        $mime = $mediaHelper->getMimeType($tmpFilename, true);
        if (empty($mime) || !in_array($mime, COM_EVENTGALLERY_ALLOWED_MIME_TYPES)) {
            return ToolAnswer::error(self::UNSUPPORTED, $translator->t('COM_EVENTGALLERY_EVENT_UPLOAD_ERROR_CONTENT', $filename));
        }

        // what the shell does not take, asked before the question whether the file replaces one:
        // a link in the folder is no file the event may have replaced
        $reason = $refuses === null ? null : $refuses($folder->getFolderName(), $filename, $tmpFilename);
        if ($reason !== null) {
            return ToolAnswer::error(self::UNSUPPORTED, $translator->t('COM_EVENTGALLERY_NAME_FILE', $folder->getFolderName(), $filename, (string) $reason));
        }

        $fileFactory = FileFactory::getInstance();

        // Asked before anything is resized or stored. Not getFile(): that one throws for a file
        // the event does not have, which is every file which is uploaded for the first time.
        $replaced = $fileFactory->fileExists($folder->getFolderName(), $filename) || $folder->hasStoredFile($filename);

        if ($replaced && !$overwrite) {
            // {exists, filename} is how a script tells "the event has this file already" from
            // every other 4xx
            return ToolAnswer::error(409, $translator->t('COM_EVENTGALLERY_EVENT_UPLOAD_ERROR_EXISTS', $filename), ['exists' => true, 'filename' => $filename]);
        }

        if ($doResize && $mediaHelper->isImage($mime)) {
            $config = Main::getInstance();
            try {
                ImageProcessor::createThumbnailToFile($tmpFilename, $tmpFilename, $config, $config->getImage()->getResizeImageSize(), false, null, false, false);
            } catch (NotEnoughMemoryException $e) {
                // the image is too large to be scaled down here - nor would it get thumbnails
                return ToolAnswer::error(422, $translator->t('COM_EVENTGALLERY_EVENT_UPLOAD_ERROR_MEMORY', $e->describe()));
            }
        }

        // An image this server has not the memory to make thumbnails of is stored as before, and
        // the upload says why it will have none.
        $memoryShortfall = $mediaHelper->isImage($mime) ? ImageMemory::shortfallOf($tmpFilename) : null;

        // the user who uploads becomes the owner of the row (FileFactory::createFile())
        $file = $folder->uploadImageFile($tmpFilename, $filename, Container::identity()->current());

        // Every reason a folder has not to store a file ends in null: the file could not be
        // moved, S3 did not take it, the account is broken.
        if ($file === null) {
            return ToolAnswer::error(500, $translator->t('COM_EVENTGALLERY_EVENT_UPLOAD_ERROR_STORE'));
        }

        // The file is stored, with its metadata and thumbnails: this is the one update of the
        // search index of an upload (createFile() leaves it to here). An index which could not be
        // updated is no failure of the upload either.
        $indexed = $fileFactory->triggerContentChangeStateEvent($file->getFolderName(), $file->getFileName());

        return ToolAnswer::data([
            'filename' => $file->getFileName(),
            'thumbUrl' => $file->getThumbUrl(240),
            // no thumbnails for lack of memory, and unreadable EXIF data, are no failure: the file
            // is stored and shown without them
            'warning'  => self::warningOf($memoryShortfall, $file->getExif()->hasError),
            'replaced' => $replaced,
            'indexWarning' => $indexed ? null : $translator->t('COM_EVENTGALLERY_EVENT_UPLOAD_SEARCH_INDEX_WARNING'),
        ]);
    }

    /**
     * Which of these file names the event has already - the question the upload screen asks for
     * a whole selection before it sends the first file, so that a file of 12 MB does not travel
     * only to be refused. The names are compared the way they would be stored.
     *
     * @param array<mixed> $names as the files of the user are called
     *
     * @return ToolAnswer `existing`: the names, as they were given, which would replace a file;
     *                    or the refusal of the event
     */
    public static function existing(string $folderName, array $names): ToolAnswer
    {
        $folder = self::uploadFolder($folderName);
        if ($folder instanceof ToolAnswer) {
            return $folder;
        }

        $known = array_flip(FileFactory::getInstance()->getFileNames($folder->getFolderName()));
        $existing = [];

        foreach ($names as $name) {
            if (!is_string($name) || $name === '') {
                continue;
            }

            $filename = SafeName::file($name);
            if ($filename === '') {
                continue;
            }

            // store() keeps a name the event has, else it stores the name with its inner
            // extensions marked (LocalFolder::nameForUpload()): either replaces a file
            foreach (array_unique([$filename, SafeName::markInnerExtensions($filename)]) as $stored) {
                if (isset($known[$stored]) || $folder->hasStoredFile($stored)) {
                    $existing[] = $name;
                    break;
                }
            }
        }

        return ToolAnswer::data(['existing' => $existing]);
    }

    /**
     * The event of a request: the event of the folder name, letter for letter. What is no plain
     * folder name names no event (404); an event which takes no file - Flickr, a shared page of
     * Google Photos - is a 400, a request the server understood perfectly well.
     *
     * @return Folder|ToolAnswer the event, or the refusal
     */
    private static function uploadFolder(string $folderName): Folder|ToolAnswer
    {
        $folder = FolderName::isPlain($folderName) ? FolderFactory::getInstance()->getFolder($folderName) : null;

        if ($folder == null) {
            return ToolAnswer::error(404, Container::translator()->t('COM_EVENTGALLERY_EVENT_UPLOAD_ERROR_NO_EVENT'));
        }

        if (!$folder->supportsFileUpload()) {
            return ToolAnswer::error(400, Container::translator()->t('COM_EVENTGALLERY_EVENT_UPLOAD_NOT_SUPPORTED'));
        }

        return $folder;
    }

    /** The warning of a stored file: no thumbnails for lack of memory, unreadable EXIF data, or both. */
    private static function warningOf(?NotEnoughMemoryException $memoryShortfall, bool $exifError): ?string
    {
        $warnings = [];

        if ($memoryShortfall !== null) {
            $warnings[] = Container::translator()->t('COM_EVENTGALLERY_EVENT_UPLOAD_WARNING_MEMORY', $memoryShortfall->describe());
        }

        if ($exifError) {
            $warnings[] = Container::translator()->t('COM_EVENTGALLERY_EVENT_UPLOAD_EXIF_ERROR');
        }

        return count($warnings) > 0 ? implode(' ', $warnings) : null;
    }

    /**
     * What PHP says about the file of the request: a file over upload_max_filesize comes with an
     * empty tmp_name, which must end in a refusal and not in a ValueError of PHP.
     *
     * @return ToolAnswer|null the refusal, or null for a file PHP received whole
     */
    private static function uploadError(int $error): ?ToolAnswer
    {
        $translator = Container::translator();

        switch ($error) {
            case UPLOAD_ERR_OK:
                return null;
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                return ToolAnswer::error(413, $translator->t('COM_EVENTGALLERY_EVENT_UPLOAD_ERROR_TOO_LARGE', UploadLimits::maxFileSizeText()));
            case UPLOAD_ERR_PARTIAL:
                return ToolAnswer::error(400, $translator->t('COM_EVENTGALLERY_EVENT_UPLOAD_ERROR_INCOMPLETE'));
            case UPLOAD_ERR_NO_FILE:
                return ToolAnswer::error(400, $translator->t('COM_EVENTGALLERY_EVENT_UPLOAD_ERROR_NO_FILE'));
            default:
                // no temporary folder, the disk is full, an extension of PHP stopped it
                return ToolAnswer::error(500, $translator->t('COM_EVENTGALLERY_EVENT_UPLOAD_ERROR_STORE'));
        }
    }
}
