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
use Svenbluege\Eventgallery\Vendor\Joomla\Database\QueryInterface;
use Svenbluege\Component\Eventgallery\Administrator\Library\Backend\ListDefinition;
use Svenbluege\Component\Eventgallery\Administrator\Library\Backend\ListState;
use Svenbluege\Component\Eventgallery\Site\Library\Container;

defined('ABSPATH') || exit;

/**
 * The statement of the image list of an event in the backend (tmpl/files/default.php): the
 * images of the event, searched and filtered by the state of the list, with the name and the
 * state of the format set an image has as its own, in the order the site shows them. Joomla's
 * Model\FilesModel keeps its user state and asks this class. See
 * documentation_internal/concepts/image-screens.md.
 *
 * - **published**: 1 or 0; **mainimage**: 1 or 0; **imagelist**: `shown` or `hidden` (stored
 *   inverted: ismainimageonly = 1 leaves an image out of the image list); **ownset**: `any`,
 *   `none` (the image sells the set of the event) or a set.
 * - **The search** looks at the file name, the title and the caption; `id:12` finds the image
 *   with that id.
 * - **The order** is the one of the event (FileListData::folderOrder()), then the ordering
 *   descending and the file name: the list has no sort of its own.
 */
final class FileListQuery
{
    /** The filters of the search tools; a filter named here opens the filter bar while it is set. */
    public const FILTERS = ['published', 'mainimage', 'imagelist', 'ownset'];

    /**
     * @param object|null $db the database; null for the one of the container
     */
    public function __construct(private readonly ?object $db = null)
    {
    }

    /** What the image list says about itself: its filters and its page size, no sort. */
    public static function definition(): ListDefinition
    {
        return new ListDefinition('files', self::FILTERS);
    }

    /**
     * The images of an event for a state, not cut into pages.
     *
     * @param string                                     $folder the folder name of the event
     * @param array{attribute: string, direction: string} $order  the order of the event, FileListData::folderOrder()
     *
     * @return QueryInterface
     */
    public function query(string $folder, array $order, ListState $state): object
    {
        if ($state->definition()->name !== 'files') {
            throw new \InvalidArgumentException('The image list is read with a state of the image list.');
        }
        $db = $this->db ?? Container::get(DatabaseInterface::class);

        $query = $db->getQuery(true)
            ->select('file.*')
            ->select([
                $db->quoteName('ts.name', 'imagetypeset_name'),
                $db->quoteName('ts.published', 'imagetypeset_published'),
            ])
            ->from($db->quoteName('#__eventgallery_file', 'file'))
            ->join('LEFT', $db->quoteName('#__eventgallery_imagetypeset', 'ts'),
                $db->quoteName('ts.id') . ' = ' . $db->quoteName('file.imagetypesetid') . ' AND ' . $db->quoteName('file.imagetypesetid') . ' > 0')
            ->where($db->quoteName('file.folder') . ' = :folder')
            ->bind(':folder', $folder, ParameterType::STRING);

        // Every condition is a condition of its own, joined with AND. where() takes the glue of
        // the whole clause from its first call, so a condition which needs OR keeps its brackets.

        $published = $state->filter('published');
        if ($published === '1') {
            $query->where($db->quoteName('file.published') . ' = 1');
        } elseif ($published === '0') {
            $query->where('(' . $db->quoteName('file.published') . ' IS NULL OR ' . $db->quoteName('file.published') . ' <> 1)');
        }

        $main = $state->filter('mainimage');
        if ($main === '1') {
            $query->where($db->quoteName('file.ismainimage') . ' = 1');
        } elseif ($main === '0') {
            $query->where('(' . $db->quoteName('file.ismainimage') . ' IS NULL OR ' . $db->quoteName('file.ismainimage') . ' <> 1)');
        }

        // Show in the image list is stored inverted: ismainimageonly = 1 leaves an image out
        $imageList = $state->filter('imagelist');
        if ($imageList === 'shown') {
            $query->where('(' . $db->quoteName('file.ismainimageonly') . ' IS NULL OR ' . $db->quoteName('file.ismainimageonly') . ' <> 1)');
        } elseif ($imageList === 'hidden') {
            $query->where($db->quoteName('file.ismainimageonly') . ' = 1');
        }

        // A format set of its own: any, none (the image sells the set of the event), or this one
        $ownSet = $state->filter('ownset');
        if ($ownSet === 'any') {
            $query->where($db->quoteName('ts.id') . ' IS NOT NULL');
        } elseif ($ownSet === 'none') {
            $query->where($db->quoteName('ts.id') . ' IS NULL');
        } elseif (is_numeric($ownSet) && (int)$ownSet > 0) {
            $ownSet = (int)$ownSet;
            $query->where($db->quoteName('file.imagetypesetid') . ' = :ownset')
                ->bind(':ownset', $ownSet, ParameterType::INTEGER);
        }

        // The search: the file name, the title and the caption; id:12 finds the image with that id
        $search = trim($state->search());
        if ($search !== '') {
            if (stripos($search, 'id:') === 0) {
                $id = (int)substr($search, 3);
                $query->where($db->quoteName('file.id') . ' = :id')
                    ->bind(':id', $id, ParameterType::INTEGER);
            } else {
                $search = '%' . $db->escape($search, true) . '%';
                $query->where('(' . implode(' OR ', [
                    $db->quoteName('file.file') . ' LIKE :search',
                    $db->quoteName('file.title') . ' LIKE :search',
                    $db->quoteName('file.caption') . ' LIKE :search',
                ]) . ')')
                    ->bind(':search', $search);
            }
        }

        // The order of the site (Folder::getFiles()): the column of the event, then the ordering
        // descending and the file name; a column the site does not sort by is the ordering
        $attribute = \in_array($order['attribute'] ?? '', FileListData::SORT_ATTRIBUTES, true) ? $order['attribute'] : 'ordering';
        $direction = ($order['direction'] ?? '') === 'DESC' ? 'DESC' : 'ASC';
        $query->order($db->quoteName('file.' . $attribute) . ' ' . $direction)
            ->order($db->quoteName('file.ordering') . ' DESC')
            ->order($db->quoteName('file.file') . ' ASC');

        return $query;
    }
}
