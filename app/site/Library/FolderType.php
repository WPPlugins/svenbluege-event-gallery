<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library;
use Svenbluege\Component\Eventgallery\Site\Library\Database\DatabaseObject;


defined('ABSPATH') || exit;

class FolderType extends DatabaseObject
{
    /**
     * The ids of the kinds of storage the component ships (Factory\FolderTypeFactory), which the
     * column `foldertypeid` of an event holds. The class of a kind says its id as well (ID), but
     * reading a class constant loads its class: shared code which the WordPress plugin holds asks
     * for a kind here, so the classes of S3, Flickr and Google Photos, which the plugin does not
     * hold, stay out of reach.
     */
    public const LOCAL = 0;
    public const FLICKR = 2;
    public const S3 = 3;
    /** A shared page of Google Photos. */
    public const GOOGLE_PHOTOS = 5;

    /**
     * @var int
     */
    protected $_foldertype_id = NULL;

    protected $_foldertype = NULL;

    /**
     * @param object object
     */
    public function __construct($object)
    {
        if (!is_object($object)) {
            throw new \InvalidArgumentException("Can't initialize a Folder Type without an object");
        }

        $this->_foldertype = $object;
        $this->_foldertype_id = $object->id;

        parent::__construct();
    }

    /**
     * @return int
     */
    public function getId() {
        return $this->_foldertype->id;
    }

    /**
     * @return bool
     */
    public function isPublished() {
        return $this->_foldertype->published==1;
    }

    /**
     * @return bool
     */
    public function isDefault() {
        return $this->_foldertype->default==1;
    }

    /**
     * @return string
     */
    public function getName() {
        return $this->_foldertype->name;
    }

    /**
     * @return string
     */
    public function getDisplayName() {
        return $this->_foldertype->displayname;
    }

    /**
    * @return string the name of the class to handle this kind of folders
    */
    public function getFolderHandlerClassname() {
        return $this->_foldertype->folderhandlerclassname;
    }

}
