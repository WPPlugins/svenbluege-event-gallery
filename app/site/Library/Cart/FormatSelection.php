<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Cart;

use Svenbluege\Component\Eventgallery\Site\Library\Access\ImageAccess;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FileFactory;
use Svenbluege\Component\Eventgallery\Site\Library\File\File;
use Svenbluege\Component\Eventgallery\Site\Library\ImageType;
use Svenbluege\Component\Eventgallery\Site\Library\ImageTypeSet;

defined('ABSPATH') || exit;

/**
 * What the format dialog for several images offers: the images of a selection the visitor may
 * buy, every format one of them offers, and which formats not all of them offer.
 *
 * Files may have different image type sets, and a video does not support every format an
 * image does. The dialog shows every format any of the files offers, so the buyer sees what
 * exists, but a format which not all files offer is disabled and lists the files it cannot be
 * applied to. Only the common formats can be added to the whole selection.
 */
final class FormatSelection
{
    /**
     * Upper bound for the number of images one dialog handles.
     */
    public const MAX_ITEMS = 200;

    /**
     * @param File[]                      $files                 the images which passed the checks
     * @param array<string, ImageType[]>  $imagetypegroups       every format one of them offers, grouped like ImageTypeSet::getImageTypeGroups()
     * @param array<int, File[]>          $unavailableImageTypes for every format which not all images offer: the images which do not offer it, by the id of the format
     * @param int                         $commonImageTypeCount  the number of formats every image offers
     */
    private function __construct(
        public readonly array $files,
        public readonly array $imagetypegroups,
        public readonly array $unavailableImageTypes,
        public readonly int $commonImageTypeCount
    ) {
    }

    /**
     * The items of a selection as the request named them: the list the script sends, decoded
     * (a JSON list of objects with folder and file). Anything which is no such entry is left
     * out, an image named twice counts once, and no more than MAX_ITEMS are taken. The names
     * are texts: an event or a file named `0` is one.
     *
     * @param mixed $decoded what the request carried, decoded
     * @return array<int, array{folder: string, file: string}>
     */
    public static function items(mixed $decoded): array
    {
        if (!is_array($decoded)) {
            return [];
        }

        $items = [];
        $seen = [];

        foreach ($decoded as $entry) {
            if (!is_array($entry) || empty($entry['folder']) || empty($entry['file'])) {
                continue;
            }

            $folder = (string) $entry['folder'];
            $file = (string) $entry['file'];
            $key = $folder . '|' . $file;

            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;

            $items[] = ['folder' => $folder, 'file' => $file];

            if (count($items) >= self::MAX_ITEMS) {
                break;
            }
        }

        return $items;
    }

    /**
     * The selection of these items: the files of the items which exist and which the visitor may
     * buy, and their formats. The bulk add checks again before anything reaches the cart; this
     * only keeps the dialog from offering formats for other images.
     *
     * @param array<int, array{folder: string, file: string}> $items as items() answers them
     */
    public static function of(array $items, ImageAccess $access): self
    {
        $fileFactory = FileFactory::getInstance();
        $files = [];

        foreach ($items as $item) {
            try {
                $file = $fileFactory->getFile($item['folder'], $item['file']);
            } catch (\Exception $e) {
                continue;
            }

            if (!is_object($file) || !$access->canBuy($file)->allowed) {
                continue;
            }

            $files[] = $file;
        }

        return self::ofFiles($files);
    }

    /**
     * @param File[] $files
     */
    public static function ofFiles(array $files): self
    {
        if (count($files) === 0) {
            return new self([], [], [], 0);
        }

        $union = [];
        $supporting = [];

        foreach ($files as $index => $file) {
            $imagetypes = $file->getImageTypeSet()->getImageTypes(true, $file->getType());
            foreach ($imagetypes as $imagetype) {
                /* @var ImageType $imagetype */
                $id = $imagetype->getId();
                $union[$id] = $imagetype;
                $supporting[$id][$index] = true;
            }
        }

        $unavailable = [];
        $common = 0;
        foreach ($union as $id => $imagetype) {
            $missing = [];
            foreach ($files as $index => $file) {
                if (!isset($supporting[$id][$index])) {
                    $missing[] = $file;
                }
            }
            if (count($missing) > 0) {
                $unavailable[$id] = $missing;
            } else {
                $common++;
            }
        }

        return new self($files, ImageTypeSet::groupImageTypes(array_values($union)), $unavailable, $common);
    }

    /**
     * @return ImageTypeSet|null the set of the first image, which the dialog describes
     */
    public function imageset(): ?ImageTypeSet
    {
        return count($this->files) > 0 ? $this->files[0]->getImageTypeSet() : null;
    }
}
