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
use Svenbluege\Component\Eventgallery\Site\Library\File\File;
use Svenbluege\Component\Eventgallery\Site\Library\Port\VisitorInterface;

defined('ABSPATH') || exit;

/**
 * @extends AbstractFactory<FileFactory>
 */
class FileFactory extends AbstractFactory
{

    protected $_folders = Array();

    /**
     * Returns a file
     *
     * @param $foldername string
     * @param $filename string
     * @return File
     */
    public function getFile($foldername, $filename) {

        if (!is_string($foldername) || !is_string($filename)) {
            throw new \InvalidArgumentException("Can't create a file object with an object. Use plain Strings instead.");
        }

        if (!isset($this->_folders[$foldername][$filename])) {

            /**
             * @var FolderFactory $folderFactory
             */
            $folderFactory = FolderFactory::getInstance();
            $folder = $folderFactory->getFolder($foldername);

            if ($folder == null) {
                $this->_folders[$foldername][$filename] = null;
            } else {
                $fileFactory = $folder->getFileFactory();
                $this->_folders[$foldername][$filename] = $fileFactory->getFile($foldername, $filename);
            }

        }

        return $this->_folders[$foldername][$filename];
    }

    /**
     * The file of a row of the table of the files which a list read already, kept as
     * getFile() keeps it: the list builds its files without reading each row again. A file
     * of that name which was built before in this request is the one returned.
     *
     * @param object $row a row of #__eventgallery_file, all its columns
     * @return File|null null when the event of the row does not exist
     */
    public function getFileOfRow($row) {
        $foldername = $row->folder;
        $filename = $row->file;

        if (!isset($this->_folders[$foldername][$filename])) {
            /**
             * @var FolderFactory $folderFactory
             */
            $folderFactory = FolderFactory::getInstance();
            $folder = $folderFactory->getFolder($foldername);

            $this->_folders[$foldername][$filename] = $folder == null ? null : $folder->getFileFactory()->fileOfRow($row);
        }

        return $this->_folders[$foldername][$filename];
    }

    /**
     * @param $id int
     * @return File|null
     */
    public function getFileById($id) {

        $query = $this->db->getQuery(true)
            ->select('folder, file')
            ->from($this->db->quoteName('#__eventgallery_file'))
            ->where('id=:id')
            ->bind(':id', $id);
        $this->db->setQuery($query);
        $data = $this->db->loadObject();

        if ($data === null) {
            return null;
        }
        return $this->getFile($data->folder, $data->file);
    }

    /**
     * Whether an event has a file of that name. getFile() can not answer this: it builds
     * the file object, and that throws when there is no row.
     *
     * @param string $foldername
     * @param string $filename
     * @return bool
     */
    public function fileExists(string $foldername, string $filename): bool
    {
        $query = $this->db->getQuery(true);
        $query->select('count(1)')
            ->from($this->db->quoteName('#__eventgallery_file'))
            ->where('folder=:folder')
            ->where('file=:file')
            ->bind(':folder', $foldername)
            ->bind(':file', $filename);
        $this->db->setQuery($query);

        return $this->db->loadResult() > 0;
    }

    /**
     * The names of all files of an event, in one query. The upload screen asks about a whole
     * selection at once - a few hundred names - before it sends the first file.
     *
     * @param string $foldername
     * @return string[]
     */
    public function getFileNames(string $foldername): array
    {
        $query = $this->db->getQuery(true);
        $query->select($this->db->quoteName('file'))
            ->from($this->db->quoteName('#__eventgallery_file'))
            ->where('folder=:folder')
            ->bind(':folder', $foldername);
        $this->db->setQuery($query);

        return $this->db->loadColumn() ?: [];
    }

    /**
     * Writes the row of a file which a folder just stored (uploadImageFile() of the local and the
     * S3 folder). It does not tell Smart Search: the row has no metadata and the file no thumbnails
     * yet, and the entry of the index is built from them. The callers of uploadImageFile() call
     * triggerContentChangeStateEvent() once the file is complete - Backend\UploadApi::store() and
     * FolderCopyHelper::copyFiles() of the backend -, so an upload updates the index once.
     *
     * @param VisitorInterface|object|null $user who uploads: the visitor of the identity port
     *                                           (Backend\UploadApi), or a user object of the
     *                                           platform with its `id`; null for nobody
     * @param string $foldername
     * @param string $filename
     */
    public function createFile($user, string $foldername, string $filename)
    {
        $userid = $user == null ? 0 : (int) ($user instanceof VisitorInterface ? $user->id() : $user->id);

        if (!$this->fileExists($foldername, $filename)) {
            $query = $this->db->getQuery(true)
                ->insert($this->db->quoteName('#__eventgallery_file'))
                ->columns('folder,file,userid,created,modified,ordering')
                ->values(':folder, :file, :userid, now(), now(), 0')
                ->bind(':folder', $foldername)
                ->bind(':file', $filename)
                ->bind(':userid', $userid);
        } else {
            $query = $this->db->getQuery(true)
                ->update($this->db->quoteName('#__eventgallery_file'))
                ->set('userid=:userid')
                ->set('created=now()')
                ->set('modified=now()')
                ->where('folder=:folder')
                ->where('file=:file')
                ->bind(':userid', $userid)
                ->bind(':folder', $foldername)
                ->bind(':file', $filename);
        }

        $this->db->setQuery($query);
        $this->db->execute();

        $this->clearCache($foldername, $filename);
    }

    public function clearCache($foldername, $filename) {
        unset($this->_folders[$foldername][$filename]);
    }

    /**
     * Tells the search index of the platform that the image changed (Port\SearchIndexInterface;
     * on Joomla Smart Search). An error of the index does not stop the caller: the file is
     * stored by then.
     *
     * @param string $folder
     * @param string $file
     * @return bool false when the search index could not be updated
     */
    public function triggerContentChangeStateEvent($folder, $file): bool {
        $file = $this->getFile($folder, $file);
        if (!$file) {
            return true;
        }

        return Container::searchIndex()->changeState('com_eventgallery.file', [(int) $file->getId()], $file->isPublished() ? 1 : 0);
    }


}
