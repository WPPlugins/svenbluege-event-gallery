<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Administrator\Library\File;

use Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface;
use Svenbluege\Eventgallery\Vendor\Joomla\Database\ParameterType;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FileFactory;
use Svenbluege\Component\Eventgallery\Site\Library\File\File;
use Svenbluege\Component\Eventgallery\Site\Library\File\FileRecord;

defined('ABSPATH') || exit;

/**
 * What the tasks of the image list write, on every platform alike (concepts/image-screens.md,
 * "Who prepares what"):
 *
 * - the two flags of an image (Main image, Show in the image list) through the records port, so an
 *   image is stored as any change of it - `modified` follows (File\FileRecord);
 * - Published as the column alone, as Joomla's table writes it - `modified` stays. Joomla's list
 *   goes through its AdminModel instead, whose plugins tell Smart Search;
 * - Delete: the rows through the records port (or through who calls: Joomla's AdminModel, which
 *   checks core.delete per row), then the original and the thumbnails of the rows which really went;
 * - Delete thumbnails of the checked images, and Reset Hits of the images of one event.
 *
 * The caller has checked the permission of the task (core.edit.state for the flags and Published,
 * core.edit for the thumbnails and the hits, core.delete for Delete) and tells Smart Search of a
 * change where its platform has it.
 */
final class FileStates
{
    /** The columns of the two flags: Main image, and Show in the image list stored inverted. */
    public const FLAGS = ['ismainimage', 'ismainimageonly'];

    /**
     * Sets a flag of the images through the records port.
     *
     * @param int[]  $ids  the checked images, whole numbers
     * @param string $flag one of FLAGS
     * @return int[] the images which were written; an id no image has is skipped
     *
     * @throws \InvalidArgumentException for a column which is no flag
     */
    public static function flag(array $ids, string $flag, bool $on): array
    {
        if (!\in_array($flag, self::FLAGS, true)) {
            throw new \InvalidArgumentException('An image has no flag ' . json_encode($flag) . '.');
        }

        $records = Container::records();
        $written = [];
        foreach (self::existing($ids) as $id) {
            if ($records->save(FileRecord::NAME, [FileRecord::KEY => $id, $flag => $on ? 1 : 0]) !== false) {
                $written[] = $id;
            }
        }

        return $written;
    }

    /**
     * Publishes or unpublishes the images as Joomla's table writes the state: the column alone,
     * `modified` stays.
     *
     * @param int[] $ids the checked images, whole numbers
     * @return int[] the images which were written
     */
    public static function publish(array $ids, bool $published): array
    {
        $images = self::existing($ids);
        if ($images === []) {
            return [];
        }

        $state = $published ? 1 : 0;
        $db = self::database();
        $db->setQuery($db->getQuery(true)
            ->update($db->quoteName(FileRecord::TABLE))
            ->set($db->quoteName('published') . ' = :state')
            ->whereIn($db->quoteName(FileRecord::KEY), $images, ParameterType::INTEGER)
            ->bind(':state', $state, ParameterType::INTEGER))
            ->execute();

        return $images;
    }

    /**
     * Deletes the images: the rows, then the original and the thumbnails of each row which went.
     * A row which is still there afterwards - the platform refused it - keeps its files.
     *
     * @param int[]                       $ids        the checked images, whole numbers
     * @param callable(int[]): mixed|null $deleteRows deletes the rows of the images which exist;
     *                                                by default each through the records port.
     *                                                Joomla deletes the checked ids through its
     *                                                AdminModel, which checks core.delete per row
     * @return int[] the images whose rows went
     */
    public static function delete(array $ids, ?callable $deleteRows = null): array
    {
        $images = self::existing($ids);
        /** @var FileFactory $fileFactory */
        $fileFactory = FileFactory::getInstance();
        $files = [];
        foreach ($images as $id) {
            $file = $fileFactory->getFileById($id);
            if ($file instanceof File) {
                $files[$id] = $file;
            }
        }

        if ($deleteRows === null) {
            $records = Container::records();
            $deleteRows = static function (array $rows) use ($records): void {
                foreach ($rows as $id) {
                    $records->delete(FileRecord::NAME, $id);
                }
            };
        }
        $deleteRows($images);

        $left = self::existing($images);
        $gone = array_values(array_diff($images, $left));
        foreach ($gone as $id) {
            if (isset($files[$id])) {
                $files[$id]->deleteImageFile();
            }
        }

        return $gone;
    }

    /**
     * Deletes the thumbnails of the images; the originals stay, and the thumbnails are made again
     * when they are asked for.
     *
     * @param int[] $ids the checked images, whole numbers
     * @return int[] the images whose thumbnails were deleted
     */
    public static function deleteThumbnails(array $ids): array
    {
        /** @var FileFactory $fileFactory */
        $fileFactory = FileFactory::getInstance();
        $done = [];
        foreach (self::existing($ids) as $id) {
            $file = $fileFactory->getFileById($id);
            if ($file instanceof File) {
                $file->deleteThumbnails();
                $done[] = $id;
            }
        }

        return $done;
    }

    /**
     * Sets the hits of every image of one event to 0; the images of every other event keep theirs.
     *
     * @param string $folder the folder name of the event
     */
    public static function resetHits(string $folder): void
    {
        if ($folder === '') {
            return;
        }
        $db = self::database();
        $db->setQuery($db->getQuery(true)
            ->update($db->quoteName(FileRecord::TABLE))
            ->set($db->quoteName('hits') . ' = 0')
            ->where($db->quoteName('folder') . ' = :folder')
            ->bind(':folder', $folder, ParameterType::STRING))
            ->execute();
    }

    /**
     * The ids of the images which exist, in the order given, each once.
     *
     * @param int[] $ids whole numbers
     * @return int[]
     */
    public static function existing(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn (int $id): bool => $id > 0)));
        if ($ids === []) {
            return [];
        }
        $db = self::database();
        $found = array_map('intval', $db->setQuery($db->getQuery(true)
            ->select($db->quoteName(FileRecord::KEY))
            ->from($db->quoteName(FileRecord::TABLE))
            ->whereIn($db->quoteName(FileRecord::KEY), $ids, ParameterType::INTEGER))
            ->loadColumn());

        return array_values(array_filter($ids, static fn (int $id): bool => \in_array($id, $found, true)));
    }

    private static function database(): DatabaseInterface
    {
        return Container::get(DatabaseInterface::class);
    }
}
