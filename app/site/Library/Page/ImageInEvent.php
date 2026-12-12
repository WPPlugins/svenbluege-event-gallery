<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Page;

defined('ABSPATH') || exit;

/**
 * One image in its event: the image, its neighbours for the navigation of the page of an
 * image, and its place among the images of the event in the order of the page. It is what
 * Site\Model\SingleimageModel of the Joomla component worked out in getData(), as a value
 * which names no platform; the model asks here and keeps its properties.
 *
 * The properties carry the names the model has, because the templates of the page read them
 * as `$this->model->...` (tmpl/singleimage): a platform without that model hands the page
 * this value as its `model`.
 */
final class ImageInEvent
{
    /** @var \Svenbluege\Component\Eventgallery\Site\Library\Folder\Folder|null the event, null when there is none of that name */
    public $folder = null;

    /** @var \Svenbluege\Component\Eventgallery\Site\Library\File\File|null the image, null when the event has none of that name */
    public $file = null;

    /** @var \Svenbluege\Component\Eventgallery\Site\Library\File\File|null the image before it, itself for the first */
    public $prevFile = null;

    /** @var \Svenbluege\Component\Eventgallery\Site\Library\File\File|null the image after it, itself for the last */
    public $nextFile = null;

    public $firstFile = null;

    public $lastFile = null;

    /** @var int the place of the image, counted from 1; 0 when it was not found */
    public $position = 0;

    /** @var int the number of images of the event */
    public $overallcount = 0;

    /** @var int the first image of the page of the event which shows this image, counted from 0 */
    public $currentLimitStart = 0;

    /**
     * @param object|null $folder        the event (Folder\Folder)
     * @param string      $fileName      the name of the image
     * @param mixed       $sortColumn    the column the images of the page are sorted by, and
     * @param mixed       $sortDirection its direction, as the options of the page say them
     *                                   (the event may say otherwise, Folder::getFiles())
     * @param int         $pageSize      the number of images a page of the event shows, 0 when
     *                                   the event is not paged
     */
    public static function find(?object $folder, string $fileName, $sortColumn, $sortDirection, int $pageSize = 0): self
    {
        $image = new self();
        $image->folder = $folder;
        if ($folder === null) {
            return $image;
        }

        // the names find the place; files are built only for what the page shows, not for
        // every image of a large event
        $names = $folder->getFileNamesInOrder($sortColumn, $sortDirection);
        $count = count($names);

        $i = self::lastIndexOf($names, $fileName);
        if ($i === null) {
            return $image;
        }

        $from = max(0, $i - 1);
        $around = $folder->getFiles($from, min($count - 1, $i + 1) - $from + 1, 0, $sortColumn, $sortDirection);
        $first = $from === 0 ? ($around[0] ?? null) : ($folder->getFiles(0, 1, 0, $sortColumn, $sortDirection)[0] ?? null);
        $last = $i + 1 >= $count - 1 ? (end($around) ?: null) : ($folder->getFiles($count - 1, 1, 0, $sortColumn, $sortDirection)[0] ?? null);

        // a row getFiles() could not build shifts its offsets against the names: then the
        // files of this request are read in full, as before, so the result is never wrong
        $named = static fn ($file, int $index): bool => $file !== null && (string) $file->getFileName() === $names[$index];
        $right = count($around) === min($count - 1, $i + 1) - $from + 1 && $named($first, 0) && $named($last, $count - 1);
        foreach ($around as $k => $file) {
            $right = $right && $named($file, $from + $k);
        }
        if (!$right) {
            $files = $folder->getFiles(0, -1, 0, $sortColumn, $sortDirection);
            $count = count($files);
            $i = self::lastIndexOf(array_map(static fn ($file): string => (string) $file->getFileName(), $files), $fileName);
            if ($i === null) {
                return $image;
            }
            $from = max(0, $i - 1);
            $around = array_slice($files, $from, min($count - 1, $i + 1) - $from + 1);
            $first = $files[0];
            $last = $files[$count - 1];
        }

        $image->file = $around[$i - $from];
        $image->prevFile = $around[0];
        $image->nextFile = end($around);
        $image->firstFile = $first;
        $image->lastFile = $last;
        $image->overallcount = $count;
        $image->position = $i + 1;
        $image->currentLimitStart = $pageSize > 0 ? $i - ($i % $pageSize) : 0;

        return $image;
    }

    /** Of two rows with one name the last one is the image; null when there is none. */
    private static function lastIndexOf(array $names, string $fileName): ?int
    {
        $found = array_keys($names, $fileName, true);

        return $found === [] ? null : end($found);
    }

    /**
     * The place of the image in its event, for the words which name it: the position counted
     * from 1 and the number of images, or nulls when they are not known.
     *
     * @param mixed $position
     * @param mixed $count
     *
     * @return array{0: ?int, 1: ?int}
     */
    public static function place($position, $count): array
    {
        $position = (int) $position;
        $count = (int) $count;

        return $position > 0 && $count > 0 ? [$position, $count] : [null, null];
    }
}
