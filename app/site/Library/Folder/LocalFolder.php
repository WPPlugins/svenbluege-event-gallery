<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Folder;
use Svenbluege\Component\Eventgallery\Site\Library\Common\MediaHelper;
use Svenbluege\Component\Eventgallery\Site\Library\Common\SafeName;
use Svenbluege\Component\Eventgallery\Site\Library\Common\Security;
use Svenbluege\Component\Eventgallery\Site\Library\Common\ThumbnailName;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\File\LocalFileFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FileFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FolderFactory;
use Svenbluege\Component\Eventgallery\Site\Library\File\File;
use Svenbluege\Component\Eventgallery\Site\Library\File\FileName;
use Svenbluege\Component\Eventgallery\Site\Library\File\LocalFile;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\SizeSet;
use Svenbluege\Component\Eventgallery\Site\Library\Manager\FolderManager;

defined('ABSPATH') || exit;

class LocalFolder extends Folder
{
    const ID = \Svenbluege\Component\Eventgallery\Site\Library\FolderType::LOCAL;

    /**
     * How many rows one DELETE of a sync removes (removeRows()): some hundred ids are a
     * statement of a few kilobytes, far below every limit a server sets.
     */
    const ROWS_PER_DELETE = 500;

    protected static $_maindir = NULL;

    /**
     * syncs a local folder
     *
     * The signature is the one every kind of storage has (Folder::syncFolder()), and it stays
     * that: the sync of the backend calls this method on the class of whatever storage an
     * event has, and S3Folder, which extends this class, has a method of the same name. PHP
     * holds the declaration of an override to the one above it - a parameter added here
     * without adding it there ends every request which loads S3Folder, on the day of the
     * release (it did, between two commits: decisions/folder-sync.md, "The
     * filter of the plugin is a parameter of a method only a local folder has"). What only a local folder can be asked - which of its files
     * may get a row - is asked of a method only a local folder has: syncDirectory().
     *
     * @param string $foldername
     * @param bool   $use_htacces_to_protect_original_files
     * @return array
     */
    public static function syncFolder($foldername, $use_htacces_to_protect_original_files) {
        return self::syncDirectory((string) $foldername, (bool) $use_htacces_to_protect_original_files);
    }

    /**
     * Brings the rows of the files of an event in step with its directory below the image
     * folder: what syncFolder() does for a local event, with a say for the caller about what
     * gets a row.
     *
     * The rows of the files which are gone are removed, every file which has no row gets one,
     * and the names of the files which have a row afterwards are returned - their metadata are
     * read file by file by who called (File\LocalFile::syncFile()).
     *
     * A file of the folder is what the component can show: an image or a video by the ending
     * of its name (isShown()). Any other file - the empty page and the protection files of the
     * folder, `Thumbs.db`, a PDF, a ZIP, a RAW file - is no file of the event: it gets no row,
     * and a row it has from a sync before 7.0.0 goes as the row of a file which is gone does.
     * The file itself is never touched.
     *
     * A file whose name is no UTF-8 is left alone: it cannot be the name of a row, and a
     * statement which names it fails.
     *
     * Final, and under a name no other kind of storage has: a class which extends this one
     * (S3Folder) cannot declare it another way, and nothing calls it through the class of an
     * event's storage.
     *
     * @param string        $foldername
     * @param bool          $protect whether the protection files of the folder are written (the
     *                               option "Protect Files")
     * @param callable|null $accepts fn (string $file): bool - whether a file of the folder which
     *                               has no row may get one, asked file by file right before the
     *                               row is written. Without it every image and video gets a row,
     *                               as on Joomla. The plugin of WordPress says what it takes of
     *                               them: an image by its content, under a name which is one
     *                               (Sync\FolderSync of the plugin).
     * @return array `status`, `files` (the names of the files which have a row), and `skipped`:
     *               the files which got no row - because a row of the event has their name in
     *               another spelling, each as ['file' => its name, 'has' => the name of the row],
     *               or because their name is no name of a file of an event, each as
     *               ['file' => its name, 'why' => the word of File\FileName::refusal()]
     */
    final public static function syncDirectory(string $foldername, bool $protect, ?callable $accepts = null): array {
        $use_htacces_to_protect_original_files = $protect;

        $db = Container::get(\Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface::class);

        // an event whose folder is gone is unpublished, never deleted
        $folderpath = Container::paths()->images().$foldername;
        if (!file_exists($folderpath)) {
            return self::folderIsGone($foldername);
        }

        /**
         * the array holding the physical files
         */
        $files = [];

        // collect all the physical files. The loop ends with the listing and not at a file
        // which is named "0" - the rows of every file read after it were removed as "gone".
        $dir=dir($folderpath);
        while (false !== ($elm = $dir->read()))
        {
            if (preg_match('//u', $elm) !== 1) {
                continue;
            }

            // only what the component can show: the row of any other file is a broken tile
            if (!self::isShown($elm)) {
                continue;
            }

            if (is_file($folderpath.DIRECTORY_SEPARATOR.$elm)) {
                array_push($files, $elm);
            }

        }

        // The rows of the event whose file is not in the listing: of a file which is gone, and
        // of a file which is no image. Decided here, name by name and letter for letter, and
        // not by a statement which names every file of the folder (rowsWithoutAFile()).
        $rows = self::rowsOf($foldername);
        $gone = self::rowsWithoutAFile($rows, $files);

        // The thumbnails of an image go with its row: they are files nothing finds again, and
        // with the thumbnails handed out as files a web server goes on serving them. Before
        // the rows, so that a run which ends in between leaves rows the next run removes.
        foreach ($gone as $name) {
            LocalFile::deleteThumbnailsOf($foldername, $name);
        }

        // remove deleted files fromes from the database
        self::removeRows($foldername, array_keys($gone));

        $currentfiles = array_values(array_diff_key($rows, $gone));

        $filesToUpdate = $currentfiles;

        # add all new files of a directory to the database
        $skipped = [];
        foreach(self::inOrder(array_diff($files, $currentfiles)) as $file)
        {
            if ($accepts !== null && !$accepts($file)) {
                continue;
            }

            // A name which is no name of a file of an event gets no row (File\FileName, one
            // rule for both platforms): asked for a new file only - a row which is there
            // keeps its name, whatever the rule says about it today.
            $why = FileName::refusal($file);
            if ($why !== null) {
                $skipped[] = ['file' => $file, 'why' => $why];
                continue;
            }

            // a name a row of the event has in another spelling gets no second row
            $other = self::rowOfTheSameName($foldername, $file);
            if ($other !== null) {
                $skipped[] = ['file' => $file, 'has' => $other];
                continue;
            }

            $filepath = $folderpath.DIRECTORY_SEPARATOR.$file;

            $created = self::modifiedAt($filepath);

            $query = $db->getQuery(true);
            $query->insert($db->quoteName('#__eventgallery_file'))
                ->columns(
                    'folder,file,published,'
                    . 'userid,created,modified,ordering'
                )
                ->values(':folder, :file, 1, :userid, :created, now(), 0')
                ->bind(':folder', $foldername)
                ->bind(':file', $file)
                ->bind(':userid', $uid)
                ->bind(':created', $created);

            $uid = self::currentUserId();

            $db->setQuery($query);
            $db->execute();

            array_push($filesToUpdate, $file);
        }

        // the empty page which keeps the folder from being listed - where the folder has none:
        // a page somebody put there with the images is theirs, and is not written over
        if (!is_file($folderpath . DIRECTORY_SEPARATOR . 'index.html')) {
            Security::writeIndexHtmlFile($folderpath);
        }
        if ($use_htacces_to_protect_original_files) {
            $folder = FolderFactory::getInstance()->getFolder($foldername);
            Security::protectFolder($folderpath, $folder !== null && !$folder->isPublic());
        }

        return ["status" => FolderManager::$SYNC_STATUS_SYNC, "files" => $filesToUpdate, "skipped" => $skipped];
    }

    /**
     * The rows of the files of an event, as the table has them.
     *
     * One statement with one value, whatever the folder holds: the answer is as long as the
     * event is large, the question never is.
     *
     * @return array<int, string> the id of a row => the name of its file
     */
    protected static function rowsOf(string $foldername): array {
        $db = Container::get(\Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface::class);

        $query = $db->getQuery(true)
            ->select($db->quoteName(['id', 'file']))
            ->from($db->quoteName('#__eventgallery_file'))
            ->where('folder=:folder')
            ->bind(':folder', $foldername);
        $db->setQuery($query);

        $rows = [];
        foreach ($db->loadObjectList() ?: [] as $row) {
            $rows[(int) $row->id] = (string) $row->file;
        }

        return $rows;
    }

    /**
     * Which rows of an event are the rows of no file of its folder: the rows a sync removes.
     *
     * The names are compared here, letter for letter, as a disk and a bucket tell them apart.
     * Until 7.0.0 the table compared them - `file not in (` every name of the folder `)` -,
     * and it tells neither capitals nor accents apart: the row of `IMG_1.JPG` stayed when the
     * file was renamed to `img_1.jpg`, and the sync of the event ended with "Duplicate entry"
     * when it wrote the row of the new name. Now the old row goes and the file gets a new one,
     * as any renamed file does.
     *
     * @param array<int, string> $rows  the id of a row => the name of its file (rowsOf())
     * @param string[]           $names the names of the files which are there
     * @return array<int, string> the rows which go, id => name
     */
    public static function rowsWithoutAFile(array $rows, array $names): array {
        // a name which is a number becomes a number as a key, here and where it is asked for
        $there = array_fill_keys($names, true);

        return array_filter($rows, static fn ($name): bool => !isset($there[$name]));
    }

    /**
     * The row of an event which has this name in another spelling, for a file which has no row
     * under its own: the name of that row, or null when the file may get a row.
     *
     * The table of the files holds a name once per event, and what "once" is the table says -
     * it tells neither capitals nor accents apart: `IMG_1.JPG` and `img_1.jpg`, `Müller.jpg`
     * and `Muller.jpg` are one name to it, and two files on a disk or in a bucket. So the
     * table is asked, with the name: PHP has no comparison which is the table's. Until 7.0.0
     * nobody asked, and the INSERT of the second file ended the sync of the event with
     * "Duplicate entry".
     *
     * Which of two such files has the row: the one which has it. A row is never taken from
     * its file for another spelling. Of two files which are both new, the one which comes
     * first in the order of inOrder() - the same on every disk and in every bucket.
     */
    protected static function rowOfTheSameName(string $foldername, string $file): ?string {
        $db = Container::get(\Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface::class);

        $query = $db->getQuery(true)
            ->select($db->quoteName('file'))
            ->from($db->quoteName('#__eventgallery_file'))
            ->where('folder=:folder')
            ->where('file=:file')
            ->bind(':folder', $foldername)
            ->bind(':file', $file);
        $db->setQuery($query);
        $other = $db->loadResult();

        return $other === null ? null : (string) $other;
    }

    /**
     * The new files of a folder in the order they get their rows: by their names, byte for
     * byte. A listing has the order of its disk; with this one the same file wins on every
     * system when two names are one name to the table (rowOfTheSameName()) - the one with the
     * capital first, `IMG_1.JPG` before `img_1.jpg`, and the plain letter before the accented
     * one, `Muller.jpg` before `Müller.jpg`.
     *
     * @param string[] $names
     * @return string[]
     */
    protected static function inOrder(array $names): array {
        $names = array_map('strval', array_values($names));
        sort($names, SORT_STRING);

        return $names;
    }

    /**
     * Removes rows of files of an event by their ids, ROWS_PER_DELETE with one statement.
     *
     * No statement of a sync grows with the folder. The one DELETE which named every file
     * which is there did: above 65,535 files MySQL refused it ("Prepared statement contains
     * too many placeholders"), and where the names together were larger than the server's
     * max_allowed_packet the server closed the connection, the database driver connected
     * again, and the sync reported success while the rows stayed
     * (documentation_internal/decisions/folder-sync.md, "2.").
     *
     * @param int[] $ids
     */
    protected static function removeRows(string $foldername, array $ids): void {
        $db = Container::get(\Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface::class);

        foreach (array_chunk(array_map('intval', $ids), self::ROWS_PER_DELETE) as $block) {
            $query = $db->getQuery(true)
                ->delete($db->quoteName('#__eventgallery_file'))
                ->where('folder=:folder')
                ->where($db->quoteName('id') . ' IN (' . implode(',', $block) . ')')
                ->bind(':folder', $foldername);
            $db->setQuery($query);
            $db->execute();
        }
    }

    /**
     * Whether a file of the folder of an event is one the component shows: an image or a video,
     * by the ending of its name and the one list of endings the component has - the list an
     * upload is checked against (uploadImageFile(), the upload model of the backend) and
     * File\LocalFile::updateMetadata() reads a file by. The content is not asked here: a text
     * which is called `a.jpg` gets its row, and the second phase of the sync says what is
     * wrong with it. A name with a script extension before the last one (`x.php.jpg`,
     * FileName::hasScriptPart()) is no image: the folder is served by the web server.
     */
    public static function isShown(string $filename): bool {
        return in_array(strtolower(pathinfo($filename, PATHINFO_EXTENSION)), COM_EVENTGALLERY_ALLOWED_FILE_EXTENSIONS, true)
            && !FileName::hasScriptPart($filename);
    }

    /**
     * Writes the protection files of the image folder anew, so that the videos of an event
     * which is not public are denied and those of a public event are served directly. Only
     * with the option "Protect Files", like every protection file, and only for a folder which
     * exists.
     *
     * @param bool|null $wasPublic unused: the files are cheap to write and say the whole state
     */
    public function updateVideoProtection($wasPublic) {
        $config = \Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main::getInstance();
        if (!$config->getImage()->doUseHtaccessToProtectOriginalFiles()) {
            return;
        }

        $path = Container::paths()->images() . $this->getFolderName() . DIRECTORY_SEPARATOR;
        if (is_dir($path)) {
            Security::protectFolder($path, !$this->isPublic());
        }
    }

    /**
     * What a sync does with an event whose folder is gone: it unpublishes the event, and says
     * so. A folder is gone when somebody deleted it - and when a drive is not mounted, a
     * backup is half restored or an account points at another bucket. The event carries what
     * a person wrote: its title, its text, its password, its category, its tags. So nothing
     * is deleted - not its row, not the rows of its images, not a thumbnail; deleting an event
     * is the act of its owner in the backend. Until 7.0.0 the sync deleted the row without
     * asking; the method which did, deleteFolder(), is gone.
     *
     * One column is written, as the Unpublish button of the list of the events writes it:
     * `published`. Not through the records port: storing the record gives the event the user
     * of the request as its owner and a new date of its last change, and its folder, which the
     * protection files of a stored event follow, is not there.
     *
     * The column is also how a run tells what it did. An event which is published is
     * unpublished, and the answer is SYNC_STATUS_UNPUBLISHED. An event which is unpublished -
     * by the run before, or by its owner - is left as it is, row and dates, and the answer is
     * SYNC_STATUS_MISSING: no run reports the same event as "unpublished" twice. When the
     * folder is back the sync reads it like any folder, and the event stays unpublished until
     * its owner publishes it.
     *
     * S3Folder calls it for an event whose prefix in the bucket holds no object.
     *
     * @param string $foldername
     * @return array{status: int}
     */
    protected static function folderIsGone($foldername): array {
        $db = Container::get(\Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface::class);

        $query = $db->getQuery(true)
            ->select($db->quoteName(['id', 'published']))
            ->from($db->quoteName('#__eventgallery_folder'))
            ->where('folder=:folder')
            ->bind(':folder', $foldername);
        $db->setQuery($query);
        $event = $db->loadObject();

        if ($event === null || (int) $event->published !== 1) {
            return ['status' => FolderManager::$SYNC_STATUS_MISSING];
        }

        $id = (int) $event->id;
        $query = $db->getQuery(true)
            ->update($db->quoteName('#__eventgallery_folder'))
            ->set($db->quoteName('published') . ' = 0')
            ->where('id=:id')
            ->bind(':id', $id);
        $db->setQuery($query);
        $db->execute();

        // the event of this request is the row as it is now
        FolderFactory::clear();

        return ['status' => FolderManager::$SYNC_STATUS_UNPUBLISHED];
    }

    /**
     * @return AddResult[]
     */
    public static function findNewFolders()
    {
        $db = Container::get(\Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface::class);

        $newAddResults = [];
        $folders = [];

        if (file_exists(Container::paths()->images())) {
            $verzeichnis = dir(Container::paths()->images());
        } else {
            return $newAddResults;
        }

        # Hole die verfügbaren Verzeichnisse
        // every one of them: the loop does not end at a directory which is named "0"
        while (false !== ($elm = $verzeichnis->read()))
        { //sucht alle Verzeichnisse mit Bilder
            // Every directory but the two of the listing itself. Which of them may be an event is
            // the rule of a folder name (FolderName::isPlain(), asked by FolderManager): a name
            // which starts with a dot is skipped and named. Until 7.0.0 a name with "cache"
            // behind any character was left out here without a word - "Geocaching-2024" as
            // well as the ".cache" of a very old version the pattern was meant for.
            if (is_dir(Container::paths()->images().$elm) && $elm!='.' && $elm!='..')
            {
                if (is_dir(Container::paths()->images().$elm.DIRECTORY_SEPARATOR ))
                {
                    array_push($folders, $elm);
                }
            }
        }

        // In the order of their names (bytes, as the WordPress sync lists them), not in the
        // order the disk hands them out: readdir() on ext4 follows a hash whose seed differs
        // from file system to file system, so the same folders gave the events another position
        // on every server. New events take their positions in this order, one behind the other,
        // so the last name is the first event of a list sorted by position.
        sort($folders, SORT_STRING);

        $query = $db->getQuery(true);
        $query->select('folder')
            ->from($db->quoteName('#__eventgallery_folder'));
        $db->setQuery($query);
        $currentfolders = $db->loadAssocList(null, 'folder');

        # Füge Verzeichnisse in die DB ein
        foreach(array_diff($folders, $currentfolders) as $foldername)
        {
            $addResult = new AddResult();
            $addResult->setFolderName($foldername);
            $addResult->setFolderType(self::ID);

            array_push($newAddResults, $addResult);

            // Whether the name may be the folder name of an event is one rule for every kind
            // of storage and both platforms, asked by FolderManager (FolderName::refusal()).
            // Here: a name an event has in another spelling. The table says what the same
            // name is (Folder::eventOfTheSameName()).
            $other = preg_match('//u', $foldername) === 1 ? self::eventOfTheSameName($foldername) : null;
            if ($other !== null) {
                $addResult->setError(Container::translator()->t('COM_EVENTGALLERY_SYNC_DATABASE_SYNC_ERROR_DUPLICATE_FOLDERNAME', $foldername, $other));
            }
        }

        return $newAddResults;
    }

    /**
     * adds new folder to the database and return an array of AddResult
     */
    public static function addNewFolder($foldername, $doPublish) {
        // An event is made of a folder. A name which is no directory - a folder which was
        // deleted between the scan and this call - becomes none: it would be an event whose
        // folder is gone from its first moment. (Until 7.0.0 the sync deleted such an event
        // again; it deletes no event any more.)
        if (!is_dir(Container::paths()->images().$foldername)) {
            return;
        }
        // one event per name, as the table tells names apart: of two new folders `Müller` and
        // `Muller` the first one became the event a moment ago
        if (self::eventOfTheSameName((string) $foldername) !== null) {
            return;
        }

        $date = "";
        $temp = array();
        $created = self::modifiedAt(Container::paths()->images().$foldername);

        if (preg_match("/[0-9]{4}-[0-9]{2}-[0-9]{2}/",$foldername, $temp))
        {
            $date = $temp[0];
            $description = str_replace($temp[0],'',$foldername);
        }
        else {
            $description = $foldername;
        }

        $description = trim(str_replace("_", " ", $description));

        // the record of the event, stored as the platform stores it (Port\RecordsInterface); no
        // position here: the table puts a new event behind the last one (FolderPosition)
        Container::records()->save('Folder', [
            'folder' => $foldername,
            'published' => $doPublish ? 1 : 0,
            'date' => $date,
            'description' => $description,
            'userid' => self::currentUserId(),
            'created' => $created,
            'foldertypeid' => 0,
            'attribs' => '',
            'metadata' => '',
        ]);
    }

    public static function getFileFactory() {
        return LocalFileFactory::getInstance();
    }

    /**
     * When a file or a folder of the disk was last changed, as the rows of the events and the
     * files keep it (created): in the time zone PHP runs in, as date() gave it until this
     * class named no function the scanner of WordPress.org refuses. That zone is the one of
     * the server's php.ini on Joomla, which sets none itself, and UTC on WordPress, which
     * does.
     */
    private static function modifiedAt(string $path): string {
        return (new \DateTimeImmutable())->setTimestamp((int) filemtime($path))->format('Y-m-d H:i:s');
    }

    public function isSortable() {
        return true;
    }

    public function supportsFileUpload() {
        return true;
    }

    /**
     * A file which was copied into the folder with FTP and not synchronised yet is on the disk
     * and in no row. An upload of the same name would overwrite it all the same.
     */
    public function hasStoredFile($filename) {
        $filename = basename((string) $filename);

        return $filename !== '' && is_file(Container::paths()->images() . $this->getFolderName() . DIRECTORY_SEPARATOR . $filename);
    }

    public function supportsFileDeletion() {
        return true;
    }

    public function supportsThumbnailDeletion() {
        return true;
    }

    public function supportsImageDataEditing() {
        return true;
    }

    public function  supportsFileHitCount() {
        return true;
    }

    /**
     * Returns all Files
     *
     * @return File[]
     */
    public function getFilesToSync() {

            $sizeSet = new SizeSet();
            $availableSizes = $sizeSet->availableSizes;

            $result = array();
            foreach($this->getFiles() as $file) {
                foreach($availableSizes as $size) {
                    $image_thumb_file = ThumbnailName::path($size, true, $file->getFileName(), $file->getFolderName(), $file->isMainImage());

                    if (!file_exists($image_thumb_file)) {
                        array_push($result, $file);
                    }
                }
            }
            return array_unique($result);

    }

    /**
     * The name an upload stores a file under. A name the event has stays, so the upload replaces
     * that file as before (issue #2630, answer 1a): the name of the row the table finds for it -
     * the table has one row for `IMG_1.JPG` and `img_1.jpg` (rowOfTheSameName()) -, or of a file
     * the event has stored. A new name gets its inner extensions marked
     * (SafeName::markInnerExtensions()): `x.php.jpg` is stored as `x.php_.jpg`.
     *
     * @param string $safeName a name SafeName::file() made
     */
    public function nameForUpload(string $safeName): string
    {
        $kept = self::rowOfTheSameName($this->getFolderName(), $safeName);
        if ($kept !== null || $this->hasStoredFile($safeName)) {
            return $kept ?? $safeName;
        }
        $marked = SafeName::markInnerExtensions($safeName);

        return self::rowOfTheSameName($this->getFolderName(), $marked) ?? $marked;
    }

    public function uploadImageFile($tmpFilename, $userFilename, $user, $move_local_tmp_file = false) {
        $config = \Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main::getInstance();
        $use_htacces_to_protect_original_files = $config->getImage()->doUseHtaccessToProtectOriginalFiles();

        $disk = Container::disk();
        $disk->makeFolder(Container::paths()->images());
        if ($use_htacces_to_protect_original_files) {
            Security::protectFolder(Container::paths()->images());
            Security::writeIndexHtmlFile(Container::paths()->images());
        }

        $path=Container::paths()->images().$this->getFolderName().DIRECTORY_SEPARATOR ;
        $disk->makeFolder($path);

        Security::writeIndexHtmlFile($path);

        if ($use_htacces_to_protect_original_files) {
            Security::protectFolder($path, !$this->isPublic());
        }

        $filename = basename($userFilename);
        $filename = $this->nameForUpload(SafeName::file($filename));

        if (!self::isShown($filename)) {
            return null;
        }

        $mediaHelper = new MediaHelper();
        $mime = $mediaHelper->getMimeType($tmpFilename, true);
        if (empty($mime) || !\in_array($mime, COM_EVENTGALLERY_ALLOWED_MIME_TYPES)) {
            return null;
        }

        if ($move_local_tmp_file) {
            if (!$disk->move($tmpFilename, $path . $filename)) {
                return null;
            }
        } else {
            if (!$disk->takeUpload($tmpFilename, $path . $filename)) {
                return null;
            }
        }

        $db = Container::get(\Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface::class);

        if (file_exists($path.$filename)) {

            /**
             * @var FileFactory $fileFactory
             */

            $fileFactory = FileFactory::getInstance();

            $fileFactory->createFile($user, $this->getFolderName(), $filename);
            LocalFile::updateMetadata($path . $filename, $this->getFolderName(), $filename);
            $fileFactory->clearCache($this->getFolderName(), $filename);

            /**
             * @var LocalFile $file
             */
            $file = $fileFactory->getFile($this->_foldername, $filename);
            $file->deleteThumbnails();
            if ($config->getImage()->doUsePrecalculatedThumbnailsForLocalFiles()) {
                $file->createThumbnails();
            }
            return $file;

        }

        return null;
    }


}
