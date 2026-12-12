<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Administrator\Library\Report;

use Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface;
use Svenbluege\Eventgallery\Vendor\Joomla\Database\ParameterType;
use Svenbluege\Eventgallery\Vendor\Joomla\Database\QueryInterface;
use Svenbluege\Component\Eventgallery\Administrator\Library\Backend\ListDefinition;
use Svenbluege\Component\Eventgallery\Administrator\Library\Backend\ListState;
use Svenbluege\Component\Eventgallery\Site\Library\Container;

defined('ABSPATH') || exit;

/**
 * The statement of the image reports (tmpl/messages/default.php): the rows of
 * #__eventgallery_message with the image and its event where they still exist - file_id,
 * file_published and folder_id are NULL for an image or an event which was deleted since. Joomla's
 * Model\MessagesModel keeps its user state and asks this class; the WordPress plugin hands the
 * state of its address. See documentation_internal/concepts/image-reports.md, "The list".
 *
 * - **The search** (forms/filter_messages.xml) looks at the email address, the message, the folder,
 *   the file name and the title of the event in every language.
 * - **The order**: newest or oldest first; reports of the same second keep the order they came in.
 */
final class ImageReportListQuery
{
    /** The columns the list may sort by; anything else falls back to the newest first. */
    public const SORT_COLUMNS = ['a.created', 'a.id'];

    /**
     * @param object|null $db the database; null for the one of the container
     */
    public function __construct(private readonly ?object $db = null)
    {
    }

    /** What the list of the image reports says about itself: no filters, its sort. */
    public static function definition(): ListDefinition
    {
        return new ListDefinition('messages', [], self::SORT_COLUMNS, 'a.created', 'DESC');
    }

    /**
     * The reports of the list for a state, not cut into pages.
     *
     * @return QueryInterface
     */
    public function query(ListState $state): object
    {
        if ($state->definition()->name !== 'messages') {
            throw new \InvalidArgumentException('The list of the image reports is read with a state of that list.');
        }
        $db = $this->database();
        $query = $db->getQuery(true)
            ->select($db->quoteName('a') . '.*')
            ->select([
                $db->quoteName('file.id', 'file_id'),
                $db->quoteName('file.published', 'file_published'),
                $db->quoteName('folder.id', 'folder_id'),
            ])
            ->from($db->quoteName('#__eventgallery_message', 'a'))
            ->join('LEFT', $db->quoteName('#__eventgallery_file', 'file'),
                $db->quoteName('file.folder') . ' = ' . $db->quoteName('a.folder') . ' AND ' . $db->quoteName('file.file') . ' = ' . $db->quoteName('a.file'))
            ->join('LEFT', $db->quoteName('#__eventgallery_folder', 'folder'),
                $db->quoteName('folder.folder') . ' = ' . $db->quoteName('a.folder'));

        $search = trim($state->search());
        if ($search !== '') {
            $search = '%' . $db->escape($search, true) . '%';
            $query->where('(' . implode(' OR ', [
                    $db->quoteName('a.email') . ' LIKE :search',
                    $db->quoteName('a.message') . ' LIKE :search',
                    $db->quoteName('a.folder') . ' LIKE :search',
                    $db->quoteName('a.file') . ' LIKE :search',
                    $db->quoteName('folder.description') . ' LIKE :search',
                ]) . ')')
                ->bind(':search', $search);
        }

        // the column and the direction are ones of the definition (ListState); reports of the
        // same second keep the order they came in
        $query->order($db->quoteName($state->ordering()) . ' ' . $state->direction())
            ->order($db->quoteName('a.id') . ' ' . $state->direction());

        return $query;
    }

    /**
     * The images of reports which still exist, one per image - what Unpublish image and Publish
     * image change.
     *
     * @param int[] $ids of reports
     *
     * @return array<int, string> id of the file => its file name
     */
    public function imagesOf(array $ids): array
    {
        $ids = array_values(array_filter(array_map('intval', $ids), static fn (int $id): bool => $id > 0));
        if ($ids === []) {
            return [];
        }
        $db = $this->database();
        $query = $db->getQuery(true)
            ->select([$db->quoteName('file.id'), $db->quoteName('file.file')])
            ->from($db->quoteName('#__eventgallery_message', 'a'))
            ->join('INNER', $db->quoteName('#__eventgallery_file', 'file'),
                $db->quoteName('file.folder') . ' = ' . $db->quoteName('a.folder') . ' AND ' . $db->quoteName('file.file') . ' = ' . $db->quoteName('a.file'))
            ->whereIn($db->quoteName('a.id'), $ids, ParameterType::INTEGER);

        $files = [];
        foreach ($db->setQuery($query)->loadObjectList() as $row) {
            $files[(int) $row->id] = (string) $row->file;
        }

        return $files;
    }

    private function database(): object
    {
        return $this->db ?? Container::get(DatabaseInterface::class);
    }
}
