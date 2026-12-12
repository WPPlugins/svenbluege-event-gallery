<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Administrator\Library\Backend;

use Svenbluege\Component\Eventgallery\Site\Library\Common\NameRefusal;
use Svenbluege\Component\Eventgallery\Site\Library\Common\Quoted;
use Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FileFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FolderFactory;
use Svenbluege\Component\Eventgallery\Site\Library\File\FileName;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\AddResult;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\Folder;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\FolderName;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\LocalFolder;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\S3Folder;
use Svenbluege\Component\Eventgallery\Site\Library\FolderType;
use Svenbluege\Component\Eventgallery\Site\Library\Manager\FolderManager;
use Svenbluege\Component\Eventgallery\Site\Library\Port\LoggerInterface;
use Svenbluege\Component\Eventgallery\Site\Library\S3\S3Exception;

defined('ABSPATH') || exit;

/**
 * Sync Database as the scripts reach it: one service with an explicit list of actions, which
 * every shell calls - the sync controller of Joomla, the REST routes of the WordPress plugin
 * (Rest\AdminRoutes). The shape of Cart\CartApi.
 *
 * - `init`: the rows of the screen (FolderRows) - the folders the storage has and the database
 *   does not, a refused name said with its sentence, and the local and S3 events.
 * - `folder` (`folder`, `foldertype`): the sync of one event, which makes an event of a new folder
 *   first; answers `folder`, `status`, `files` (the names the second phase reads), `error` and
 *   `notes`.
 * - `files` (`folder[]`, `file[]`): the sync of each named image, one answer per pair.
 *
 * What is not here is the shell's: the token, the permission and how the answer is encoded. The
 * input is what the request named, read by the shell, and so is the time the request may run.
 * The sentences are backend keys of the translator port, a storage which could not be read is
 * written to the log of the logger port, and an unpublished event is told to the search index
 * port.
 *
 * The steps both platforms share are methods of their own: the row sync of one local folder
 * (syncRows(), with the filter of the WordPress plugin) and the sync of one image (syncFile()).
 * The sync of the plugin calls them (Sync\FolderSync), so the screen, the console command and
 * WP-CLI go one way (documentation_internal/architecture/wordpress-sync-and-thumbnails.md).
 *
 * A shell which takes less than every image and video gives the service its filter: the REST
 * routes of the plugin give the test of the plugin (Sync\FolderSync::refusedFile(), for an event
 * on S3 refusedRemoteFile()), so a video, a link or a file whose content is no image gets no row
 * there either. A file the filter refuses
 * is a note with its sentence. A shell which takes less than every folder gives its folder
 * filter: the routes refuse a folder which is a link (Sync\FolderSync::refusedFolder()), which
 * then becomes no event, is listed with its sentence and is not synced.
 *
 * A shell which limits the time of a request gives the step it runs before the sync of a local
 * event or of an event on S3: the Joomla shells give the two minutes of
 * SyncModel::allowTheTimeOfASync(); WP-CLI and the REST routes give none.
 */
final class SyncApi
{
    /** The actions, by the names the shells map their addresses to. */
    public const ACTIONS = ['init', 'folder', 'files'];

    /** fn (string $folder, string $file): ?string - the file filter of the shell, or null for none. */
    private ?\Closure $refuses;

    /** fn (string $folder): ?string - the folder filter of the shell, or null for none. */
    private ?\Closure $refusesFolder;

    /** fn (): void - what the shell runs before the sync of a local or S3 event, or null for nothing. */
    private ?\Closure $beforeTheRead;

    /**
     * @param callable|null $refuses       fn (string $folder, string $file): ?string, asked for each
     *                                     file of a local folder or object of an S3 event which has
     *                                     no row: the sentence why it gets none, or null when it may
     *                                     get one. Without it every
     *                                     image and video gets a row, as on Joomla.
     * @param callable|null $refusesFolder fn (string $folder): ?string, asked for a local folder
     *                                     before it becomes an event, before its rows are synced and
     *                                     before its images are read: the sentence why not, or null
     *                                     when it may. Without it every folder may, as on Joomla.
     * @param callable|null $beforeTheRead fn (): void, run before the sync of a local event or of
     *                                     an event on S3: the time limit of the shell
     */
    public function __construct(?callable $refuses = null, ?callable $refusesFolder = null, ?callable $beforeTheRead = null)
    {
        $this->refuses = $refuses === null ? null : \Closure::fromCallable($refuses);
        $this->refusesFolder = $refusesFolder === null ? null : \Closure::fromCallable($refusesFolder);
        $this->beforeTheRead = $beforeTheRead === null ? null : \Closure::fromCallable($beforeTheRead);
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
            throw new \InvalidArgumentException('Sync Database has no action ' . json_encode($action, Quoted::FLAGS) . '.');
        }

        return $this->$action($input);
    }

    /** The rows of the screen: the new folders first, then the events the sync reads. */
    private function init(array $input): ToolAnswer
    {
        $newFolders = self::newFolders();
        // a local folder the shell refuses is listed with its sentence, and the screen leaves it unticked
        foreach ($newFolders as $newFolder) {
            if ($newFolder->getError() != null || (int) $newFolder->getFoldertype() !== FolderType::LOCAL) {
                continue;
            }
            $name = (string) $newFolder->getFolderName();
            $refused = $this->refusedByTheShell($name);
            if ($refused !== null) {
                $newFolder->setError(Container::translator()->t('COM_EVENTGALLERY_NAME_FOLDER', $name, $refused));
            }
        }

        return ToolAnswer::data(FolderRows::of($newFolders, self::folders()));
    }

    /** The sync of one event, with the option Protect Files of the site; a new event stays unpublished. */
    private function folder(array $input): ToolAnswer
    {
        $folder = (string) ($input['folder'] ?? '');
        $foldertype = isset($input['foldertype']) && $input['foldertype'] !== null ? (int) $input['foldertype'] : null;
        $protect = Main::getInstance()->getImage()->doUseHtaccessToProtectOriginalFiles();

        $synced = $this->syncEvent($folder, $foldertype, $protect, false);

        return ToolAnswer::data([
            'folder' => $folder,
            'status' => $synced['status'],
            'files' => $synced['files'],
            // the reason when the storage could not be read; dropping it left the screen with a
            // failed event and nothing to show for it
            'error' => $synced['error'] ?? '',
            // what the sync left out and why, in sentences
            'notes' => $synced['notes'] ?? [],
        ]);
    }

    /** The sync of each image of a batch: the pairs of `folder[]` and `file[]`. */
    private function files(array $input): ToolAnswer
    {
        $folders = array_values((array) ($input['folder'] ?? []));
        $files = array_values((array) ($input['file'] ?? []));

        $result = [];
        for ($i = 0; $i < count($folders); $i++) {
            $folder = urldecode((string) $folders[$i]);
            $file = urldecode((string) ($files[$i] ?? ''));
            // no image of a folder the shell refuses is read: what lies behind a link stays unread
            $refused = $this->refusedByTheShell($folder);
            $result[] = $refused === null
                ? self::syncFile($folder, $file)
                : ['sync' => 'failed', 'foldername' => $folder, 'filename' => $file, 'id' => null, 'error' => $refused];
        }

        return ToolAnswer::data($result);
    }

    /**
     * The folders the storage has and the database does not. A folder whose name the rule of a
     * folder name refuses (AddResult::getRefused()) carries the sentence of its reason as its
     * error - the screen shows it beside the folder and leaves the folder unticked, the command
     * prints it.
     *
     * @return AddResult[]
     */
    public static function newFolders(): array
    {
        return self::named(FolderManager::getInstance()->findNewFolders());
    }

    /**
     * Says why no event is made of a folder whose name is no folder name: the sentence of the
     * reason the scan found, as the error of the row.
     *
     * @param AddResult[] $newFolders
     *
     * @return AddResult[]
     */
    public static function named(array $newFolders): array
    {
        foreach ($newFolders as $newFolder) {
            if ($newFolder->getRefused() !== null && $newFolder->getError() == null) {
                $name = (string) $newFolder->getFolderName();
                $newFolder->setError(Container::translator()->t('COM_EVENTGALLERY_NAME_FOLDER', $name, self::refusedFolder($name)));
            }
        }

        return $newFolders;
    }

    /**
     * The events the sync reads: those of a local folder and of S3.
     *
     * @return Folder[]
     */
    public static function folders(): array
    {
        return self::foldersOf([FolderType::LOCAL, FolderType::S3]);
    }

    /**
     * The events of the kinds of storage named.
     *
     * @param int[] $folderTypeIds
     *
     * @return Folder[]
     */
    public static function foldersOf(array $folderTypeIds): array
    {
        $allFolders = FolderFactory::getInstance()->getAllFolders();
        if (!is_iterable($allFolders)) {
            return [];
        }

        return array_filter($allFolders, static function ($folder) use ($folderTypeIds): bool {
            /** @var Folder $folder */
            return in_array($folder->getFolderType()->getId(), $folderTypeIds);
        });
    }

    /**
     * Syncs one event and says how it went: a folder the database does not know becomes an
     * event first - not one whose name is no plain folder name (the line of the skipped
     * folders), not one whose name the rule of a folder name refuses, not one an event has in
     * another spelling (each `failed` with its sentence).
     *
     * The filters and the step of the shell apply (__construct()): a local folder the folder
     * filter refuses is `failed` with its sentence, a file the file filter refuses is a note with
     * its sentence.
     *
     * @param string   $folder     the folder name
     * @param int|null $foldertype the kind of storage of a new folder
     * @param bool     $protect    whether the files which deny the folder are written (Protect Files)
     * @param bool     $publishNew whether a folder which becomes an event is published
     *
     * @return array{status: string, files: string[], error?: string, notes?: string[]}
     */
    public function syncEvent(string $folder, ?int $foldertype, bool $protect, bool $publishNew): array
    {
        $refuses = $this->refuses;
        $folderFactory = FolderFactory::getInstance();
        $folderObject = $folderFactory->getFolder($folder);

        if ($folderObject == null) {
            // no event of a folder whose name is no plain folder name: the scan skips it, and a
            // request which names it gets the line of the skipped folders
            if (!FolderName::isPlain($folder)) {
                return ['status' => 'failed', 'files' => [], 'error' => Container::translator()->t('COM_EVENTGALLERY_SYNC_SKIPPED', $folder)];
            }
            // nor of a folder whose name the rule of a folder name refuses, or which an event
            // has in another spelling: named with its sentence
            $refused = self::refusedFolder($folder);
            if ($refused !== null) {
                return ['status' => 'failed', 'files' => [], 'error' => Container::translator()->t('COM_EVENTGALLERY_NAME_FOLDER', $folder, $refused)];
            }
            $other = LocalFolder::eventOfTheSameName($folder);
            if ($other !== null) {
                return ['status' => 'failed', 'files' => [], 'error' => Container::translator()->t('COM_EVENTGALLERY_SYNC_DATABASE_SYNC_ERROR_DUPLICATE_FOLDERNAME', $folder, $other)];
            }
            // nor of a local folder the shell refuses (a link, on the routes of the plugin)
            $byTheShell = $foldertype === null || $foldertype === FolderType::LOCAL ? $this->refusedByTheShell($folder) : null;
            if ($byTheShell !== null) {
                return ['status' => 'failed', 'files' => [], 'error' => Container::translator()->t('COM_EVENTGALLERY_NAME_FOLDER', $folder, $byTheShell)];
            }

            FolderManager::getInstance()->addNewFolder($folder, $foldertype, $publishNew);
            $folderObject = $folderFactory->getFolder($folder);

            // No event was made of the name: it is no folder - one which was deleted between
            // the scan and this request, or a request somebody made by hand
            // (LocalFolder::addNewFolder() makes an event of a directory only).
            if ($folderObject == null) {
                return ['status' => 'missing', 'files' => []];
            }
        }

        $folderType = (int) $folderObject->getFolderType()->getId();
        $folderClass = $folderObject->getFolderType()->getFolderHandlerClassname();
        if ($folderType === FolderType::LOCAL) {
            // an event whose folder the shell refuses - one which became a link - is not read
            $byTheShell = $this->refusedByTheShell($folder);
            if ($byTheShell !== null) {
                return ['status' => 'failed', 'files' => [], 'error' => $byTheShell];
            }
        }
        // How long the request may run is said by who serves it: the Joomla shells give the sync
        // of a local event and of an event on S3 two minutes (SyncModel::TIME_LIMIT), as each is
        // read file by file; WP-CLI and the REST routes give no step
        // (architecture/platform-abstraction.md).
        if ($this->beforeTheRead !== null && ($folderType === FolderType::LOCAL || $folderType === FolderType::S3)) {
            ($this->beforeTheRead)();
        }
        // the files the filter of the shell refused, by name, with the sentence of the reason
        $refused = [];
        $accepts = $refuses === null ? null : static function (string $file) use ($refuses, $folder, &$refused): bool {
            $reason = $refuses($folder, $file);
            if ($reason !== null) {
                $refused[$file] = (string) $reason;
            }

            return $reason === null;
        };
        try {
            if ($folderType === FolderType::LOCAL) {
                $syncResult = self::syncRows($folder, $protect, $accepts);
            } elseif ($folderType === FolderType::S3) {
                $syncResult = S3Folder::syncBucket($folder, $accepts);
            } else {
                $syncResult = $folderClass::syncFolder($folder, $protect);
            }
        } catch (S3Exception $e) {
            // the storage could not be listed. Nothing was changed, so report it and keep the
            // folder as it is.
            Container::logger()->log(LoggerInterface::GENERAL, LoggerInterface::ERROR, $e->getMessage());

            return ['status' => 'failed', 'files' => [], 'error' => $e->getMessage()];
        }

        $result = ['status' => '', 'files' => $syncResult['files'] ?? []];

        // Files which got no row because the event has their name in another spelling
        // (LocalFolder::rowOfTheSameName()), or because their name is no name of a file of an
        // event (File\FileName): one sentence each, which the sync screen shows in its summary
        // and the console command prints. No failure - the event is synced.
        foreach ($syncResult['skipped'] ?? [] as $skipped) {
            $result['notes'][] = isset($skipped['why'])
                ? Container::translator()->t('COM_EVENTGALLERY_NAME_FILE', $folder, $skipped['file'], (string) self::refusedFile((string) $skipped['file']))
                : Container::translator()->t('COM_EVENTGALLERY_SYNC_FILE_SKIPPED_SAME_NAME', $folder, $skipped['file'], $skipped['has']);
        }
        foreach ($refused as $file => $reason) {
            $result['notes'][] = Container::translator()->t('COM_EVENTGALLERY_NAME_FILE', $folder, (string) $file, $reason);
        }

        $result['status'] = self::word($syncResult['status'], ['nosync', 'sync', 'deleted'], '');

        // The folder of the event is gone. The sync deletes no event: it unpublished it
        // ("unpublished"), or found it unpublished already and changed nothing ("missing") -
        // LocalFolder::folderIsGone(). The sync screen and the console command name the event
        // with COM_EVENTGALLERY_SYNC_UNPUBLISHED and COM_EVENTGALLERY_SYNC_FOLDER_MISSING.
        $unpublished = $syncResult['status'] == FolderManager::$SYNC_STATUS_UNPUBLISHED;
        if ($unpublished || $syncResult['status'] == FolderManager::$SYNC_STATUS_MISSING) {
            $result['status'] = $unpublished ? 'unpublished' : 'missing';

            if ($unpublished) {
                // as Unpublish of the list of the events tells it: the search index takes the event out
                Container::searchIndex()->changeState('com_eventgallery.event', [(int) $folderObject->getId()], 0);
            }
        }

        return $result;
    }

    /** The sentence why the folder filter of the shell refuses a folder, or null. */
    private function refusedByTheShell(string $folder): ?string
    {
        $reason = $this->refusesFolder !== null ? ($this->refusesFolder)($folder) : null;

        return $reason === null ? null : (string) $reason;
    }

    /**
     * The row sync of one local folder: the rows of the files which are gone go, every file
     * without a row gets one (LocalFolder::syncDirectory()). The filter is the say of the
     * WordPress plugin about what gets a row (Sync\FolderSync); without it every image and video
     * gets one, as on Joomla.
     *
     * @param callable|null $accepts fn (string $file): bool, asked for a file without a row
     *
     * @return array `status`, `files` and `skipped`, as LocalFolder::syncDirectory() answers
     */
    public static function syncRows(string $folder, bool $protect, ?callable $accepts = null): array
    {
        return LocalFolder::syncDirectory($folder, $protect, $accepts);
    }

    /**
     * The sync of one image which has a row: its size and what its camera and its editor wrote
     * into it are read into the row (File::syncFile()).
     *
     * @return array{sync: string, foldername: string, filename: string, id: mixed, error: string}
     *         sync is `sync`, `nosync`, `deleted` or `failed`; error the message of what the
     *         sync threw, which may be empty (`failed` says the failure). An Error is caught as
     *         well: a row of a kind whose class the WordPress plugin does not hold (a video)
     *         fails alone, not the batch.
     */
    public static function syncFile(string $foldername, string $filename): array
    {
        $file = FileFactory::getInstance()->getFile($foldername, $filename);

        $syncResult = FolderManager::$SYNC_STATUS_FAILED;
        $error = '';

        try {
            if (null != $file) {
                $syncResult = $file->syncFile();
            }
        } catch (\Throwable $e) {
            $syncResult = FolderManager::$SYNC_STATUS_FAILED;
            $error = $e->getMessage();
        }

        return [
            'sync' => self::word($syncResult, ['nosync', 'sync', 'deleted', 'failed'], ''),
            'foldername' => $foldername,
            'filename' => $filename,
            'id' => $file !== null ? $file->getId() : null,
            'error' => $error,
        ];
    }

    /**
     * The word of a status of FolderManager, when it is one of the words asked for.
     *
     * @param string[] $words
     */
    private static function word($status, array $words, string $otherwise): string
    {
        $all = [
            'nosync' => FolderManager::$SYNC_STATUS_NOSYNC,
            'sync' => FolderManager::$SYNC_STATUS_SYNC,
            'deleted' => FolderManager::$SYNC_STATUS_DELTED,
            'failed' => FolderManager::$SYNC_STATUS_FAILED,
        ];
        foreach ($words as $word) {
            if ($status == $all[$word]) {
                return $word;
            }
        }

        return $otherwise;
    }

    /** The sentence why no event is made of a folder of that name, with the name which would do; null for a name which is one. */
    private static function refusedFolder(string $name): ?string
    {
        $why = FolderName::refusal($name);

        return $why === null ? null : NameRefusal::sentence($why, $name, true);
    }

    /** The sentence why a file of that name gets no row; null for a name which is one. */
    private static function refusedFile(string $name): ?string
    {
        $why = FileName::refusal($name);

        return $why === null ? null : NameRefusal::sentence($why, $name, false);
    }
}
