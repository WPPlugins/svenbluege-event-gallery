<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Factory;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\AbstractFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\Folder;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\FolderName;

defined('ABSPATH') || exit;

/**
 * The events of the site, by their folder names.
 *
 * **A folder name is a text**, also where it looks like a number: `2024`, `007`, the id of an
 * album on Flickr (decisions/file-and-folder-names.md). The two arrays of this class
 * are keyed by the folder name, and PHP turns a key which is the usual way to write a whole
 * number into that number: `$a['2024']` is `$a[2024]`, while `007`, `1e5` and digits beyond a
 * whole number stay texts. That is exact - no two names share a key - as long as an array is
 * only asked by a name (`isset($a[$name])`, `$a[$name]`), which is all this class does. Who
 * reads the keys back gets numbers among them and casts each to a text
 * (`(string) $key`): the rule of every array of the application which is keyed by a folder
 * name. getFolder() takes such a number for the name of its digits, so a key which was read
 * back and handed on without the cast still names its event.
 *
 * @extends AbstractFactory<FolderFactory>
 */
class FolderFactory extends AbstractFactory
{
    /**
     * @var Svenbluege\Component\Eventgallery\Site\Library\Folder\[]
     */
    protected $_folders;
    protected $_allFolderDatabaseObject = NULL;

    /**
     * Returns a folder
     *
     * @param $foldername string the folder name, a text; a whole number - a key of an array
     *                    which was read back - is the name of its digits
     * @return Folder
     */
    public function getFolder($foldername) {

        if (is_int($foldername)) {
            $foldername = (string) $foldername;
        }

        if (null == $foldername) {
            return null;
        }

        if (!is_string($foldername)) {
            throw new \InvalidArgumentException("can get a folder by String only.");
        }

        return $this->getFolderFromDatabaseObject($foldername);
    }


    /**
     * The events whose kind of storage the platform carries: an event whose folder class is not
     * there - S3 or Flickr in the WordPress plugin, whose classes the build leaves out - is not
     * in the list, as getCarriedFolderById() makes no object of a class which is not there.
     *
     * @return Folder[] by their folder names; a key which PHP made a number is cast to a text
     *                  by who reads the keys (see the class)
     */
    public function getAllFolders() {
        $folders = [];
        foreach ($this->getAllFoldersFromDatabase() as $folder) {
            if (class_exists((string) ($folder->folderhandlerclassname ?? ''))) {
                $folders[$folder->folder] = $this->getFolderFromDatabaseObject($folder->folder);
            }
        }
        return $folders;
    }

    /**
     * @param $id integer
     * @return Folder|null
     */
    public function getFolderById($id) {
        foreach ($this->getAllFoldersFromDatabase() as $folderFromDatabase) {
            if ($folderFromDatabase->id == $id) {
                return $this->getFolderFromDatabaseObject($folderFromDatabase->folder);
            }
        }

        return null;
    }

    /**
     * The event of an id when the platform carries its kind of storage: null when no event has
     * the id, and when the class of its kind is not there - an event on S3, on Flickr or on a
     * shared page of Google Photos in the WordPress plugin, whose classes the build leaves out.
     * It asks class_exists(), as the sitemap of the plugin does, and makes no object of a class
     * which is not there.
     *
     * @param int $id
     * @return Folder|null
     */
    public function getCarriedFolderById(int $id): ?Folder {
        foreach ($this->getAllFoldersFromDatabase() as $folderFromDatabase) {
            if ((int) $folderFromDatabase->id === $id) {
                if (!class_exists((string) ($folderFromDatabase->folderhandlerclassname ?? ''))) {
                    return null;
                }

                return $this->getFolderFromDatabaseObject($folderFromDatabase->folder);
            }
        }

        return null;
    }

    /**
     * @param $foldername
     * @return Folder|null
     */
    protected function getFolderFromDatabaseObject($foldername) {

        if (!array_key_exists($foldername, $this->_folders ?? [])) {

            $databaseFolder = null;

            // a name which no row can hold (not plain, not UTF-8, over the 125 characters of the column)
            // is looked up in the table read, whose statement holds no name: $wpdb refuses a statement with such a text
            $askable = FolderName::isPlain((string) $foldername) && preg_match('/^.{1,125}$/us', (string) $foldername) === 1;
            if (NULL === $this->_allFolderDatabaseObject && empty($this->_folders) && $askable) {
                // the first event of a request is one row: an image request asks for one event.
                // The second name reads the table, so a list reads twice and not once an event.
                // The database compares without case and trailing spaces, a name is exact.
                foreach ($this->getFolderRowsFromDatabase($foldername) as $row) {
                    if ($row->folder === $foldername) {
                        $databaseFolder = $row;
                    }
                }
            } else {
                $databaseFolder = $this->getAllFoldersFromDatabase()[$foldername] ?? null;
            }

            if (isset($databaseFolder->folderhandlerclassname)) {
                $folderClass = $databaseFolder->folderhandlerclassname;
                /**
                 * @var Folder $folderClass
                 * */
                $this->_folders[$foldername] = new $folderClass($databaseFolder);
            } else {
                $this->_folders[$foldername] = null;
            }

        }

        return $this->_folders[$foldername];
    }

    protected function getAllFoldersFromDatabase() {
        if (NULL === $this->_allFolderDatabaseObject) {
            $this->_allFolderDatabaseObject = array();
            foreach($this->getFolderRowsFromDatabase() as $databaseFolder) {
                $this->_allFolderDatabaseObject[$databaseFolder->folder] = $databaseFolder;
            }
        }

        return $this->_allFolderDatabaseObject;
    }

    /**
     * The rows of the events, each with the class of its kind in `folderhandlerclassname`.
     *
     * @param string|null $foldername the event to read, null for all
     * @return object[]
     */
    protected function getFolderRowsFromDatabase(?string $foldername = null): array {
        $db = Container::get(\Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface::class);
        $query = $db->getQuery(true);
        $query->select('f.*');
        $query->from('#__eventgallery_folder f');
        if (null !== $foldername) {
            $query->where('f.folder=:folder')->bind(':folder', $foldername);
        }

        $db->setQuery($query);
        $result = $db->loadObjectList();

        /**
         * @var FolderTypeFactory $folderTypeFactory
         */
        $folderTypeFactory = FolderTypeFactory::getInstance();
        foreach($result as $databaseFolder) {
            $databaseFolder->folderhandlerclassname = $folderTypeFactory->getFolderTypeById($databaseFolder->foldertypeid)->getFolderHandlerClassname();
        }

        return $result;
    }

    public static function clear() {

        /**
         * @var FolderFactory $folderFactory
         */
        $folderFactory = self::getInstance();
        $folderFactory->_folders = null;
        $folderFactory->_allFolderDatabaseObject = null;


        parent::clear();
    }



}
