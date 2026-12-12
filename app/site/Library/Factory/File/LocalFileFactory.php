<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Factory\File;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\AbstractFactory;
use Svenbluege\Component\Eventgallery\Site\Library\File\LocalFile;

defined('ABSPATH') || exit;

class LocalFileFactory extends AbstractFactory
{

    protected $_folders = [];

    /**
     * Returns a file
     *
     * @param $foldername string
     * @param $filename string
     * @return LocalFile
     */
    public function getFile($foldername, $filename) {

        return $this->fileOfRow($this->getFileDBData($foldername, $filename));

    }

    /**
     * The file of a row of the table of the files, for a list which read the rows already
     * (FileFactory::getFileOfRow()). Every kind of file builds itself from its row alone.
     *
     * @param object|null $row
     * @return LocalFile
     */
    public function fileOfRow($row) {
        return new LocalFile($row);
    }

    /**
     * Loads the file date from the database
     *
     * @param $foldername
     * @param $filename
     * @return \stdClass
     */
    protected function getFileDBData($foldername, $filename) {
        $db = $this->db;
        $query = $db->getQuery(true);
        $query->select('*');
        $query->from('#__eventgallery_file');
        $query->where('folder=:folder')
            ->bind(':folder', $foldername);
        $query->where('file=:file')
            ->bind(':file', $filename);
        $db->setQuery($query);
        $file = $db->loadObject();

        return $file;
    }


}
