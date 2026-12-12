<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Platform;

use Svenbluege\Component\Eventgallery\Site\Library\Port\DiskInterface;
use Svenbluege\Component\Eventgallery\Site\Library\Port\DiskLock;

defined('ABSPATH') || exit;

/**
 * The disk on WordPress: the functions WordPress has for changing it.
 *
 * The files of Event Gallery lie below the upload folder (WordPressPaths). WordPress writes
 * that folder directly, as whoever PHP runs as, on every site - also on one which updates its
 * plugins over FTP -, so a file is moved by the direct file system of WordPress and not by
 * the one a site configured for its updates.
 */
final class WordPressDisk implements DiskInterface
{
    private ?\WP_Filesystem_Direct $filesystem = null;

    /** wp_delete_file(): a plugin can keep WordPress from deleting a file, and the answer says so. */
    public function delete(string $path): bool
    {
        return (bool) wp_delete_file($path);
    }

    /** wp_mkdir_p(), with the rights of the folder above. It makes the folders above as well. */
    public function makeFolder(string $path): bool
    {
        return (bool) wp_mkdir_p($path);
    }

    /**
     * The move of the direct file system with overwrite: it deletes what is at the destination
     * first, recursively, and follows a link to a folder into it. So a destination which is a
     * folder or a link is refused before the move, and nothing is deleted. A folder moves without
     * overwrite, so nothing which exists is replaced by it.
     */
    public function move(string $from, string $to): bool
    {
        if (is_link($to) || is_dir($to)) {
            return false;
        }
        if (is_dir($from)) {
            return !file_exists($to) && (bool) $this->filesystem()->move($from, $to, false);
        }

        return (bool) $this->filesystem()->move($from, $to, true);
    }

    /**
     * Only a file PHP took as an upload in this request is moved, into the folder of its event
     * below the upload folder, under the safe name the caller gives (the upload of the backend,
     * Rest\AdminRoutes). Then it gets the rights WordPress gives a file it writes, as write()
     * gives them: PHP made the temporary file readable for its owner alone. As in
     * wp_handle_upload(), a change of the rights which fails does not undo the upload. Not
     * wp_handle_upload(), which stores in a folder of the year and the month, names the file
     * itself and makes no entry of the Media Library either way (decisions/wordpress-backend.md,
     * N12).
     */
    public function takeUpload(string $temporary, string $to): bool
    {
        if (!is_uploaded_file($temporary) || !$this->move($temporary, $to)) {
            return false;
        }

        // PHP's own chmod(), as wp_handle_upload() calls it: WP_Filesystem_Direct::chmod() of WordPress 7.0
        // compares the mode with `fileperms() | 0644` and so leaves the temporary file of 0600 as it is
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_chmod -- see above
        chmod($to, self::fileMode());

        return true;
    }

    /**
     * wp_mkdir_p() for the folder, then the direct file system writes the file and gives it
     * the rights WordPress gives a file it writes (fileMode()).
     */
    public function write(string $path, string $content): bool
    {
        if (!wp_mkdir_p(dirname($path))) {
            return false;
        }

        return (bool) $this->filesystem()->put_contents($path, $content, self::fileMode());
    }

    /**
     * Sets the modification time of a file: touch() of the direct file system. It is no part of
     * the port (DiskInterface); the thumbnail maker of the plugin asks for it
     * (Thumbnails\ThumbnailGenerator).
     */
    public function touch(string $path, int $time): bool
    {
        return (bool) $this->filesystem()->touch($path, $time, $time);
    }

    /**
     * The rights WordPress gives a file it writes: FS_CHMOD_FILE, which WP_Filesystem() defines
     * for a request which asked for a file system, worked out the same way for one which did not.
     */
    private static function fileMode(): int
    {
        return defined('FS_CHMOD_FILE') ? (int) FS_CHMOD_FILE : (fileperms(ABSPATH . 'index.php') & 0777 | 0644);
    }

    /**
     * A walk of its own from the bottom: wp_delete_file() for a file and for a link, the rmdir()
     * of the direct file system for each folder it emptied. Not the recursive delete() of the
     * file system, which follows a link into the folder it leads to and empties that one.
     */
    public function removeFolder(string $path): bool
    {
        $path = rtrim($path, '/\\');
        if ($path === '') {
            return false;
        }
        if (!is_link($path) && is_dir($path)) {
            foreach (array_diff((array) scandir($path), ['.', '..']) as $entry) {
                $child = $path . '/' . $entry;
                if (is_dir($child) && !is_link($child)) {
                    $this->removeFolder($child);
                } else {
                    wp_delete_file($child);
                }
            }
            $this->filesystem()->rmdir($path);
        } elseif (is_link($path)) {
            wp_delete_file($path);
        }
        clearstatcache();

        return !is_link($path) && !file_exists($path);
    }

    private function filesystem(): \WP_Filesystem_Direct
    {
        if ($this->filesystem === null) {
            // a request of the site loads neither class
            require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-base.php';
            require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-direct.php';

            $this->filesystem = new \WP_Filesystem_Direct(null);
        }

        return $this->filesystem;
    }

    /**
     * flock() on the file, which the kernel releases with the process. WP_Filesystem has no
     * lock, and flock() wants a handle of PHP: the one place of the plugin which opens a file
     * itself.
     */
    public function lock(string $file): ?DiskLock
    {
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- see above
        $handle = @fopen($file, 'c');
        if ($handle === false) {
            return new DiskLock(null);
        }
        $wouldBlock = 0;
        if (@flock($handle, LOCK_EX | LOCK_NB, $wouldBlock)) {
            return new DiskLock(static function () use ($handle): void {
                @flock($handle, LOCK_UN);
                // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- the handle of the lock
                fclose($handle);
            });
        }
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- the handle of the lock
        fclose($handle);

        // held by another process - or a file system without locks, which holds nobody up
        return $wouldBlock ? null : new DiskLock(null);
    }
}
