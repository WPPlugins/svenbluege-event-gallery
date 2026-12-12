<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Folder;
defined('ABSPATH') || exit;

/**
 * Simple Class so store the result if we try to add the folder to the database.
 *
 * Class AddResult
 */
class AddResult
{
    /**
     * @var String
     */
    public $error;

    /**
     * @var String
     */
    public $foldername;

    /**
     * @var int
     */
    public $foldertype;

    /**
     * @return int
     */
    public function getFoldertype()
    {
        return $this->foldertype;
    }

    /**
     * @param int $foldertype
     */
    public function setFoldertype($foldertype)
    {
        $this->foldertype = $foldertype;
    }

    /**
     * @return String
     */
    public function getError()
    {
        return $this->error;
    }

    /**
     * @param String $error
     */
    public function setError($error)
    {
        $this->error = $error;
    }

    /**
     * @return String
     */
    public function getFolderName()
    {
        return $this->foldername;
    }

    /**
     * @param String $folder
     */
    public function setFolderName($foldername)
    {
        $this->foldername = $foldername;
    }

    /**
     * The name of the directory is no plain folder name (EventModel::isPlainFolderName()): the sync
     * makes no event of it and names it as skipped.
     *
     * @var bool
     */
    public $skipped = false;

    /**
     * Why the name is no folder name of an event: the word of Folder\FolderName::refusal(),
     * null for a name which is one. No event is made of such a folder; who shows the result
     * says the sentence of the word (the backend: Helper\RefusedName).
     *
     * @var string|null
     */
    public $refused = null;

    public function getRefused(): ?string
    {
        return $this->refused;
    }

    public function setRefused(?string $refused)
    {
        $this->refused = $refused;
    }

    public function isSkipped(): bool
    {
        return $this->skipped;
    }

    public function setSkipped(bool $skipped)
    {
        $this->skipped = $skipped;
    }
}
