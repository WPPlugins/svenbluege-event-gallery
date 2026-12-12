<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Port;

defined('ABSPATH') || exit;

/**
 * What the application changes on the disk of the server: it deletes a file, makes a folder,
 * moves a file or a folder, takes a file a browser uploaded and writes a small file of its own.
 *
 * Reading the disk is the same on every platform, and the application does it itself
 * (is_file(), filemtime(), a listing of a folder, a piece of a file: Common\FileBytes).
 * Changing it is not: WordPress has functions of its own for that, and the scanner of its
 * plugin directory refuses the functions of PHP in the code of a plugin - unlink(), mkdir(),
 * rename() and, as an error which stops an upload, move_uploaded_file(). The classes which
 * name no platform therefore ask this port; on Joomla it calls the functions the code called
 * itself (Platform\Joomla\JoomlaDisk).
 *
 * Not here: the bytes of an image. A thumbnail is written by the image library which made it
 * (GD) and gets its EXIF data and its colour profile with file_put_contents()
 * (Common\JpegExif, Common\JpegIccProfile): no platform has a function for that, and the
 * scanner has no objection.
 *
 * Where the files are is another question (PathsInterface). Every path here is a full path
 * on the server.
 */
interface DiskInterface
{
    /**
     * Deletes a file which is there; the caller asks first.
     *
     * @return bool true when the file is gone
     */
    public function delete(string $path): bool;

    /**
     * Makes a folder which is missing, below a folder which exists: the application makes its
     * folders from the top.
     *
     * @return bool true when the folder is there afterwards - also when it was there before
     */
    public function makeFolder(string $path): bool;

    /**
     * Moves a file of the server to another place, over a file which is there already. A
     * destination which is a folder or a link is refused, and nothing at it is changed.
     *
     * Moves a folder as well - the folder of a local event whose folder name changed - but never
     * over anything: a destination which exists, also as a file or a link, is refused. Which
     * folder may move is the caller's question (Folder\FolderName::directlyBelow()).
     *
     * @param string $from the file or the folder
     * @param string $to   its new path, in a folder which exists
     *
     * @return bool true when the file or the folder is at its new place
     */
    public function move(string $from, string $to): bool;

    /**
     * Moves a file which a browser uploaded in this request from its temporary place into
     * the application, over a file which is there already. A path which is no upload of this
     * request is refused, whatever it points at: the name comes from the request. A destination
     * which is a folder or a link is refused as by move().
     *
     * @param string $temporary where PHP put the upload (the tmp_name of the file)
     * @param string $to        its path, in a folder which exists
     *
     * @return bool true when the file is at its place
     */
    public function takeUpload(string $temporary, string $to): bool;

    /**
     * Writes a file of the application's own with this content, over a file which is there:
     * the files which keep the web server out of a folder, and the empty page of a folder
     * (Common\Security). A folder which is missing is made, with the folders above it.
     *
     * @return bool true when the file holds the content
     */
    public function write(string $path, string $content): bool;

    /**
     * Removes a folder with everything in it: the folder of the originals or of the thumbnails
     * of a deleted event. A link inside it - or the path itself, when it is one - is removed and
     * never followed: what it leads to keeps its files. Which folder may go is the caller's
     * question (Folder\FolderName::directlyBelow()).
     *
     * @return bool true when nothing is there afterwards - also when nothing was there before
     */
    public function removeFolder(string $path): bool;

    /**
     * Takes the lock named by a file for this process, without waiting: null while another
     * process holds it. The lock goes with the DiskLock, or with the process, so a request
     * which dies holds nobody up. A disk which cannot lock - a file which cannot be opened, a
     * file system without locks - answers a lock which holds nothing: everybody goes on then
     * (Common\RenderGate, which lets one request render at a time).
     *
     * @param string $file the lock file; made when it is missing
     */
    public function lock(string $file): ?DiskLock;
}
