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
use Svenbluege\Component\Eventgallery\Administrator\Library\Event\EventListData;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\Folder;

defined('ABSPATH') || exit;

/**
 * The manual order of the images of one event: the column `ordering` of #__eventgallery_file, which
 * the site sorts by when the event is sorted by "Manual order" - in the direction of the event, then
 * by file name, as Folder::getFiles() does.
 *
 * Every change here touches the images of this one event and nothing else, and only their column
 * `ordering`. A move first numbers the images 1..n in the order the list shows them when they are
 * not numbered yet - after an upload they are all 0 - or two share a number, so that a move never
 * throws an image to the end of the list. See documentation_internal/concepts/image-screens.md,
 * "Ordering".
 */
class FileOrdering
{
    /**
     * @var DatabaseInterface
     */
    private $db;

    /**
     * @var string the folder of the event
     */
    private $folder;

    /**
     * @var string ASC or DESC, the direction of the manual order of the event
     */
    private $direction;

    public function __construct(DatabaseInterface $db, string $folder, string $direction)
    {
        $this->db = $db;
        $this->folder = $folder;
        $this->direction = strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC';
    }

    /**
     * The manual order of the images of an event, in the direction of the event.
     */
    public static function of(DatabaseInterface $db, Folder $folder): self
    {
        return new self($db, (string)$folder->getFolderName(), FileListData::folderOrder($folder)['direction']);
    }

    /**
     * Whether the images of an event can be put in order by hand: the source knows an order of its
     * own (not Flickr) and takes changes of the image data, and the event is sorted by the manual
     * order. The list, the inline editor and FileModel::moveTo() ask the same question.
     */
    public static function isManual(Folder $folder): bool
    {
        return $folder->isSortable() && $folder->supportsImageDataEditing()
            && FileListData::folderOrder($folder)['attribute'] === 'ordering';
    }

    /**
     * Every image of the event with its ordering, in the order the list and the site show them in
     * the manual order: by ordering in the direction of the event, then by file name.
     *
     * @return array<int, object> rows with id, ordering and file
     */
    public function sequence(): array
    {
        $db = $this->db;
        $folder = $this->folder;
        $query = $db->getQuery(true)
            ->select([$db->quoteName('id'), $db->quoteName('ordering'), $db->quoteName('file')])
            ->from($db->quoteName('#__eventgallery_file'))
            ->where($db->quoteName('folder') . ' = :folder')
            ->bind(':folder', $folder, ParameterType::STRING)
            ->order($db->quoteName('ordering') . ' ' . $this->direction)
            ->order($db->quoteName('file') . ' ASC')
            ->order($db->quoteName('id') . ' ASC');

        return array_values($db->setQuery($query)->loadObjectList());
    }

    /**
     * Gives the images the numbers 1..n in the order of the sequence - the first image of a
     * descending order gets the highest number - and writes only the numbers which change.
     *
     * @param array<int, object> $sequence rows with id and ordering, in the order they shall keep
     * @return int the number of images whose number changed
     */
    public function number(array $sequence): int
    {
        $current = [];
        foreach ($sequence as $row) {
            $current[(int)$row->id] = $row->ordering === null ? null : (int)$row->ordering;
        }

        $changed = 0;
        foreach (EventListData::numbering($sequence, $this->direction) as $id => $ordering) {
            if ($current[$id] === $ordering) {
                continue;
            }
            $this->write($id, $ordering);
            $changed++;
        }

        return $changed;
    }

    /**
     * The sequence, numbered first if it has to be: one image has no number or 0, or two share one
     * (EventListData::needsNumbering(), the rule of the event list).
     *
     * @return array<int, object>
     */
    public function numberedSequence(): array
    {
        $sequence = $this->sequence();
        if (EventListData::needsNumbering($sequence)) {
            $this->number($sequence);
            $sequence = $this->sequence();
        }

        return $sequence;
    }

    /**
     * The place of an image in the manual order, 1 for the first image; null for an image the
     * event does not have.
     */
    public function positionOf(int $id): ?int
    {
        foreach ($this->sequence() as $index => $row) {
            if ((int)$row->id === $id) {
                return $index + 1;
            }
        }

        return null;
    }

    /**
     * One step of an arrow: -1 moves the image one place up in the list as it is shown, 1 one place
     * down - across a page of the list, too, because the sequence holds every image. The image and
     * its neighbour swap their numbers.
     *
     * @return int|null the new position, null at an end of the list or for an image of another event
     */
    public function move(int $id, int $delta): ?int
    {
        $delta = $delta < 0 ? -1 : 1;
        $sequence = $this->numberedSequence();

        $index = $this->indexOf($sequence, $id);
        if ($index === null || !isset($sequence[$index + $delta])) {
            return null;
        }

        $current = $sequence[$index];
        $neighbour = $sequence[$index + $delta];

        $this->write((int)$current->id, (int)$neighbour->ordering);
        $this->write((int)$neighbour->id, (int)$current->ordering);

        return $index + $delta + 1;
    }

    /**
     * Moves an image to a place in the list as it is shown (1 is the first place); a place beyond
     * the ends is the first or the last one. The images between the old and the new place shift by
     * one, all of them keep numbers 1..n.
     *
     * @return int|null the new position, null for an image of another event
     */
    public function moveTo(int $id, int $position): ?int
    {
        $sequence = $this->numberedSequence();

        $index = $this->indexOf($sequence, $id);
        if ($index === null) {
            return null;
        }

        $target = max(0, min(count($sequence) - 1, $position - 1));
        if ($target === $index) {
            return $target + 1;
        }

        $moved = array_splice($sequence, $index, 1);
        array_splice($sequence, $target, 0, $moved);
        $this->number($sequence);

        return $target + 1;
    }

    /**
     * Numbers the images by a column: the file name or the date taken, ascending or descending,
     * then by file name. "ordering" numbers them in the order the list shows them, which keeps the
     * order and closes gaps. The direction of the manual order decides which end gets 1, so that
     * the list shows the images in the chosen order afterwards.
     *
     * @return int the number of images of the event
     */
    public function numberBy(string $attribute, string $direction): int
    {
        if ($attribute === 'ordering') {
            $sequence = $this->sequence();
        } else {
            $column = $attribute === 'creation_date' ? 'creation_date' : 'file';
            $dirn = strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC';
            $db = $this->db;
            $folder = $this->folder;
            $query = $db->getQuery(true)
                ->select([$db->quoteName('id'), $db->quoteName('ordering'), $db->quoteName('file')])
                ->from($db->quoteName('#__eventgallery_file'))
                ->where($db->quoteName('folder') . ' = :folder')
                ->bind(':folder', $folder, ParameterType::STRING)
                ->order($db->quoteName($column) . ' ' . $dirn)
                ->order($db->quoteName('file') . ' ' . $dirn)
                ->order($db->quoteName('id') . ' ASC');
            $sequence = array_values($db->setQuery($query)->loadObjectList());
        }

        $this->number($sequence);

        return count($sequence);
    }

    /**
     * Sets every number of the event to 0, the state after an upload: the site shows them by file
     * name then.
     */
    public function clear(): void
    {
        $db = $this->db;
        $folder = $this->folder;
        $query = $db->getQuery(true)
            ->update($db->quoteName('#__eventgallery_file'))
            ->set($db->quoteName('ordering') . ' = 0')
            ->where($db->quoteName('folder') . ' = :folder')
            ->bind(':folder', $folder, ParameterType::STRING);
        $db->setQuery($query)->execute();
    }

    private function indexOf(array $sequence, int $id): ?int
    {
        foreach ($sequence as $index => $row) {
            if ((int)$row->id === $id) {
                return $index;
            }
        }

        return null;
    }

    /**
     * Only the column ordering, and only for an image of this event: who changed the image and when
     * stays as it was.
     */
    private function write(int $id, int $ordering): void
    {
        $db = $this->db;
        $folder = $this->folder;
        $query = $db->getQuery(true)
            ->update($db->quoteName('#__eventgallery_file'))
            ->set($db->quoteName('ordering') . ' = :ordering')
            ->where($db->quoteName('id') . ' = :id')
            ->where($db->quoteName('folder') . ' = :folder')
            ->bind(':ordering', $ordering, ParameterType::INTEGER)
            ->bind(':id', $id, ParameterType::INTEGER)
            ->bind(':folder', $folder, ParameterType::STRING);
        $db->setQuery($query)->execute();
    }
}
