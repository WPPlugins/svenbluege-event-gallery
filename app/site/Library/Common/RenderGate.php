<?php
/**
 * @package     Event Gallery
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Common;

use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Port\DiskLock;

defined('ABSPATH') || exit;

/**
 * One image is rendered at a time per site: the gate a request passes before it decodes an
 * image for a thumbnail or a WebP sibling. A page of 24 photos starts 24 requests at once, and
 * 24 renderings of 20 to 50 MB each took the memory of a shared host (issue #2695). The gate is
 * the lock of the disk on one file in the folder of the thumbnails (Port\DiskInterface::lock()):
 * the kernel releases it when the process ends, so a request which dies holds nobody up, and a
 * disk without locks lets everybody through.
 *
 * forThumbnail() is the second gate: one per thumbnail file, so that two requests for the same
 * missing size do not both render it (issue #2630). Its lock file lies beside the thumbnail and
 * goes with leave(). A request which takes it after another one let go finds the thumbnail there
 * and renders nothing; the caller asks once more after the lock for that reason.
 */
final class RenderGate
{
    /** the file in the folder of the thumbnails */
    public const FILE = '.render.lock';

    /** what the lock file of one thumbnail adds to its name */
    public const THUMBNAIL_SUFFIX = '.lock';

    /**
     * @param string|null $deletes the lock file which leave() deletes; null for the lock of the site
     */
    private function __construct(private DiskLock $lock, private ?string $deletes = null)
    {
    }

    /**
     * Passes the gate, or waits up to $waitMs for it. Null when another request still renders
     * after the wait: the caller sends what it has, or renders anyway when nothing else will do.
     *
     * @param int $waitMs how long to wait, 0 for not at all
     * @param string|null $folder the folder of the lock file, the folder of the thumbnails by default
     */
    public static function enter(int $waitMs = 0, ?string $folder = null): ?self
    {
        $folder = rtrim($folder ?? Container::paths()->thumbnails(), '/\\');
        if (!is_dir($folder)) {
            Container::disk()->makeFolder($folder);
        }
        $lock = self::take($folder . DIRECTORY_SEPARATOR . self::FILE, $waitMs);

        return $lock === null ? null : new self($lock);
    }

    /**
     * Takes the lock of one thumbnail, or waits up to $waitMs for it. Null when another request
     * still renders this thumbnail after the wait. The folder of the thumbnail must exist: a disk
     * which cannot open the lock file lets everybody through.
     *
     * @param string $thumbnail the file of the thumbnail
     */
    public static function forThumbnail(string $thumbnail, int $waitMs): ?self
    {
        $file = $thumbnail . self::THUMBNAIL_SUFFIX;
        $lock = self::take($file, $waitMs);

        return $lock === null ? null : new self($lock, $file);
    }

    private static function take(string $file, int $waitMs): ?DiskLock
    {
        $until = microtime(true) + $waitMs / 1000;
        while (true) {
            $lock = Container::disk()->lock($file);
            if ($lock !== null) {
                return $lock;
            }
            if (microtime(true) >= $until) {
                return null;
            }
            usleep(50000);
        }
    }

    /**
     * Lets the next request through; also when the object goes. The lock of a thumbnail also
     * deletes its file. A request which opened that file before the delete may take the lock
     * after it, as a request may take a new file of the same name: both find the thumbnail and
     * render nothing.
     */
    public function leave(): void
    {
        $this->lock->release();
        if ($this->deletes !== null) {
            $file = $this->deletes;
            $this->deletes = null;
            if (is_file($file)) {
                Container::disk()->delete($file);
            }
        }
    }
}
