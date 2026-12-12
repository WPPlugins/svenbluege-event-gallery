<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Folder;
use Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseDriver;
use Svenbluege\Eventgallery\Vendor\Joomla\Registry\Registry;
use Svenbluege\Component\Eventgallery\Administrator\Table\FolderTable;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Common\UserGroups;
use Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main;
use Svenbluege\Component\Eventgallery\Site\Library\Database\DatabaseObject;
use Svenbluege\Component\Eventgallery\Site\Library\Database\Localizablestring;
use Svenbluege\Component\Eventgallery\Site\Library\Download\FileSource;
use Svenbluege\Component\Eventgallery\Site\Library\Download\LocalFileSource;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FileFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FolderTypeFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\ImageTypeSetFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\TagsFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\WatermarkFactory;
use Svenbluege\Component\Eventgallery\Site\Library\File\File;
use Svenbluege\Component\Eventgallery\Site\Library\FolderType;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\FolderProtection;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\Tags;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\TextSplitter;
use Svenbluege\Component\Eventgallery\Site\Library\ImageTypeSet;
use Svenbluege\Component\Eventgallery\Site\Library\Interface\FolderCapability;
use Svenbluege\Component\Eventgallery\Site\Library\Port\LoggerInterface;
use Svenbluege\Component\Eventgallery\Site\Library\Watermark;

defined('ABSPATH') || exit;


abstract class Folder extends DatabaseObject implements FolderCapability
{
    protected $config = null;

    protected static $_tagsCache = [];

    /**
     * @var string
     */
    protected $_foldername = NULL;

    /**
     * @var FolderTable
     */
    protected $_folder = NULL;

    /**
     * @var ImageTypeSet|null the format set, once getImageTypeSet() resolved it
     */
    protected $_imagetypeset = NULL;

    /** @var bool whether getImageTypeSet() resolved the format set; null is an answer too */
    protected $_imagetypesetResolved = false;

    /** @var mixed the id of the format set the row names, kept from the construction */
    protected $_imagetypesetid = NULL;

    protected $_filecount = NULL;

    /** @var bool|null whether every file of the list is a video, see hasOnlyVideos() */
    protected $_onlyVideos = NULL;

    protected $_attribs = NULL;

    protected $_metadata = NULL;

    /**
     * @var Localizablestring
     */
    protected $_ls_description = NULL;

    /**
     * @var Localizablestring
     */
    protected $_ls_text = NULL;

    /**
     * @var array
     */
    protected $_tags = NULL;

    /**
     * @var Localizablestring
     */
    protected $_ls_passwordhint = NULL;

    /** The name of the log of the events (Port\LoggerInterface); on Joomla com_eventgallery_event.log.php. */
    const LOG = 'event';

    /**
     * @param $object object
     */
    public function __construct($object)
    {
        $this->config = \Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main::getInstance();

        if (!is_object($object)) {
            throw new \InvalidArgumentException("Can't create folder object without an valid data object");
        }

        $this->_folder = $object;
        $foldername = $this->_folder->folder;

        $this->_foldername = $foldername;
        if ($this->_folder == null) {
            $this->_loadFolder();
        }

        $this->_prepareData();

        parent::__construct();
    }


    /**
     * The folder name of the event which has a name already, as the table of the events tells
     * names apart - it tells neither capitals nor accents apart: `Müller`, `MÜLLER`, `Muller`
     * and an umlaut written as a letter with its accent are one name to it, and its key is
     * unique by that. So the table is asked, with the name: PHP has no comparison which is the
     * table's (until 7.0.0 the scans compared with strcasecmp(), which knows capitals of
     * ASCII only, and the INSERT of `Muller` beside `Müller` ended with "Duplicate entry").
     * null for a name no event has. The same question as LocalFolder::rowOfTheSameName() asks
     * for a file.
     */
    public static function eventOfTheSameName(string $foldername): ?string {
        $db = Container::get(\Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface::class);

        $query = $db->getQuery(true)
            ->select($db->quoteName('folder'))
            ->from($db->quoteName('#__eventgallery_folder'))
            ->where($db->quoteName('folder') . ' = :folder')
            ->bind(':folder', $foldername);
        $db->setQuery($query);
        $other = $db->loadResult();

        return $other === null ? null : (string) $other;
    }

    /**
     * use this method to sync new folders to the database. It  returns an array with AddResult objects
     *
     * @return array
     */
    public static function findNewFolders() {
        return Array();
    }

    /**
     * add all new folders automatically.
     */
    public static function addNewFolders($doPublish) {
        $newFolders = self::findNewFolders();
        foreach($newFolders as $folder) {
            self::addNewFolder($folder, $doPublish);
        }
    }


    /**
     * Add a new folder
     * @param $foldername
     * @param $doPublish publish the folder after creation.
     */
    public static function addNewFolder($foldername, $doPublish) {

    }

    /**
     * @return mixed returns the Factory to create a file for this folder.
     */
    public static function getFileFactory() {
        return null;
    }

    /**
     * loads a folder from the databas
     */
    protected function _loadFolder()
    {
        $db = Container::get(\Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface::class);

        $query = $db->getQuery(true);
        $query->select('*');
        $query->from('#__eventgallery_folder');
        $query->where('folder=:folder')
            ->bind(':folder', $this->_foldername);

        $db->setQuery($query);
        $folderObject = $db->loadObject();

        $this->_folder = $folderObject;



    }

	/**
	* Load necessary data for this folder object.
	*/
    protected function _prepareData() {

    	if ($this->_folder == null) {
            return;
        }

		$this->_ls_description = new Localizablestring($this->_folder->description);
        $this->_ls_text = new Localizablestring($this->_folder->text);
        $this->_ls_passwordhint = new Localizablestring($this->_folder->passwordhint);

        // the set is resolved when it is asked for: a thumbnail and a list need no formats
        $this->_imagetypesetid = $this->_folder->imagetypesetid;
    }

    /**
     * @return string
     */
    public function getFolderName()
    {
        return $this->_folder->folder;
    }

    /**
     * The format set of the event: its own set if that is published, else the default
     * published set. Resolved on the first call and kept.
     *
     * @return ImageTypeSet|null
     */
    public function getImageTypeSet()
    {
        if (!$this->_imagetypesetResolved) {
            $this->_imagetypeset = $this->resolveImageTypeSet();
            $this->_imagetypesetResolved = true;
        }

        return $this->_imagetypeset;
    }

    /**
     * @return ImageTypeSet|null
     */
    private function resolveImageTypeSet()
    {
        if ($this->_folder == null) {
            return null;
        }

        /**
         * @var ImageTypeSetFactory $imagetypesetFactory
         */
        $imagetypesetFactory = ImageTypeSetFactory::getInstance();

        if ($this->_imagetypesetid == null) {
            return $imagetypesetFactory->getDefaultImageTypeSet(true);
        }

        $imagetypeset = $imagetypesetFactory->getImageTypeSet($this->_imagetypesetid);
        if (!$imagetypeset->isPublished()) {
            return $imagetypesetFactory->getDefaultImageTypeSet(true);
        }

        return $imagetypeset;
    }

    /**
     * @return bool
     */
    public function isCartable()
    {
        return $this->_folder->cartable == 1;
    }

    /**
     * @return bool
     */
    public function isPublished()
    {
        if (!isset($this->_folder)) {
            return false;
        }

        $published = $this->_folder->published == 1;

        if ($this->_folder->publish_up || $this->_folder->publish_down) {

            // The window is stored in UTC, and a moment is the same in every time zone: the
            // comparison needs none.
            $nowDate = time();
            $nullDate = Container::get(\Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface::class)->getNullDate();
            $publishUp = $this->_folder->publish_up;
            $publishDown = $this->_folder->publish_down;

            $utc = new \DateTimeZone('UTC');
            $publishUp = ($publishUp !== null && $publishUp !== $nullDate) ? new \DateTimeImmutable($publishUp, $utc) : false;
            $publishDown = ($publishDown !== null && $publishDown !== $nullDate) ? new \DateTimeImmutable($publishDown, $utc) : false;

            if ($publishUp && $nowDate < $publishUp->getTimestamp()) {
                $published &= false;
            }

            if ($publishDown && $nowDate > $publishDown->getTimestamp()) {
                $published &= false;
            }

        }
        return $published;
    }

    public function getPublishUp(): ?string  {
        return $this->_folder->publish_up;
    }

    public function getPublishDown(): ?string {
        return $this->_folder->publish_down;
    }

    /**
     * @return string|null the password as the row holds it: NULL for an event which never had
     *                     one, '' for one whose password was removed
     */
    public function getPassword()
    {
        return $this->_folder->password;
    }

    /**
     * Whether the event has a password: the stored value is not the empty text. NULL and ''
     * are no password - what the row of an event holds which never had one, and what the form
     * and the batch of the backend store for "none". Everything else is a password, as it
     * stands and untrimmed: `0` (ticket 1993; until then PHP's empty() made the event one
     * without a password, open to everybody), `00`, and a value of blanks, which always was one.
     * The lock asks the same of the same value (FolderProtection::isUnlocked()).
     *
     * @return bool
     */
    public function hasPassword() {
        return (string) $this->getPassword() !== '';
    }

    public function getPasswordHint()
    {
        if ($this->_ls_passwordhint == null) {
            return "";
        }
        return $this->_ls_passwordhint->get();
    }

    public function getUserGroupIds()
    {
        return $this->_folder->usergroupids;
    }

    /**
     * returns a set of attributes
     *
     * @return \Svenbluege\Eventgallery\Vendor\Joomla\Registry\Registry
     */
    public function getAttribs() {

        if ($this->_attribs == NULL) {
            $registry = new Registry($this->_folder->attribs);
            $this->_attribs = $registry;
        }

        return $this->_attribs;
    }

    /**
     * returns a set of attributes containing metadata information
     *
     * @return \Svenbluege\Eventgallery\Vendor\Joomla\Registry\Registry
     */
    public function getMetadata() {

        if ($this->_metadata == NULL) {
            $registry = new Registry($this->_folder->metadata);
            $this->_metadata = $registry;
        }

        return $this->_metadata;
    }

    public function getMetadataKey() {
        return $this->getMetadata()->get('metakey');
    }

    public function getMetadataDescription() {
        return $this->getMetadata()->get('metadesc');
    }

    /**
     * Whether the event has no password, or the visitor entered it in this session. The
     * one implementation of the second question is FolderProtection::isUnlocked(), which also
     * keeps the list of unlocked events; until 7.0.0 this method held a copy of it.
     *
     * An event without a password asks nobody: what the visitor unlocked is the business of
     * the platform (on Joomla its session), and a platform which cannot unlock an event yet -
     * the WordPress plugin before its event pages - still shows the events which need no lock.
     *
     * @return bool
     */
    public function isAccessible()
    {
        if (!$this->hasPassword()) {
            return true;
        }

        return FolderProtection::isUnlocked($this);
    }

    /**
     * Whether the user groups of the event, or the default user groups of the options,
     * let this visitor see it. The visitor of the request unless one is named.
     *
     * @param \Svenbluege\Component\Eventgallery\Site\Library\Port\VisitorInterface|null $user
     * @return bool
     */
    public function isVisible($user = null) {
        $user = $user ?? Container::identity()->current();
        $userUserGroups = $user->groups();
        $minUserGroups = $this->config->getGeneral()->getDefaultUsergroup();
        $folderUserGroups = explode(',', $this->getUserGroupIds()!=null?$this->getUserGroupIds():"");

        return UserGroups::validateWithOverride($minUserGroups, $folderUserGroups, $userUserGroups);
    }

    /**
     * Whether everybody may see this event, now and later: published now and without an end of
     * its publishing window, no password, visible for the public user group. The videos of a
     * public event are linked directly; those of any other event go through the video route of
     * the site, which checks the visitor (concepts/downloads-and-sharing.md). An event whose
     * window ends is not public here, because it closes without a save which could change the
     * links; a start in the past changes nothing any more (Joomla's Table::publish() sets one).
     *
     * @return bool
     */
    public function isPublic() {
        return $this->isPublished()
            && !$this->hasPublishingEnd()
            && !$this->hasPassword()
            && $this->isPublicVisible();
    }

    /**
     * Whether the publishing window of this event ends at a date. NULL and the null date of the
     * database are no end, as isPublished() reads them: the events of a site which went through
     * 3.12.6 to 3.12.11 keep "0000-00-00 00:00:00" for "none" (the column had that default and no
     * update cleared it). Until the review after WPP3 such an event did not count as public, so
     * its videos went through the video route and its thumbnails were private.
     */
    private function hasPublishingEnd(): bool {
        $publishDown = $this->_folder->publish_down ?? null;
        if (empty($publishDown)) {
            return false;
        }
        $nullDate = Container::get(\Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface::class)->getNullDate();

        return $publishDown !== $nullDate && strpos((string) $publishDown, '0000-00-00') !== 0;
    }

    /**
     * Brings what protects the files of this event in line with its public state after the
     * event was saved or published: the folder types which hand videos out decide what that
     * means (LocalFolder, S3Folder).
     *
     * @param bool|null $wasPublic the state before the change, null for a new event
     */
    public function updateVideoProtection($wasPublic) {
    }

    /**
     * returns true is this folder is visible for the public user group.
     * @return bool
     */
    public function isPublicVisible() {

        /**
         * @var \Svenbluege\Eventgallery\Vendor\Joomla\Registry\Registry $params
         */
        $minUserGroups = $this->config->getGeneral()->getDefaultUsergroup();

        // if no user groups are set at all
        if (empty($this->getUserGroupIds()) && count($minUserGroups)==0 ) {
            return true;
        }

        // use the default usergroups if the folder does not define any
        if (empty($this->getUserGroupIds())) {
            $folderUserGroups = $minUserGroups;
        } else {
            $folderUserGroups = explode(',', $this->getUserGroupIds());
        }

        // if the public user group is part of the folder user groups
        if (UserGroups::includesEverybody($folderUserGroups)) {
            return true;
        }

        return false;
    }

    /**
     * returns the text for the folder.
     *
     * @return String
     */
    public function getText() {
        if ($this->_ls_text == null) {
            return "";
        }

        $splittedText = TextSplitter::split($this->_ls_text->get());
        return $splittedText->fulltext;
    }

    /**
     * returns the intro text for the folder if there is a splitter in the text.
     * Otherwise the introtext is the same as the text.
     *
     * @return String
     */
    public function getIntroText() {
        if ($this->_ls_text == null) {
            return "";
        }
        $splittedText = TextSplitter::split($this->_ls_text->get());
        return $splittedText->introtext;
    }

    /**
     * Returns the display name of this folder
     *
     * @return string
     */
    public function getDisplayName() {
        if ($this->_ls_description == null) {
            return "";
        }
        return $this->_ls_description->get();
    }

    /**
     * returns the date field
     *
     * @return string
     */
    public function getDate() {
        if ($this->_folder->date == null) {
            return "";
        }
        return $this->_folder->date;
    }

    /**
     * returns the number of files in this folder
     *
     * @param bool $publishedOnly defines is the return value contains unpublished files.
     * @return int
     */
    public function getFileCount($publishedOnly = true) {

        // this value might be part of a sql query
        if (isset($this->_folder->overallCount)) {
            return $this->_folder->overallCount;
        }

        if ($this->_filecount === NULL && $publishedOnly && $this->_onlyVideos === NULL) {
            // the count of the published files is the one hasOnlyVideos() reads beside the
            // videos, and a page of an event asks both: one statement answers them
            $this->hasOnlyVideos();
        }

        if ($this->_filecount === NULL) {

            $db = Container::get(\Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface::class);
            $query = $db->getQuery(true)
                ->select('count(1)')
                ->from($db->quoteName('#__eventgallery_file') . ' AS file')
                ->where('folder=:folder')
                ->bind(':folder', $this->_foldername)
                ->where('(file.ismainimageonly IS NULL OR file.ismainimageonly=0)');
            if ($publishedOnly) {
                $query->where('file.published=1');
            }
            $db->setQuery( $query );
            $this->_filecount = $db->loadResult();

        }

        return $this->_filecount;

    }

    /**
     * Whether every published file of the list of the event is a video - the buy bar and the
     * number beside the name of the event (Helper\EventMeta) then speak of videos instead of
     * images. An event without files has none.
     *
     * @return bool
     */
    public function hasOnlyVideos(): bool
    {
        if ($this->_onlyVideos === NULL) {
            $db = Container::get(\Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface::class);
            $video = \Svenbluege\Component\Eventgallery\Site\Library\File\File::TYPE_VIDEO;
            $query = $db->getQuery(true)
                ->select('COUNT(1) AS ' . $db->quoteName('files'))
                ->select('SUM(CASE WHEN file.type = :video THEN 1 ELSE 0 END) AS ' . $db->quoteName('videos'))
                ->from($db->quoteName('#__eventgallery_file') . ' AS file')
                ->where('file.folder = :folder')
                ->where('file.published = 1')
                ->where('(file.ismainimageonly IS NULL OR file.ismainimageonly = 0)')
                ->bind(':folder', $this->_foldername)
                ->bind(':video', $video);
            $db->setQuery($query);
            $counts = $db->loadObject();

            $this->_onlyVideos = $counts !== null && (int) $counts->files > 0 && (int) $counts->files === (int) $counts->videos;
            // the same count as getFileCount() of the published files, which the lists print beside
            // it ("7 videos", Helper\EventMeta): one query for both
            if ($this->_filecount === NULL && $counts !== null) {
                $this->_filecount = (int) $counts->files;
            }
        }

        return $this->_onlyVideos;
    }

    /**
     * @param int $limitstart
     * @param int $limit
     * @param int $imagesForEvents if true load the main images at the first position
     * @param string $sortAttribute definefines a database colum which is used to sort the files
     * @param string $sortDirection defines the sort direction for the sortAttribute column; empty for the direction of the options
     * @param boolean $doOverridewithFolderSettings make this function usable withouth a fallback to the folder settings.
     * @return File[]
     */
    public  function getFiles($limitstart = 0, $limit = 0, $imagesForEvents = 0, $sortAttribute='', $sortDirection='', $doOverridewithFolderSettings = true) {
        /**
         * @var DatabaseDriver $db
         */
        $db = Container::get(\Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface::class);
        $query = $this->filesQuery($imagesForEvents, $sortAttribute, $sortDirection, $doOverridewithFolderSettings)
            ->select('file.*');

        if ($limit != 0) {
            $db->setQuery($query, $limitstart, $limit);
        } else {
            $db->setQuery($query);
        }

        $entries = $db->loadObjectList();

        $result = [];
        /**
         * @var FileFactory $fileFactory
         */
        $fileFactory = FileFactory::getInstance();

        foreach ($entries as $entry) {
            try {
				// the row is read: the file is built from it, not read again
				$file = $fileFactory->getFileOfRow($entry);
				if (null == $file) continue;
				$result[] = $file;
            } catch (\InvalidArgumentException $e) {
                Container::logger()->log(self::LOG, LoggerInterface::INFO, "Folder:getFiles() Could not create a file object for {$entry->folder}/{$entry->file}. Skipping it.");
            }
        }


        return $result;
    }

    /**
     * The names of the files of the list of getFiles(), in its order, without a file object
     * for each row: the page of an image finds its place with them (Page\ImageInEvent).
     *
     * @param string $sortAttribute as getFiles()
     * @param string $sortDirection as getFiles()
     * @return string[]
     */
    public function getFileNamesInOrder($sortAttribute = '', $sortDirection = '') {
        $db = Container::get(\Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface::class);
        $db->setQuery($this->filesQuery(0, $sortAttribute, $sortDirection, true)->select('file.file'));

        return array_map('strval', $db->loadColumn() ?: []);
    }

    /**
     * The statement of the list of getFiles() without its columns: one filter and one order
     * for the files and for their names.
     */
    private function filesQuery($imagesForEvents, $sortAttribute, $sortDirection, $doOverridewithFolderSettings) {
        /**
         * @var DatabaseDriver $db
         */
        $db = Container::get(\Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->from($db->quoteName('#__eventgallery_file') . ' AS file')
            ->where('file.folder=:folder')
            ->bind(':folder', $this->_foldername)
            ->where('file.published=1')
            ->group('file.id');


        /**
         * The order of the event wins; without one, what the caller asked for; without that,
         * the order of the options. So the page of an event, the modules, a content tag and
         * the cover of a list ($imagesForEvents) show one order.
         */
        if ($doOverridewithFolderSettings) {
            $tmp_sortAttribute = $this->getSortAttribute();
            if (!empty($tmp_sortAttribute)) {
                $sortAttribute = $tmp_sortAttribute;
            }

            $tmp_sortDirection = $this->getSortDirection();
            if (!empty($tmp_sortDirection)) {
                $sortDirection = $tmp_sortDirection;
            }
        }

        $options = Main::getInstance()->getEventsList();
        if (empty($sortAttribute)) {
            $sortAttribute = $options->getSortFilesByColumn();
        }
        if (empty($sortDirection)) {
            $sortDirection = $options->getSortFilesByDirection();
        }

        $sortBy = "";
        if (!empty($sortAttribute)) {
            $sortBy = $db->quoteName($sortAttribute) . ' ' . (strtoupper($sortDirection) == 'ASC'?'ASC':'DESC') . ',';
        }

        if ($imagesForEvents == 0) {
            // find files which are allowed to show in a list
            $query->where('file.ismainimageonly=0')
                ->order($sortBy . 'ordering DESC, file.file');
        } else {
            // find files and sort them with the main images first
            $query->order('file.ismainimage DESC, ' . $sortBy. 'ordering DESC, file.file');
        }

        return $query;
    }

    /**
     * @deprecated
     * @return null
     */
    public function getFolderTags() {

        return $this->_folder->foldertags;
    }

    public function checkTags($tags) {
        if (empty($tags)) {
            return true;
        }
        return Tags::checkTags($this->getTags(), $tags);
    }

    /**
     * returns the tags of this folder as ucm_content objects
     *
     * @return array
     */
    public function getTags() {
        if ($this->_tags == null) {

            /**
             * @var TagsFactory $tagsFactory;
             */
            $tagsFactory = TagsFactory::getInstance();
            $this->_tags = $tagsFactory->getTagsForFolderId($this->getId());
        }
        return $this->_tags;
    }


    /**
     * syncs a folder with the used data structure
     *
     * @param $foldername string
     * @param $use_htacces_to_protect_original_files defines if we write a .htaccess file or not if applicable
     */
    public static function syncFolder($foldername, $use_htacces_to_protect_original_files) {

    }

    /**
     * returns the watermark object for this folder
     *
     * @return Watermark|null
     */
    public function getWatermark() {

        /**
         * @var WatermarkFactory $watermarkFactory
         * @var Watermark $watermark
         */
        $watermarkFactory = WatermarkFactory::getInstance();

        $watermark = $watermarkFactory->getWatermarkById($this->_folder->watermarkid);

        return $watermark;
    }

    /**
    * Returns the category id of this folder
    *
    * @return int|null
    */
    public function getCategoryId() {
        return $this->_folder->catid;
    }

    /**
     * The category of the event as the taxonomy port gives it to the visitor: an object with
     * `id`, `title`, `slug` and `published` (Joomla: the node of its category tree). Null for an
     * event without a category and for one the visitor may not see.
     *
     * @return object|null
     */
    public function getCategory()  {
        $id = (int) $this->getCategoryId();
        if ($id <= 0) {
            return null;
        }

        return Container::taxonomy()->category($id);
    }

    /**
     * returns the id of the folder
     * @return int
     */
    public function getId() {
        return $this->_folder->id;
    }

    /**
     * returns the folder type for this folder
     *
     * @return FolderType|null
     */
    public function getFolderType() {

        /**
         * @var FolderTypeFactory $foldertypeFactory
         * @var FolderType $foldertype
         */
        $foldertypeFactory = FolderTypeFactory::getInstance();

        $foldertype = $foldertypeFactory->getFolderTypeById($this->_folder->foldertypeid);

        return $foldertype;
    }

    /**
     * Where the bytes of a file of this event come from (Download\FileSource::for()): the disk
     * of the server. The event of another storage answers with the source of its storage, so
     * that a platform which carries only the local events loads none of the others.
     */
    public function fileSource(File $file): FileSource
    {
        return new LocalFileSource($file);
    }


	/**
	* Returns the number of hits for this folder.
	* @return int
	*/
    public function getHits() {
    	return $this->_folder->hits;
    }

     /**
     * increases the hit counter in the database
     */
    public function countHits() {
        $db = Container::get(\Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->update($db->quoteName('#__eventgallery_folder'))
            ->set($db->quoteName('hits') . ' = (' . $db->quoteName('hits') . ' + 1)')
            ->where($db->quoteName('id') . ' = ' . (int) $this->_folder->id);
        $db->setQuery($query);
        $db->execute();
    }

    /**
     * returns the attribute we use to sort the files of this event.
     *
     * @return String
     */
    public function getSortAttribute() {
        return $this->_folder->sortattribute;
    }

    /**
     * Returns the direction for sorting the files of this event
     *
     * @return string
     */
    public function getSortDirection() {
        return $this->_folder->sortdirection;
    }

    public function doShuffleImages() {
        return $this->_folder->shuffle_images == 1;
    }

    /**
     * The id of the user a new event or file is written down for: the visitor of the request,
     * 0 where there is none - a command of the console, a guest.
     */
    protected static function currentUserId(): int {
        return Container::identity()->current()->id();
    }

    public function isShareable() {
        return $this->getAttribs()->get('use_social_sharing', 1) == 1;
    }

    public function __toString() {
        return $this->getId() . ' ' . $this->getFolderName();
    }

    /**
     * @param $tmpFilename String defines the tmp file name of the uploaded file
     * @param $userFilename String the unsafe string of the original file name
     * @param $user \Joomla\CMS\User\User the user who uploads the file
     * @param $move_local_tmp_file boolean can be used to set the move behavior, so we can use this method not only for post requests.
     * @return File
     */
    public function uploadImageFile($tmpFilename, $userFilename, $user, $move_local_tmp_file = false) {
        throw new \InvalidArgumentException('Unsupported Method');
    }

    /**
     * Whether the storage of this folder holds a file of that name which the database does not
     * know about: a file which was put into the folder of a local event and not synchronised
     * yet. The upload asks this before it replaces anything. A storage which is only ever
     * written through Event Gallery has no such files.
     *
     * @param string $filename the safe name, as it would be stored
     * @return bool
     */
    public function hasStoredFile($filename) {
        return false;
    }

}
