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
use Svenbluege\Component\Eventgallery\Site\Library\Exception\TranslatedException;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FolderFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\FolderRecord;

defined('ABSPATH') || exit;

/**
 * The states of the checked events of the list which are written on every platform alike: In
 * the shop through the records port, so an event is stored as any change of it; Published for a
 * platform without the table of Joomla, whose publish() does the same around Smart Search. The
 * caller has checked the permission (core.edit.state). See
 * documentation_internal/concepts/event-screens.md.
 */
final class EventStates
{
    /**
     * Puts the events in the shop or takes them out of it.
     *
     * @param int[] $ids the checked events, whole numbers (EventBatch::ids())
     * @return int[] the events which were written; an id no event has is skipped
     *
     * @throws \RuntimeException when the platform refused to store an event; the events before it keep the change
     */
    public static function putInTheShop(array $ids, bool $inTheShop): array
    {
        $events = self::existing($ids);
        $records = Container::records();
        foreach ($events as $id) {
            if ($records->save('Folder', ['id' => $id, 'cartable' => $inTheShop ? 1 : 0]) === false) {
                throw new TranslatedException('JERROR_AN_ERROR_HAS_OCCURRED');
            }
        }
        FolderFactory::clear();

        return $events;
    }

    /**
     * Publishes or unpublishes the events as Joomla's table writes the state - the column alone,
     * `modified` stays -, inside the hook of the record which brings the protection files of their
     * folders in line with the new state (FolderRecord::protectAround()).
     *
     * @param int[] $ids the checked events, whole numbers
     * @return int[] the events which were written
     */
    public static function publish(array $ids, bool $published): array
    {
        $events = self::existing($ids);
        if ($events === []) {
            return [];
        }

        $state = $published ? 1 : 0;
        FolderRecord::protectAround($events, static function () use ($events, $state): bool {
            $db = Container::get(DatabaseInterface::class);

            return (bool)$db->setQuery($db->getQuery(true)
                ->update($db->quoteName(FolderRecord::TABLE))
                ->set($db->quoteName('published') . ' = :state')
                ->whereIn($db->quoteName(FolderRecord::KEY), $events, ParameterType::INTEGER)
                ->bind(':state', $state, ParameterType::INTEGER))
                ->execute();
        });
        FolderFactory::clear();

        return $events;
    }

    /**
     * The ids of the events which exist, in the order given, each once.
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
        $db = Container::get(DatabaseInterface::class);
        $found = array_map('intval', $db->setQuery(
            $db->getQuery(true)
                ->select($db->quoteName(FolderRecord::KEY))
                ->from($db->quoteName(FolderRecord::TABLE))
                ->whereIn($db->quoteName(FolderRecord::KEY), $ids, ParameterType::INTEGER)
        )->loadColumn());

        return array_values(array_filter($ids, static fn (int $id): bool => \in_array($id, $found, true)));
    }
}
