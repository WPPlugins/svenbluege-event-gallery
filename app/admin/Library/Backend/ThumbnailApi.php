<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Administrator\Library\Backend;

use Svenbluege\Component\Eventgallery\Site\Library\Common\Quoted;
use Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FileFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FolderFactory;
use Svenbluege\Component\Eventgallery\Site\Library\File\File;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\Folder;
use Svenbluege\Component\Eventgallery\Site\Library\FolderType;
use Svenbluege\Component\Eventgallery\Site\Library\Port\LoggerInterface;
use Svenbluege\Component\Eventgallery\Site\Library\S3\S3Exception;

defined('ABSPATH') || exit;

/**
 * The Thumbnail Generator and the counter of the missing thumbnails as the scripts reach them:
 * one service with an explicit list of actions, which every shell calls - the controllers of
 * Joomla, the REST routes of the WordPress plugin (Rest\AdminRoutes). The shape of SyncApi.
 *
 * - `init`: the rows of the screen (FolderRows): the local and the S3 events. No new folder:
 *   there is nothing to make a thumbnail of until the sync has read its files.
 * - `folder` (`folder`, `refreshetags`): the names of the images of an event which lack a
 *   thumbnail. `refreshetags` is on unless it is another word than `true`; an S3 event then
 *   writes the ETags of its thumbnails into the database.
 * - `files` (`folder[]`, `file[]`): the thumbnails of each named image, one answer per pair -
 *   the sizes, `sync` or `nosync`, and the error. One image never ends the batch.
 * - `missing`: how many images of the local events (where the site makes the thumbnails before
 *   they are asked for) and of the S3 events lack a thumbnail, in all and per event - the
 *   counter of the overview and the badges of the event list.
 *
 * What is not here is the shell's: the token, the permission, the session and how the answer
 * is encoded. The making of one image is a method of its own (make()), which the thumbnails of
 * the WordPress plugin call as well (Thumbnails\ThumbnailGenerator).
 */
final class ThumbnailApi
{
    /** The actions, by the names the shells map their addresses to. */
    public const ACTIONS = ['init', 'folder', 'files', 'missing'];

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
            throw new \InvalidArgumentException('The Thumbnail Generator has no action ' . json_encode($action, Quoted::FLAGS) . '.');
        }

        return $this->$action($input);
    }

    /** The rows of the screen: the events of a local folder and of S3. */
    private function init(array $input): ToolAnswer
    {
        return ToolAnswer::data(FolderRows::of([], SyncApi::foldersOf([FolderType::LOCAL, FolderType::S3])));
    }

    /** The images of an event which lack a thumbnail. */
    private function folder(array $input): ToolAnswer
    {
        $folder = (string) ($input['folder'] ?? '');
        // anything but the exact word "true" is off
        $refreshETags = strcasecmp((string) ($input['refreshetags'] ?? 'true'), 'true') === 0;

        $names = [];
        foreach (self::filesToSync($folder, $refreshETags) as $file) {
            /** @var File $file */
            $names[] = $file->getFileName();
        }

        return ToolAnswer::data([
            'folder' => $folder,
            'status' => 'sync',
            'files' => $names,
            'error' => '',
        ]);
    }

    /** The thumbnails of each image of a batch: the pairs of `folder[]` and `file[]`. */
    private function files(array $input): ToolAnswer
    {
        $folders = $input['folder'] ?? null;
        $files = $input['file'] ?? null;
        if (!is_array($folders) || !is_array($files)) {
            return ToolAnswer::data([]);
        }
        $folders = array_values($folders);
        $files = array_values($files);

        $result = [];
        for ($i = 0; $i < count($folders); $i++) {
            $folder = (string) $folders[$i];
            $file = (string) ($files[$i] ?? '');
            // One file must not end the batch: the screen shows per file what happened.
            try {
                $made = self::make($folder, $file);
                $errors = $made['errors'] ?? [];
            } catch (\Throwable $e) {
                $made = ['sizes' => []];
                $errors = [$e->getMessage()];
            }

            $result[] = [
                'foldername' => $folder,
                'filename' => $file,
                'sizes' => $made['sizes'] ?? [],
                'sync' => count($errors) === 0 ? 'sync' : 'nosync',
                'error' => implode('; ', $errors),
            ];
        }

        return ToolAnswer::data($result);
    }

    /**
     * The counter of the missing thumbnails: the local events while the site makes their
     * thumbnails before they are asked for (*Use precalculated thumbs for local images*), and
     * the S3 events. A storage which cannot be reached has no countable thumbnails: it is
     * written to the log, and the answer stays valid JSON.
     */
    private function missing(array $input): ToolAnswer
    {
        $precalculated = Main::getInstance()->getImage()->doUsePrecalculatedThumbnailsForLocalFiles();

        $count = 0;
        $perFolder = [];

        $folders = FolderFactory::getInstance()->getAllFolders();
        foreach (is_iterable($folders) ? $folders : [] as $folder) {
            /** @var Folder $folder */
            $type = (int) $folder->getFolderType()->getId();
            if (!(($precalculated && $type === FolderType::LOCAL) || $type === FolderType::S3)) {
                continue;
            }
            try {
                $files = $folder->getFilesToSync();
            } catch (S3Exception $e) {
                Container::logger()->log(LoggerInterface::GENERAL, LoggerInterface::ERROR, $e->getMessage());
                continue;
            }
            if ($files) {
                $count += count($files);
                $perFolder[$folder->getFolderName()] = count($files);
            }
        }

        return ToolAnswer::data([
            'numberOfMissingThumbnails' => $count,
            // per folder, for the badges of the event list; only folders which miss thumbnails
            'perFolder' => (object) $perFolder,
        ]);
    }

    /**
     * The images of an event which need new thumbnails.
     *
     * @param bool $refreshETags an S3 event writes the ETags of its thumbnails into the database
     *
     * @return File[]
     */
    public static function filesToSync(string $foldername, bool $refreshETags = false): array
    {
        $folder = FolderFactory::getInstance()->getFolder($foldername);
        if ($folder === null) {
            return [];
        }

        return $folder->getFilesToSync($refreshETags);
    }

    /**
     * Makes the thumbnails of one image (File::createThumbnails()).
     *
     * @return array{sizes: int[], errors: string[]} a file which vanished between the scan and
     *         now is an error, said with its name
     */
    public static function make(string $folder, string $file): array
    {
        $image = FileFactory::getInstance()->getFile($folder, $file);

        if ($image === null) {
            return ['sizes' => [], 'errors' => [Container::translator()->t('COM_EVENTGALLERY_THUMBNAILGENERATOR_FILE_GONE', $file)]];
        }

        return $image->createThumbnails();
    }
}
