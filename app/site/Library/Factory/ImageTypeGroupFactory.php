<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Factory;
use Svenbluege\Component\Eventgallery\Administrator\Table\ImagetypegroupTable;
use Svenbluege\Component\Eventgallery\Site\Library\ImageTypeGroup;

defined('ABSPATH') || exit;

/**
 * @extends AbstractFactory<ImageTypeGroupFactory>
 */
class ImageTypeGroupFactory extends AbstractFactory
{
    protected $_imagetypegroups;
    protected $_imagetypegroups_published;

    /**
     * Determines a Image Type by ID
     *
     * @param $id
     * @return ImageTypeGroup()
     */
    public function getImagetypegroupById($id) {

        // An image type without a group hands in null. Asking the array for a
        // null offset is deprecated since PHP 8.5, so answer before looking.
        if ($id === null) {
            return null;
        }

        $imagetypegroups = $this->getImageTypeGroups(false);

        if (!isset($imagetypegroups[$id])) {
            return null;
        }

        return $imagetypegroups[$id];
    }


    /**
     * Return all imagetypegroups
     *
     * @param $publishedOnly
     * @return array
     */
    public function getImageTypeGroups($publishedOnly) {
        if ($this->_imagetypegroups == null) {

            $db = $this->db;
            $query = $db->getQuery(true);
            $query->select('*');
            $query->from('#__eventgallery_imagetypegroup');
            $db->setQuery($query);
            $items = $db->loadObjectList();

            $this->_imagetypegroups = array();
            $this->_imagetypegroups_published = array();

            foreach ($items as $item) {
                /**
                 * @var ImagetypegroupTable $item
                 */

                if ($item->published==1) {
                    $this->_imagetypegroups_published[$item->id] = new ImageTypeGroup($item);
                }
                $this->_imagetypegroups[$item->id] = new ImageTypeGroup($item);
            }
        }
        if ($publishedOnly) {
            return $this->_imagetypegroups_published;
        } else {
            return $this->_imagetypegroups;
        }
    }

    public static function clear() {

        /**
         * @var ImageTypeGroupFactory $imageTypeGroupFactory
         */
        $imageTypeGroupFactory = self::getInstance();
        $imageTypeGroupFactory->_imagetypegroups = null;
        $imageTypeGroupFactory->_imagetypegroups_published = null;


        parent::clear();
    }
}


