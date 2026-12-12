<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library;
use Svenbluege\Component\Eventgallery\Administrator\Table\ImagetypesetTable;
use Svenbluege\Component\Eventgallery\Site\Library\Database\DatabaseObject;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\ImageTypeSetFactory;
use Svenbluege\Component\Eventgallery\Site\Library\File\File;

defined('ABSPATH') || exit;

class ImageTypeSet extends DatabaseObject
{

    /**
     * @var int
     */
    protected $_imagetypeset_id = NULL;

    /**
     * @var ImagetypesetTable
     */
    protected $_imagetypeset = NULL;

    /**
     * @var array
     */
    protected $_imagetypes = NULL;

    /**
     * @var array
     */
    protected $_imagetypes_published = NULL;

    /**
     * @var int
     */
    protected $_defaultimagetype_id = NULL;

    /**
     * @param object $object
     */
    public function __construct($object)
    {
        if (!is_object($object)) {
            throw new \InvalidArgumentException("Can't initialize Image Type Set object because of a missing Data Object.");
        }

        $this->_imagetypeset = $object;
        $this->_imagetypeset_id = $object->id;

        /**
         * @var ImageTypeSetFactory $imagetypesetFactory
         */
        $imagetypesetFactory = ImageTypeSetFactory::getInstance();

        $this->_imagetypes = $imagetypesetFactory->getImagetypes($object->id);
        $this->_imagetypes_published = $imagetypesetFactory->getImagetypes($object->id, true);
        $defaultImageType = $imagetypesetFactory->getDefaultImagetype($object->id);
        if (null != $defaultImageType) {
            $this->_defaultimagetype_id = $defaultImageType->getId();
        }

        parent::__construct();
    }

    /**
     * Returns the images types of this image type set
     *
     * @param bool $publishedOnly
     * @return ImageType[]|null
     */
    public function getImageTypes($publishedOnly = false, $type = null)
    {
        $filter = fn(ImageType $imagetype) => self::fits($imagetype, $type);

        if ($publishedOnly) {
            return array_filter($this->_imagetypes_published, $filter);
        }
        return array_filter($this->_imagetypes, $filter);
    }

    /**
     * This method will return the imagetype with the given id.
     *
     * @param int $imagetypeid
     *
     * @return ImageType
     */
    public function getImageType($imagetypeid)
    {

        if ($imagetypeid != null && isset($this->_imagetypes[$imagetypeid])) {
            return $this->_imagetypes[$imagetypeid];
        }

        return null;

    }

    /**
     * The format a buyer may order a file in under this id: one of this set, published and
     * made for the type of the file (image or video). This is the one place which answers
     * "may this file be sold in this format" - for an add to the cart, a new line item and the
     * format change of a line item. A request can name any id, while the format dialog and
     * the cart page show only these, so the cart asks here and not getImageType(), which also
     * knows the unpublished formats of the set and those for the other type.
     *
     * @param int|string|null $imagetypeid
     * @param string|null $fileType File::TYPE_IMAGE or File::TYPE_VIDEO, the type of the file
     * @return ImageType|null
     */
    public function getOrderableImageType($imagetypeid, $fileType)
    {
        $imageType = $this->getImageType($imagetypeid);
        if ($imageType === null || !$imageType->isPublished() || !self::fits($imageType, $fileType)) {
            return null;
        }
        return $imageType;
    }

    /**
     * Whether a format is made for a file of this type; any format for an unknown type.
     */
    private static function fits(ImageType $imageType, $fileType): bool
    {
        if ($fileType == File::TYPE_IMAGE) {
            return $imageType->supportsImage();
        }
        if ($fileType == File::TYPE_VIDEO) {
            return $imageType->supportsVideo();
        }
        return true;
    }

    /**
     * The format the shop takes when an image goes into the cart without one, or when the
     * format of a line item is no longer offered: the fallback format of the set if it is
     * published and fits the file, else the first published format of the set in its order
     * which fits, else none. getDefaultImageType() answers the stored fallback for the
     * backend; this one answers what a buyer can actually be given.
     *
     * @param string|null $fileType File::TYPE_IMAGE, File::TYPE_VIDEO or null for any
     * @return ImageType|null
     */
    public function getFallbackImageType($fileType = null)
    {
        $candidates = array_values($this->getImageTypes(true, $fileType));
        foreach ($candidates as $candidate) {
            if ($candidate->getId() == $this->_defaultimagetype_id) {
                return $candidate;
            }
        }
        return $candidates[0] ?? null;
    }

    /**
     * The fallback format as it is stored, for the backend. Null when there is none or when
     * it is unpublished - the shop asks getFallbackImageType().
     *
     * @return ImageType
     */
    public function getDefaultImageType($publishedOnly = false, $type = null)
    {
        if ($this->_defaultimagetype_id == NULL) {
            $result = array_values($this->getImageTypes($publishedOnly, $type));
            if (isset($result[0])) {
                return $result[0];
            }
        } else {
            $imageType = $this->getImageType($this->_defaultimagetype_id);
            if ($imageType !== null && $imageType->isPublished())  {
                return $imageType;
            }
        }

        return null;
    }

    /**
     * @return int
     */
    public function getId() {
        return $this->_imagetypeset->id;
    }

    /**
     * @return bool
     */
    public function isPublished() {
        return $this->_imagetypeset->published==1;
    }

    /**
     * @return bool
     */
    public function isDefault() {
        return $this->_imagetypeset->default==1;
    }

    /**
     * @return string
     */
    public function getName() {
        return $this->_imagetypeset->name;
    }

    /**
     * @return string
     */
    public function getNote() {
        return $this->_imagetypeset->note;
    }

    /**
     * @return string
     */
    public function getDescription() {
        return $this->_imagetypeset->description;
    }

    /**
     * @return int
     */
    public function getImageTypeCount(): int {
        return count($this->_imagetypes);
    }

    /**
     * @return array[ImageType[]]
     */
    public function getImageTypeGroups($published, $type = null): array {
        return self::groupImageTypes($this->getImageTypes($published, $type));
    }

    /**
     * Sorts image types into their groups, keyed by the group id. Types
     * without a group end up under the empty key.
     *
     * @param ImageType[] $imagetypes
     * @return array[ImageType[]]
     */
    public static function groupImageTypes(array $imagetypes): array {
        $imagetypegroups = [];
        foreach($imagetypes as $imagetype) {
            $imagetypegroup = $imagetype->getImageTypeGroup();
            $imagetypegroupid = $imagetypegroup == null?'':$imagetypegroup->getId();
            if (!array_key_exists($imagetypegroupid, $imagetypegroups)) {
                $imagetypegroups[$imagetypegroupid] = [];
            }
            $imagetypegroups[$imagetypegroupid][] = $imagetype;
        }

        return $imagetypegroups;
    }


}
