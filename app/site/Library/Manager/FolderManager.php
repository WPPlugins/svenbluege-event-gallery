<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Manager;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FolderFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FolderTypeFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\AddResult;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\Folder;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\FolderName;
use Svenbluege\Component\Eventgallery\Site\Library\FolderType;

defined('ABSPATH') || exit;

class FolderManager extends AbstractManager
{

    public static $SYNC_STATUS_NOSYNC = 0;
    public static $SYNC_STATUS_SYNC = 1;
    public static $SYNC_STATUS_DELTED = 2;
    public static $SYNC_STATUS_FAILED = 3;
    /** The folder of the event is gone, and this sync unpublished the event. Nothing was deleted. */
    public static $SYNC_STATUS_UNPUBLISHED = 4;
    /** The folder of the event is gone, and the event was unpublished already: nothing changed. */
    public static $SYNC_STATUS_MISSING = 5;

    private $_folders = null;

    /**
     * scans the main dir and adds new folders to the database
     * Does not add Files!
     *
     * @return AddResult[]
     */
    public function findNewFolders() {

        $newFolders = Array();

        /**
         * @var FolderTypeFactory $foldertypeFactory
         * @var FolderType $folderType
         */
        $foldertypeFactory = FolderTypeFactory::getInstance();

        foreach($foldertypeFactory->getFolderTypes(true) as $folderType) {
            $folderClass = $folderType->getFolderHandlerClassname();
            // a kind of storage whose class the platform does not hold (S3, Flickr and Google
            // Photos in the WordPress plugin) has no folder to find, as FolderFactory has no event of it
            if (!class_exists((string) $folderClass)) {
                continue;
            }
            /**
             * @var Folder $folderClass
             * */
            $newFolders = array_merge($newFolders, $folderClass::findNewFolders());
        }

        // only a plain folder name becomes an event, the rule of the event form (FolderName): a directory like
        // ".git", "name." or one with a backslash is skipped
        foreach ($newFolders as $newFolder) {
            // a row which carries an error already (an S3 account which cannot be listed, a
            // duplicate name) keeps it: its name may be no folder name, but the error must show
            if ($newFolder->getError() !== null) {
                continue;
            }
            $newFolder->setSkipped(!FolderName::isPlain((string)$newFolder->getFolderName()));
            // The rule of a folder name, one for every kind of storage and both platforms
            // (FolderName::refusal()): a name with markup, two dots in a row, a square bracket,
            // a colon ... becomes no event, and is named with its reason. Asked for a new
            // folder only - an event which is there keeps its name.
            if (!$newFolder->isSkipped()) {
                $newFolder->setRefused(FolderName::refusal((string)$newFolder->getFolderName()));
            }
        }

        return $newFolders;
    }

    public function addNewFolders($doPublish) {
        $newFolders = self::findNewFolders();
        foreach($newFolders as $newFolder) {
            /**
             * @var $newFolder AddResult
             */
            // not a folder which was named with an error either: until 7.0.0 the command made
            // an event of a folder the screen called unsupported
            if (!$newFolder->isSkipped() && $newFolder->getRefused() === null && $newFolder->getError() == null) {
                // of two new folders the table takes for one name - `Müller` and `Muller` - the
                // first became the event a moment ago: the second is named with it
                $other = Folder::eventOfTheSameName((string) $newFolder->foldername);
                if ($other !== null) {
                    $newFolder->setError(Container::translator()->t('COM_EVENTGALLERY_SYNC_DATABASE_SYNC_ERROR_DUPLICATE_FOLDERNAME', $newFolder->foldername, $other));
                    continue;
                }
                self::addNewFolder($newFolder->foldername, $newFolder->foldertype, $doPublish);
            }
        }

        return $newFolders;
    }

    /**
     * Makes an event of a new folder - never of one whose name is no plain folder name
     * (Folder\FolderName::isPlain()).
     */
    public function addNewFolder($folder, $foldertype, $doPublishNewFolders) {
        if (!FolderName::isPlain((string)$folder) || !FolderName::isOne((string)$folder)) {
            return;
        }

        /**
         * @var FolderTypeFactory $foldertypeFactory
         * @var FolderType $folderType
         */
        $foldertypeFactory = FolderTypeFactory::getInstance();

        foreach($foldertypeFactory->getFolderTypes(true) as $folderType) {
            $folderClass = $folderType->getFolderHandlerClassname();

            // the id of the kind, not the constant of its class: that loads the class, which
            // the WordPress plugin does not hold for S3, Flickr and Google Photos
            if ($folderType->getId() == $foldertype && class_exists((string) $folderClass)) {
                $folderClass::addNewFolder($folder, $doPublishNewFolders);
                /**
                 * @var $folderFactory FolderFactory
                 */
                FolderFactory::clear();
            }
        }


    }

    /**
     * transforms a foldername into its ID. Since the main id is the folder name we need this mapping.
     *
     * @param $foldername
     */
    public function getFolderId($foldername) {
        if (null == $this->_folders) {
            $db = Container::get(\Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface::class);

            $query = $db->getQuery(true);
            $query->select('id, folder')
                ->from('#__eventgallery_folder');

            $db->setQuery($query);
            $results = $db->loadObjectList();

            $this->_folders = array();

            foreach($results as $row) {
                $this->_folders[$row->folder] = $row->id;
            }
        }

        if (isset($this->_folders[$foldername])) {
            return $this->_folders[$foldername];
        }

        return null;

    }
}
