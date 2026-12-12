<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Thumbnails;

use Svenbluege\Component\Eventgallery\Administrator\Library\Backend\ThumbnailApi;
use Svenbluege\Component\Eventgallery\Site\Library\Common\Security;
use Svenbluege\Component\Eventgallery\Site\Library\Common\ThumbnailName;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FileFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FolderFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FolderTypeFactory;
use Svenbluege\Component\Eventgallery\Site\Library\File\File;
use Svenbluege\Component\Eventgallery\Site\Library\File\LocalFile;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\LocalFolder;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\S3Folder;
use Svenbluege\Component\Eventgallery\Site\Library\FolderType;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\SizeSet;
use Svenbluege\Component\Eventgallery\Site\Library\S3\S3Exception;
use Svenbluege\Eventgallery\WordPress\Platform\WordPressDisk;
use Svenbluege\Eventgallery\WordPress\Plugin;

defined('ABSPATH') || exit;

/**
 * Makes the thumbnails of the local events and of the events on S3.
 *
 * The thumbnail of a local image is a file below the upload folder,
 * `eventgallery_generated/<event>/nocrop_<size>_<file>`. A gallery gets it through the address
 * of the plugin which asks who may see the image (ThumbnailRoute), which makes a file that is
 * missing while a visitor waits - or, with the option "thumbnails as files", from the web
 * server, which makes nothing. So the files are made before a page shows them, and this
 * class does it: for every image of an event which lacks one of its sizes, all sizes of the
 * size set, by the action which makes them for the Thumbnail Generator of the backend
 * (Administrator\Library\Backend\ThumbnailApi::make(), File\LocalFile::createThumbnails()).
 * It is what the Thumbnail Generator of the Joomla backend is there, for a platform which
 * has no such screen yet: `wp eventgallery thumbnails` runs it (Cli\Command). It knows
 * nothing of WP-CLI, so a screen or a scheduled task can run it as well.
 *
 * The thumbnails of an event on S3 lie in the bucket of its account, as on Joomla: which image
 * lacks one is asked of the bucket, and an image is made and uploaded by the same action of the
 * Thumbnail Generator (File\S3File::createThumbnails()). The checks of a file on the disk are
 * those of the local images only.
 *
 * One image at a time: an image is read, made and forgotten before the next. A run can be
 * repeated and interrupted - a size is written under a name of its own and moved into place
 * (Common\ImageProcessor), and an image which has every size is left alone. One image cannot
 * end a run: whatever its making throws is what the run says about that image.
 *
 * The memory: before the maker decodes an image, it asks whether the memory limit of PHP
 * leaves room for it (Helper\ImageMemory) and refuses the image otherwise, which the run
 * says for that image. WP-CLI lifts the memory limit, so under the command no image is
 * refused and the machine is the limit; a caller inside a request of the web has the limit
 * of that request, and raises it the way WordPress does for its own image work if it has to.
 */
final class ThumbnailGenerator
{
    /** The thumbnails were made. */
    public const MADE = 'made';

    /** The image has every size already, and nobody asked to make them again. */
    public const EXISTING = 'existing';

    /** A video: its thumbnails are made of a still, which this plugin cannot take yet. */
    public const VIDEO = 'video';

    /** The row of an image whose file is not in the folder of the event. */
    public const MISSING = 'missing';

    /** No thumbnails: no image, a kind of image nothing is made of, too large for the memory, a disk which refuses. */
    public const FAILED = 'failed';

    private bool $force;

    /**
     * @param bool $force make the thumbnails of every image again, also where they exist
     */
    public function __construct(bool $force = false)
    {
        $this->force = $force;
    }

    /**
     * The events in the tables, by their folder names, with the kind of their storage.
     * Thumbnails are made of the local ones and of those on S3 (`taken`); an event on Flickr or
     * on a shared page keeps its images elsewhere, and its class is not in the plugin yet. So is
     * the class of an event on S3 where the plugin lacks it: the free zip leaves S3 out.
     *
     * @return array<int, array{event: string, type: string, local: bool, taken: bool}>
     */
    public static function events(): array
    {
        $database = Plugin::database();
        $query = $database->getQuery(true)
            ->select($database->quoteName(['folder', 'foldertypeid']))
            ->from($database->quoteName('#__eventgallery_folder'))
            ->order($database->quoteName('folder'));

        $events = [];
        foreach ($database->setQuery($query)->loadObjectList() as $row) {
            $type = FolderTypeFactory::getInstance()->getFolderTypeById((int) $row->foldertypeid);
            $id = (int) $type->getId();
            // an event on S3 only where the plugin has the class of its folder: the free zip leaves S3 out
            $onS3 = $id === FolderType::S3 && class_exists(ltrim((string) $type->getFolderHandlerClassname(), '\\'));
            $events[] = ['event' => (string) $row->folder, 'type' => (string) $type->getName(), 'local' => $id === LocalFolder::ID, 'taken' => $id === LocalFolder::ID || $onS3];
        }

        return $events;
    }

    /**
     * The images of an event, by their file names: every row, published or not - an image
     * which is published tomorrow needs no second run, and who manages the event sees the
     * thumbnail of one which is not.
     *
     * @return string[]
     */
    public function images(string $folder): array
    {
        $names = array_map('strval', FileFactory::getInstance()->getFileNames($folder));
        sort($names, SORT_STRING);

        return $names;
    }

    /**
     * Makes the thumbnails of the images of a local event or of an event on S3.
     *
     * @param string        $folder the folder name of the event
     * @param callable|null $each   fn (string $file, string $result, string $message): void, called after every image
     * @param string[]      $again  images of an event on S3 which are made again, whatever the bucket holds: their
     *                              original changed (Sync\FolderSync)
     *
     * @return array{event: string, images: int, made: int, existing: int, videos: int, missing: int, failed: int, problems: array<string, string>}
     *         how many images the event has and what became of them; problems names the
     *         images which failed or whose file is missing, each with what was wrong
     */
    public function event(string $folder, ?callable $each = null, array $again = []): array
    {
        $result = ['event' => $folder, 'images' => 0, 'made' => 0, 'existing' => 0, 'videos' => 0, 'missing' => 0, 'failed' => 0, 'problems' => []];
        $counted = [self::MADE => 'made', self::EXISTING => 'existing', self::VIDEO => 'videos', self::MISSING => 'missing', self::FAILED => 'failed'];

        if (FolderFactory::getInstance()->getFolder($folder) instanceof S3Folder) {
            $make = $this->inTheBucket($folder, $again);
        } else {
            // The folder of the thumbnails is closed for the web server or open, as the site asks:
            // closed while Event Gallery sends the thumbnails itself (ThumbnailRoute) - the files
            // are its cache then -, open with the option "thumbnails as files". The making of a
            // thumbnail sees to it as well; a run which finds every thumbnail made does it here.
            Security::reconcileImageCacheProtection();
            $make = [$this, 'image'];
        }

        foreach ($this->images($folder) as $file) {
            [$outcome, $message] = $make($folder, $file);

            $result['images']++;
            $result[$counted[$outcome]]++;
            if ($outcome === self::FAILED || $outcome === self::MISSING) {
                $result['problems'][$file] = $message;
            }
            if ($each !== null) {
                $each($file, $outcome, $message);
            }
        }

        return $result;
    }

    /**
     * How an image of an event on S3 is made. Which images lack a thumbnail is asked of the
     * bucket once, before the first image: ThumbnailApi::filesToSync(), which saves the ETags
     * of the thumbnails in the rows as the Thumbnail Generator of Joomla does. An image is made
     * and uploaded by ThumbnailApi::make(); with force every image is made again. A video stays
     * a video, and a bucket which cannot be listed is the failure of every image of the event.
     *
     * @return \Closure fn (string $folder, string $file): array{0: string, 1: string}, as image()
     */
    private function inTheBucket(string $folder, array $again): \Closure
    {
        try {
            // the ETags of the thumbnails are written again from the listing: an image whose original
            // changed is named, or the old thumbnails would count as its own
            $lacking = array_fill_keys(array_map('strval', $again), true);
            foreach (ThumbnailApi::filesToSync($folder, true) as $image) {
                $lacking[(string) $image->getFileName()] = true;
            }
        } catch (S3Exception $unlisted) {
            return static fn (): array => [self::FAILED, $unlisted->getMessage()];
        }

        return function (string $folder, string $file) use ($lacking): array {
            $files = FileFactory::getInstance();
            try {
                $image = $files->getFile($folder, $file);
                if (!$image instanceof File) {
                    return [self::FAILED, 'The event of this image is gone.'];
                }
                if (Plugin::leavesOut($image)) {
                    return [self::VIDEO, ''];
                }
                if (!$this->force && !isset($lacking[$file])) {
                    return [self::EXISTING, ''];
                }

                $made = ThumbnailApi::make($folder, $file);

                return empty($made['errors']) ? [self::MADE, ''] : [self::FAILED, implode(' ', array_map('strval', (array) $made['errors']))];
            } catch (\Throwable $error) {
                // one image must not end the run, as in image()
                return [self::FAILED, $error->getMessage() !== '' ? $error->getMessage() : \get_class($error)];
            } finally {
                $files->clearCache($folder, $file);
            }
        };
    }

    /**
     * Makes the thumbnails of one image of a local event, if it lacks one.
     *
     * @return array{0: string, 1: string} what became of it - MADE, EXISTING, VIDEO, MISSING or
     *                                     FAILED - and, for the last two, what was wrong
     */
    public function image(string $folder, string $file): array
    {
        $files = FileFactory::getInstance();

        try {
            $image = $files->getFile($folder, $file);
            if (!$image instanceof File) {
                return [self::FAILED, 'The event of this image is gone.'];
            }

            // The free plugin has no tool which takes the still of a video (Plugin::showsVideos()).
            if (Plugin::leavesOut($image)) {
                return [self::VIDEO, ''];
            }

            $original = Container::paths()->images() . $folder . DIRECTORY_SEPARATOR . $file;
            if (!is_file($original)) {
                return [self::MISSING, 'The file is not in the folder of the event.'];
            }

            if (!$this->force && !self::lacksAThumbnail($image)) {
                return [self::EXISTING, ''];
            }

            // asked before the image library is: it answers a file which is no image with a
            // warning of PHP and the words "File not found"
            if (!$image->isVideo() && @getimagesize($original) === false) {
                return [self::FAILED, 'The file is no image.'];
            }

            // the making of one image is the one of the Thumbnail Generator of the backend
            $made = ThumbnailApi::make($folder, $file);
            if (!empty($made['errors'])) {
                return [self::FAILED, implode(' ', array_map('strval', (array) $made['errors']))];
            }

            self::notOlderThanItsImage($image, $original);
            self::keepFromBeingListed(\dirname(self::thumbnail($image, (new SizeSet())->availableSizes[0])));

            return [self::MADE, ''];
        } catch (\Throwable $error) {
            // One image must not end the run, whatever its making throws: a picture of a watermark
            // which cannot be read, a disk which refuses - and an Error, which no catch of the
            // application holds: a class which has not moved into the plugin ends in one.
            return [self::FAILED, $error->getMessage() !== '' ? $error->getMessage() : \get_class($error)];
        } finally {
            // the factory keeps every image it read for the request: a run forgets each
            $files->clearCache($folder, $file);
        }
    }

    /**
     * Whether one of the sizes of the size set has no file - what the Thumbnail Generator of
     * Joomla asks. The shortcode asks it as well, for the note which tells an editor that a
     * page shows images whose thumbnails were not made (Frontend\Shortcodes). An image which
     * is not local has no thumbnail file here: no, without a request to its storage.
     */
    public static function lacksAThumbnail(File $image): bool
    {
        if (!$image instanceof LocalFile) {
            return false;
        }

        foreach (array_unique((new SizeSet())->availableSizes) as $size) {
            if (!is_file(self::thumbnail($image, (int) $size))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether a thumbnail of an image is older than the image: the file was replaced since its
     * thumbnails were made, and they show what it was. The sync asks this for every image and
     * has such thumbnails made again (Sync\FolderSync); a run of this class alone leaves them,
     * as the Thumbnail Generator of Joomla does, unless it is told to make every image again.
     * An image without thumbnails has none which is old.
     */
    public static function isOlderThanItsImage(File $image): bool
    {
        $changed = @filemtime(Container::paths()->images() . $image->getFolderName() . DIRECTORY_SEPARATOR . $image->getFileName());
        if ($changed === false) {
            return false;
        }

        foreach (array_unique((new SizeSet())->availableSizes) as $size) {
            $made = @filemtime(self::thumbnail($image, (int) $size));
            if ($made !== false && $made < $changed) {
                return true;
            }
        }

        return false;
    }

    /**
     * A made thumbnail gets at least the file time of its image. The clock of a machine which
     * went back, or an image dated in the future (a camera date which SFTP or rsync kept), makes
     * a thumbnail older than its image the moment it is made, and isOlderThanItsImage() would
     * have every run make it again. A replaced image with a newer time is still found.
     */
    private static function notOlderThanItsImage(File $image, string $original): void
    {
        clearstatcache();
        $changed = @filemtime($original);
        if ($changed === false) {
            return;
        }

        $disk = new WordPressDisk();
        foreach (array_unique((new SizeSet())->availableSizes) as $size) {
            $path = self::thumbnail($image, (int) $size);
            $made = @filemtime($path);
            if ($made !== false && $made < $changed) {
                $disk->touch($path, $changed);
            }
        }
        clearstatcache();
    }

    private static function thumbnail(File $image, int $size): string
    {
        return ThumbnailName::path($size, true, $image->getFileName(), $image->getFolderName(), (bool) $image->isMainImage());
    }

    /**
     * Puts an empty page into the folder of the thumbnails and into the one of an event, where
     * there is none: a web server which lists a folder without an index would list the
     * thumbnails of every event, also of one no page shows. Whether the web server may hand
     * out the files is another question, which the option of the site answers (event()).
     */
    private static function keepFromBeingListed(string $folderOfTheEvent): void
    {
        foreach ([rtrim(Container::paths()->thumbnails(), '/\\'), $folderOfTheEvent] as $folder) {
            if (is_dir($folder) && !is_file($folder . '/index.html')) {
                Security::writeIndexHtmlFile($folder);
            }
        }
    }
}
