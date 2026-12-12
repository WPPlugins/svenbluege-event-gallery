<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Folder;

use Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface;
use Svenbluege\Eventgallery\Vendor\Joomla\Database\ParameterType;

defined('ABSPATH') || exit;

/**
 * The position of a new event: the column `ordering` of #__eventgallery_folder, which the lists
 * of events sort by. A new event goes behind the last one - the highest position plus one -, and
 * no two new events share a position, also when two requests add events at the same moment (Sync
 * Database sends its requests in several lanes).
 *
 * Reading the highest position and storing the event are two statements, so two requests can
 * read the same number. Nothing locks here: the event is stored with the number it read (next()),
 * and then looks whether another event has that number, too (claim()). If so it takes the place
 * behind the last event and looks again. Of two events which stored the same number, the one
 * which stored later always sees the other one - every statement sees what was committed before
 * it started -, so one of them moves at least; when both saw each other, both move, and a short
 * pause of a random length keeps them from meeting again.
 *
 * Events which already share a position (rows of older versions) stay as they are: the lists
 * break the tie by the id, and the first move of an event in the backend numbers them.
 * See documentation_internal/concepts/event-screens.md, "The position of a new event", and
 * decisions/event-and-image-screens.md.
 */
final class FolderPosition
{
    /** How often an event gives way before it keeps what it has; never reached in the tests. */
    private const ATTEMPTS = 20;

    /**
     * @var DatabaseInterface
     */
    private $db;

    public function __construct(DatabaseInterface $db)
    {
        $this->db = $db;
    }

    /**
     * The position behind the last event; 1 for the first event.
     *
     * @param int $exceptId an event which does not count: the one which looks for its place
     */
    public function next(int $exceptId = 0): int
    {
        $db = $this->db;
        $query = $db->getQuery(true)
            ->select('MAX(' . $db->quoteName('ordering') . ')')
            ->from($db->quoteName('#__eventgallery_folder'));
        if ($exceptId > 0) {
            $query->where($db->quoteName('id') . ' <> :id')
                ->bind(':id', $exceptId, ParameterType::INTEGER);
        }

        return (int) $db->setQuery($query)->loadResult() + 1;
    }

    /**
     * Makes sure the stored event has a position of its own: it keeps the one it has when it is
     * 1 or higher and no other event has it, else it goes behind the last event - again, until
     * nobody shares its position. Only the column `ordering` of this event changes.
     *
     * @param int $id the id of the stored event
     * @return int the position the event has now; 0 for an event which does not exist
     */
    public function claim(int $id): int
    {
        $position = $this->positionOf($id);
        if ($position === null) {
            return 0;
        }

        for ($attempt = 0; $attempt < self::ATTEMPTS; $attempt++) {
            if ($position >= 1 && !$this->isShared($id, $position)) {
                return $position;
            }

            if ($attempt > 0) {
                // two events which gave way to each other and met again: not in step a third time
                usleep(random_int(1000, 20000));
            }

            $position = $this->next($id);
            $this->write($id, $position);
        }

        return $position;
    }

    private function positionOf(int $id): ?int
    {
        $db = $this->db;
        $query = $db->getQuery(true)
            ->select([$db->quoteName('id'), $db->quoteName('ordering')])
            ->from($db->quoteName('#__eventgallery_folder'))
            ->where($db->quoteName('id') . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER);
        $row = $db->setQuery($query)->loadObject();

        return $row ? (int) $row->ordering : null;
    }

    private function isShared(int $id, int $position): bool
    {
        $db = $this->db;
        $query = $db->getQuery(true)
            ->select('COUNT(1)')
            ->from($db->quoteName('#__eventgallery_folder'))
            ->where($db->quoteName('ordering') . ' = :ordering')
            ->where($db->quoteName('id') . ' <> :id')
            ->bind(':ordering', $position, ParameterType::INTEGER)
            ->bind(':id', $id, ParameterType::INTEGER);

        return (int) $db->setQuery($query)->loadResult() > 0;
    }

    private function write(int $id, int $position): void
    {
        $db = $this->db;
        $query = $db->getQuery(true)
            ->update($db->quoteName('#__eventgallery_folder'))
            ->set($db->quoteName('ordering') . ' = :ordering')
            ->where($db->quoteName('id') . ' = :id')
            ->bind(':ordering', $position, ParameterType::INTEGER)
            ->bind(':id', $id, ParameterType::INTEGER);
        $db->setQuery($query)->execute();
    }
}
