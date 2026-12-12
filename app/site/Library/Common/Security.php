<?php
namespace Svenbluege\Component\Eventgallery\Site\Library\Common;
use Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Port\DiskInterface;

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */


defined('ABSPATH') || exit;

class Security
{
    /** What the rule of the deny files did with a file, or found: the keys of its answer. */
    public const WRITTEN = 'written';
    public const REMOVED = 'removed';
    public const FOREIGN = 'foreign';
    public const FAILED = 'failed';

    /**
     * What Event Gallery wrote into the deny files before 5.1.2 (2023): one rule for every
     * file of the folder. A file with such a content is one of its own.
     */
    private const FORMER_HTACCESS = 'order deny,allow deny from all';
    private const FORMER_WEB_CONFIG = '<?xml version="1.0" encoding="utf-8" ?><configuration><system.web><authorization><deny users="*"/></authorization></system.web></configuration>';

    /**
     * What Event Gallery wrote into a .htaccess from 5.1.2 until the lines against scripts came
     * (issue #2630): the image, the video and the WebP text without them. A file with such a content is
     * one of its own, so the folder of the thumbnails gets the new text by itself.
     */
    private const FORMER_IMAGE_HTACCESS = '<FilesMatch "(?i)\.(jpg|gif|png|jpeg|webp)$"> Order Allow,Deny Deny from all </FilesMatch> <FilesMatch "(?i)\.(mp4)$"> Order Allow,Deny Allow from all </FilesMatch>';
    private const FORMER_VIDEO_HTACCESS = '<FilesMatch "(?i)\.(jpg|gif|png|jpeg|webp|mp4)$"> Order Allow,Deny Deny from all </FilesMatch>';
    private const FORMER_WEBP_HTACCESS = '<IfModule mod_rewrite.c> RewriteEngine On RewriteCond %{HTTP_ACCEPT} image/webp RewriteCond %{REQUEST_FILENAME}\.webp -f RewriteRule ^([^?#%]+\.jpe?g)$ $1.webp [T=image/webp,L] </IfModule> <IfModule mod_headers.c> <FilesMatch "(?i)\.(jpe?g|webp)$"> Header append Vary Accept </FilesMatch> </IfModule>';

    /**
     * makes sure a path ends with exactly one directory separator
     *
     * @param string $path
     * @return string
     */
    private static function normalizePath($path) {
        return rtrim($path, '/\\') . DIRECTORY_SEPARATOR;
    }

    /**
     * write content to a given path and filename, through the disk of the platform
     * (Port\DiskInterface::write()), which makes a folder that is missing
     *
     * @param string $path
     * @param string $filename
     * @param $content
     * @return bool false if the file could not be written
     */
    private static function writeToFile($path, $filename, $content) {
        $filepath = self::normalizePath($path) . $filename;

        return Container::disk()->write($filepath, (string) $content);
    }

    /**
     * add the necessary protection files for a folder to prevent direct access through the web server
     *
     * @param string $path
     * @param bool $videosToo deny the videos as well: the folder of an event which is not public,
     *                        whose videos the site hands out through its video route
     * @return bool false if at least one file could not be written
     */
    public static function protectFolder($path, $videosToo = false) {
        $htaccess = $videosToo ? COM_EVENTGALLERY_VIDEO_PROTECTION_HTACCESS : COM_EVENTGALLERY_IMAGE_PROTECTION_HTACCESS;
        $webConfig = $videosToo ? COM_EVENTGALLERY_VIDEO_PROTECTION_WEB_CONFIG : COM_EVENTGALLERY_IMAGE_PROTECTION_WEB_CONFIG;

        $success = self::writeToFile($path, '.htaccess', $htaccess);
        $success = self::writeToFile($path, 'web.config', $webConfig) && $success;

        return $success;
    }

    /**
     * The deny files of a folder follow a switch: a closed folder has them, an open one has
     * the WebP rule instead. The one rule for the folder of the thumbnails, on every platform -
     * the caller hands in the folder, whether it is closed, and the disk it writes with.
     *
     * - Closed: `.htaccess` and `web.config` are there with the content Event Gallery writes
     *   today. A file which is missing is written; one which Event Gallery wrote in an earlier
     *   version is written anew.
     * - Open: `web.config` is removed and `.htaccess` holds the rewrite rule which hands a
     *   browser the WebP sibling of a JPEG (COM_EVENTGALLERY_IMAGE_WEBP_HTACCESS), so the web
     *   server hands the files of the folder out. IIS gets no rule: a `web.config` with a rewrite
     *   needs URL Rewrite, and without it IIS answers 500 for the whole folder.
     * - A file with a content Event Gallery never wrote is somebody else's: it stays as it is,
     *   in both cases, and the answer names it (FOREIGN). So does a file which cannot be read.
     * - A file which could not be written or deleted is named as well (FAILED).
     * - A folder which does not exist is left alone: there is nothing to hand out.
     *
     * Calling it again changes nothing and repairs what is missing. It reads two small files
     * and writes only when the folder is not as it should be.
     *
     * @param string        $folder the folder, with or without a separator at its end
     * @param bool          $closed whether the web server is to be kept out of it
     * @param DiskInterface $disk   what writes and deletes
     *
     * @return array{written: string[], removed: string[], foreign: string[], failed: string[]}
     *         the names of the files it wrote, removed, left alone as somebody else's, and
     *         could not write or delete
     */
    public static function denyFilesFollow(string $folder, bool $closed, DiskInterface $disk): array
    {
        $outcome = [self::WRITTEN => [], self::REMOVED => [], self::FOREIGN => [], self::FAILED => []];
        $folder = self::normalizePath($folder);

        if (!is_dir($folder)) {
            return $outcome;
        }

        foreach (self::denyFileTexts() as $name => $texts) {
            $file = $folder . $name;
            $there = is_file($file);
            $content = $there ? @file_get_contents($file) : null;
            $wanted = $closed ? $texts[0] : $texts[1];

            if ($there && ($content === false || !self::isOneOf($content, array_filter($texts)))) {
                $outcome[self::FOREIGN][] = $name;
                continue;
            }

            if ($wanted !== null && $content !== $wanted) {
                $outcome[self::change(static fn (): bool => $disk->write($file, $wanted)) ? self::WRITTEN : self::FAILED][] = $name;
            } elseif ($wanted === null && $there) {
                $outcome[self::change(static fn (): bool => $disk->delete($file)) ? self::REMOVED : self::FAILED][] = $name;
            }
        }

        return $outcome;
    }

    /**
     * The deny files of the folder of the thumbnails follow the option "Use precalculated
     * thumbs for local images" (denyFilesFollow()).
     *
     * While thumbnails are sent on demand - by image.php on Joomla, by the thumbnail route on
     * WordPress, which ask who may see the image -, the files in the folder are a cache and
     * the web server is kept out. With the option the web server hands the files out itself,
     * so `web.config` goes and `.htaccess` carries the WebP rule instead of the deny rule. A
     * platform which has nothing that sends a thumbnail on demand
     * (Port\PathsInterface::thumbnailRendererUrl() answers null) hands every thumbnail out as a
     * file, whatever the option says (File\LocalFile::createThumbnailUrl()): there the folder
     * is open as well, or no image had a thumbnail.
     *
     * Called where the option is saved, on install and update, and where a thumbnail is
     * written (decisions/thumbnails.md).
     *
     * @return array{written: string[], removed: string[], foreign: string[], failed: string[]}
     */
    public static function thumbnailDenyFiles(): array
    {
        $paths = Container::paths();
        $handedOutAsFiles = Main::getInstance()->getImage()->doUsePrecalculatedThumbnailsForLocalFiles() || $paths->thumbnailRendererUrl() === null;

        return self::denyFilesFollow($paths->thumbnails(), !$handedOutAsFiles, Container::disk());
    }

    /**
     * thumbnailDenyFiles() for a caller which only wants to know whether the folder is as the
     * option says: the maker of the thumbnails, which calls it for every file it saves.
     *
     * @return bool false when a deny file could not be written or deleted, or when the folder
     *              holds one which is somebody else's
     */
    public static function reconcileImageCacheProtection() {
        $outcome = self::thumbnailDenyFiles();

        return $outcome[self::FOREIGN] === [] && $outcome[self::FAILED] === [];
    }

    /**
     * The contents Event Gallery writes or ever wrote into a deny file, by the name of the
     * file: the first is what it writes into a closed folder of the thumbnails today, the
     * second what it writes into an open one (null: the file goes), then what earlier versions
     * wrote. The constants are read here and not copied: a site may define its own in
     * config_override.php, and that file is its own then.
     *
     * @return array<string, array<int, string|null>>
     */
    private static function denyFileTexts(): array
    {
        return [
            '.htaccess' => [COM_EVENTGALLERY_IMAGE_PROTECTION_HTACCESS, COM_EVENTGALLERY_IMAGE_WEBP_HTACCESS, COM_EVENTGALLERY_VIDEO_PROTECTION_HTACCESS, self::FORMER_HTACCESS, self::FORMER_IMAGE_HTACCESS, self::FORMER_VIDEO_HTACCESS, self::FORMER_WEBP_HTACCESS],
            'web.config' => [COM_EVENTGALLERY_IMAGE_PROTECTION_WEB_CONFIG, null, COM_EVENTGALLERY_VIDEO_PROTECTION_WEB_CONFIG, self::FORMER_WEB_CONFIG],
        ];
    }

    /**
     * Whether a content is one of these texts. White space and capitals do not count: the
     * files of earlier versions had the line endings of the build which made the package.
     *
     * @param string[] $texts
     */
    private static function isOneOf(string $content, array $texts): bool
    {
        $plain = static fn (string $text): string => strtolower((string) preg_replace('/\s+/', '', $text));

        return \in_array($plain($content), array_map($plain, $texts), true);
    }

    /** A change of the disk which failed says no - also where the disk throws or warns. */
    private static function change(callable $change): bool
    {
        try {
            return (bool) @$change();
        } catch (\Throwable $problem) {
            return false;
        }
    }

    /**
     * write the index.html file for the given folder.
     *
     * @param $path
     */
    public static function writeIndexHtmlFile($path) {
        self::writeToFile($path, 'index.html', COM_EVENTGALLERY_IMAGE_PROTECTION_INDEX_HTML);
    }

    /**
     * checks if the file is a file which is used to protect a folder. Example: .htaccess or index.html
     *
     * @param string $filename
     * @return bool
     */
    public static function isProtectionFile($filename) {

        if ($filename == '.htaccess' || $filename == 'web.config' || $filename == 'index.html') {
            return true;
        }

        return false;
    }
}
