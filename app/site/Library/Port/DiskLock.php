<?php
/**
 * @package     Event Gallery
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Port;

defined('ABSPATH') || exit;

/**
 * A lock the disk gave this process (DiskInterface::lock()). It goes with release(), with the
 * object, or with the process. A lock which holds nothing stands for a disk which cannot lock:
 * the caller goes on as if it had the lock, and so does everybody else.
 */
final class DiskLock
{
    private ?\Closure $release;

    /**
     * @param \Closure|null $release what lets the lock go; null for a lock which holds nothing
     */
    public function __construct(?\Closure $release)
    {
        $this->release = $release;
    }

    public function __destruct()
    {
        $this->release();
    }

    /** Whether this lock keeps others out, or stands for a disk which cannot lock. */
    public function holds(): bool
    {
        return $this->release !== null;
    }

    public function release(): void
    {
        if ($this->release !== null) {
            $release = $this->release;
            $this->release = null;
            $release();
        }
    }
}
