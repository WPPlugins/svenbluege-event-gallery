<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Administrator\Library\Event;

use Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface;
use Svenbluege\Eventgallery\Vendor\Joomla\Database\ParameterType;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FolderFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\FolderRecord;

defined('ABSPATH') || exit;

/**
 * The arrows of the event list, on every platform: the order of all events while the list is
 * sorted by ordering, their numbering 1..n, and the move of one event one place. The write of the
 * two positions which swap is the platform's - Joomla stores the row through its table, the
 * WordPress plugin through the records port -, so both store the event as any change of it.
 * See documentation_internal/concepts/event-screens.md, "The arrows".
 */
final class EventOrder
{
    /**
     * @param object|null $db the database (DatabaseInterface); null for the one of the container
     */
    public function __construct(private readonly ?object $db = null)
    {
    }

    private function db(): DatabaseInterface
    {
        return $this->db ?? Container::get(DatabaseInterface::class);
    }

    /**
     * Every event with its ordering, in the order the list shows the events while it is sorted
     * by ordering in the given direction: the ordering, then the id in the same direction.
     *
     * @return array<int, object> rows with id and ordering
     */
    public function sequence(string $direction): array
    {
        $direction = strtoupper($direction) === 'ASC' ? 'ASC' : 'DESC';
        $db = $this->db();
        $query = $db->getQuery(true)
            ->select([$db->quoteName('id'), $db->quoteName('ordering')])
            ->from($db->quoteName(FolderRecord::TABLE))
            ->order($db->quoteName('ordering') . ' ' . $direction)
            ->order($db->quoteName('id') . ' ' . $direction);

        return $db->setQuery($query)->loadObjectList();
    }

    /**
     * Numbers every event 1..n in the order the list shows them (EventListData::numbering()), so
     * that the arrows can move an event: they swap the numbers of two neighbours. Only the column
     * ordering changes; who changed an event and when stays as it was.
     *
     * @param array<int, object> $sequence see sequence()
     */
    public function number(array $sequence, string $direction): void
    {
        $db = $this->db();
        $current = [];
        foreach ($sequence as $row) {
            $current[(int)$row->id] = $row->ordering === null ? null : (int)$row->ordering;
        }

        foreach (EventListData::numbering($sequence, $direction) as $id => $ordering) {
            if ($current[$id] === $ordering) {
                continue;
            }
            $query = $db->getQuery(true)
                ->update($db->quoteName(FolderRecord::TABLE))
                ->set($db->quoteName('ordering') . ' = :ordering')
                ->where($db->quoteName('id') . ' = :id')
                ->bind(':ordering', $ordering, ParameterType::INTEGER)
                ->bind(':id', $id, ParameterType::INTEGER);
            $db->setQuery($query)->execute();
        }

        FolderFactory::clear();
    }

    /**
     * One step of an arrow of the list: orderup gives the event the next lower ordering - in an
     * ascending list the place of the event before it, in a descending list the place of the
     * event after it -, orderdown the next higher one. The first move numbers the events 1..n in
     * the order the list shows them when two share a number or one has none; then the two
     * neighbours swap their numbers through $write.
     *
     * @param string   $task          orderup or orderdown
     * @param string   $listDirection the direction the list is sorted by ordering, ASC or DESC
     * @param callable $write         fn (int $id, int $ordering): void - stores the position of
     *                                an event as the platform stores a change of it
     * @return bool whether the event moved; false at an end of the list or for an unknown event
     */
    public function move(int $id, string $task, string $listDirection, callable $write): bool
    {
        $listDirection = strtoupper($listDirection) === 'ASC' ? 'ASC' : 'DESC';

        // every event in the order of the list, not only the page the arrow was on
        $sequence = $this->sequence($listDirection);
        if (EventListData::needsNumbering($sequence)) {
            $this->number($sequence, $listDirection);
            $sequence = $this->sequence($listDirection);
        }

        $currentIndex = null;
        foreach ($sequence as $index => $row) {
            if ((int)$row->id === $id) {
                $currentIndex = $index;
                break;
            }
        }

        $delta = (($task === 'orderup') === ($listDirection === 'ASC')) ? -1 : 1;
        if ($currentIndex === null || !isset($sequence[$currentIndex + $delta])) {
            return false;
        }

        $current = $sequence[$currentIndex];
        $target = $sequence[$currentIndex + $delta];

        $write((int)$current->id, (int)$target->ordering);
        $write((int)$target->id, (int)$current->ordering);
        FolderFactory::clear();

        return true;
    }

    /**
     * The drag handle of the list: the event to a place of the list as it is shown (1 is the first
     * place in that direction; a place beyond the ends is the first or the last one). The events
     * are numbered 1..n in the new order - only the column ordering, as number() does - when the
     * event moves or two share a number or one has none.
     *
     * @param string $listDirection the direction the list is sorted by ordering, ASC or DESC
     * @return int|null the new place, null for an unknown event
     */
    public function moveTo(int $id, int $position, string $listDirection): ?int
    {
        $listDirection = strtoupper($listDirection) === 'ASC' ? 'ASC' : 'DESC';
        $sequence = $this->sequence($listDirection);

        $index = null;
        foreach ($sequence as $i => $row) {
            if ((int)$row->id === $id) {
                $index = $i;
                break;
            }
        }
        if ($index === null) {
            return null;
        }

        $target = max(0, min(count($sequence) - 1, $position - 1));
        if ($target !== $index) {
            $moved = array_splice($sequence, $index, 1);
            array_splice($sequence, $target, 0, $moved);
        }
        if ($target !== $index || EventListData::needsNumbering($sequence)) {
            $this->number(array_values($sequence), $listDirection);
        }

        return $target + 1;
    }
}
