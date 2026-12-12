<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Factory;
use Svenbluege\Component\Eventgallery\Site\Library\ImageTypeSet;

defined('ABSPATH') || exit;

/**
 * @extends AbstractFactory<ImageTypeSetFactory>
 */
class ImageTypeSetFactory extends AbstractFactory
{
    /**
     * Determines a Image Type Set by ID
     *
     * @param int $id
     * @return ImageTypeSet
     */
    public function getImagetypesetById($id = -1) {

        $db = $this->db;
        $query = $db->getQuery(true);

        $query->select('its.*');
        $query->from('#__eventgallery_imagetypeset as its');
        if ($id != -1) {
            $query->where('its.id=:id')
                ->bind(':id', $id);
        }
        $query->order('its.default DESC');
        $db->setQuery($query);

        return new ImageTypeSet($db->loadObject());
    }

    /**
     * Determine the image types associated with the given image type set id: in the order of
     * the set (ties by the id of the format - the set list of the backend reads the formats of
     * a set in the same order), keyed by the id of the format. An assignment to a format which
     * no longer exists stands under the empty key without a format, unless only the published
     * formats are asked for.
     *
     * @param $id
     * @param bool $publishedOnly
     * @return array
     */
    public function getImagetypes($id, $publishedOnly = false) {

        /**
         * @var ImageTypeFactory $imagetypeMgr
         */
        $imagetypeMgr = ImageTypeFactory::getInstance();

        $types = array();

        foreach ($this->assignmentsOf($id) as $assignment) {
            if ($publishedOnly && (int)$assignment->published !== 1) {
                continue;
            }
            $types[$assignment->id] = $imagetypeMgr->getImagetypeById($assignment->id);
        }

        return $types;
    }

    /**
     * The stored fallback format of a set: the assignment marked as the default, else the first
     * one, published or not; null for a set without formats, or when that assignment names a
     * format which no longer exists.
     */
    public function getDefaultImagetype($id) {

        /**
         * @var ImageTypeFactory $imagetypeMgr
         */
        $imagetypeMgr = ImageTypeFactory::getInstance();

        $assignments = $this->assignmentsOf($id);

        foreach ($assignments as $assignment) {
            if ($assignment->defaultimagetype==1) {
                return $imagetypeMgr->getImagetypeById($assignment->id);
            }
        }

        if (isset($assignments[0])) {
            return $imagetypeMgr->getImagetypeById($assignments[0]->id);
        }

        return null;
    }

    /**
     * @var array<int|string, object[]>|null the assignments of the formats to the sets, by the
     *      id of the set, each in the order of its set
     */
    protected $_assignments = null;

    /**
     * The assignments of a set: the id of the format (null when the format no longer exists),
     * whether it is published and whether it is the fallback. The assignments of all sets are
     * read with one statement, the first time any set is asked for - building the sets asks
     * for the formats of every set three times -, and kept as long as the factory, so a change
     * is seen after AbstractFactory::clear().
     *
     * @param int|string|null $id
     * @return object[]
     */
    private function assignmentsOf($id): array {
        if ($this->_assignments === null) {
            $db = $this->db;
            $query = $db->getQuery(true);

            $query->select([
                $db->quoteName('tsta.imagetypesetid'),
                $db->quoteName('tsta.default', 'defaultimagetype'),
                $db->quoteName('t.id'),
                $db->quoteName('t.published'),
            ]);
            $query->from(
                '#__eventgallery_imagetypeset_imagetype tsta left join #__eventgallery_imagetype t on tsta.imagetypeid=t.id'
            );
            $query->order(['tsta.imagetypesetid', 'tsta.ordering', 'tsta.imagetypeid']);
            $db->setQuery($query);

            $this->_assignments = array();
            foreach ($db->loadObjectList() as $row) {
                $this->_assignments[$row->imagetypesetid][] = $row;
            }
        }

        if ($id === null || is_array($id) || is_object($id)) {
            return array();
        }

        return $this->_assignments[$id] ?? array();
    }

    protected $_imagetypesets;
    protected $_imagetypesets_published;


    /**
     * Return all imagetypesets
     *
     * @param $publishedOnly
     * @return array
     */
    public function getImageTypeSets($publishedOnly) {
        if ($this->_imagetypesets == null) {

            $db = $this->db;
            $query = $db->getQuery(true);
            $query->select('*');
            $query->from('#__eventgallery_imagetypeset');
            $query->order($db->quoteName('default') . ' DESC');
            // ties by id: the set list of the backend shows the sets in the same order
            $query->order(['ordering', 'id']);
            $db->setQuery($query);
            $items = $db->loadObjectList();

            $this->_imagetypesets = array();
            $this->_imagetypesets_published = array();

            foreach ($items as $item) {
                /**
                 * @var ImageTypeSet $itemObject
                 */
                $itemObject = new ImageTypeSet($item);
                if ($itemObject->isPublished()) {
                    $this->_imagetypesets_published[$itemObject->getId()] = $itemObject;
                }
                $this->_imagetypesets[$itemObject->getId()] = $itemObject;
            }
        }
        if ($publishedOnly) {
            return $this->_imagetypesets_published;
        } else {
            return $this->_imagetypesets;
        }
    }

    /**
     * Returns the default image type set
     *
     * @param bool $publishedOnly returns only  published imagetypeset
     * @return ImageTypeSet
     */
    public function getDefaultImageTypeSet($publishedOnly) {
        $sets = array_values($this->getImageTypeSets($publishedOnly));
        if (isset($sets[0])) {
            return $sets[0];
        }
        return null;

    }


    public function getImageTypeSet($id) {
        $sets = $this->getImageTypeSets(false);
        if (isset($sets[$id]))
        {
            return $sets[$id];
        }
        return $this->getDefaultImageTypeSet(true);
    }
}


