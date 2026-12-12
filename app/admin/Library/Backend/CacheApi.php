<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Administrator\Library\Backend;

use Svenbluege\Component\Eventgallery\Site\Library\Common\Quoted;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\FolderName;

defined('ABSPATH') || exit;

/**
 * Clear Cache as the scripts reach it: one service with one action, which every shell calls -
 * the cache controller of Joomla, the REST routes of the WordPress plugin (Rest\AdminRoutes).
 *
 * `clear` takes the caches to empty by their names (Port\PathsInterface::cacheFolders()):
 * `images` names one folder of the image cache - the thumbnails of one event -, every other
 * name a whole cache, which is emptied when the value is not empty and the platform has that
 * cache. It answers `{"cleared": [...]}`, the names it emptied, in the order of the request
 * fields of the screen.
 *
 * **The folder of the image cache is the guard.** Its name decides what is removed, so it must
 * be a folder directly below the image cache (Folder\FolderName::directlyBelow()): not `..`, not
 * a nested path, not a link, not a name which is not there. Such a name is a 400 with the
 * sentence of the screen, and nothing is removed - also no other cache of the request. What
 * is removed goes through the disk port, which follows no link.
 */
final class CacheApi
{
    /** The actions, by the names the shells map their addresses to. */
    public const ACTIONS = ['clear'];

    /** The caches beside the image cache, in the order the answer names them. */
    public const CACHES = ['googlephotos', 'googlephotossharedpage', 'flickr', 'general'];

    /**
     * Runs one action.
     *
     * @param string               $action one of ACTIONS
     * @param array<string, mixed> $input  the values of the request the action reads
     *
     * @throws \InvalidArgumentException for an action which is not in ACTIONS
     */
    public function handle(string $action, array $input = []): ToolAnswer
    {
        if (!in_array($action, self::ACTIONS, true)) {
            throw new \InvalidArgumentException('Clear Cache has no action ' . json_encode($action, Quoted::FLAGS) . '.');
        }

        return $this->$action($input);
    }

    private function clear(array $input): ToolAnswer
    {
        $caches = Container::paths()->cacheFolders();
        $cleared = [];

        // a folder name is a text: `0` is one
        $folder = trim((string) ($input['images'] ?? ''));
        if ($folder !== '') {
            $path = self::folderOfTheImageCache($folder);
            if ($path === null) {
                return ToolAnswer::error(400, Container::translator()->t('COM_EVENTGALLERY_CLEAR_CACHE_UNKNOWN_FOLDER', $folder));
            }
            // the resolved path, not the name again: checking one thing and deleting another is
            // how such a guard is lost later
            Container::disk()->removeFolder($path);
            $cleared[] = 'images';
        }

        foreach (self::CACHES as $name) {
            if (!empty($input[$name]) && isset($caches[$name])) {
                Container::disk()->removeFolder($caches[$name]);
                $cleared[] = $name;
            }
        }

        return ToolAnswer::data(['cleared' => $cleared]);
    }

    /**
     * The real path of a folder directly below the image cache, or null for a name which is no
     * such folder: `.`, `..`, a nested path, a link, a file, a name which is not there.
     */
    public static function folderOfTheImageCache(string $folder): ?string
    {
        $caches = Container::paths()->cacheFolders();

        return isset($caches['images']) ? FolderName::directlyBelow($caches['images'], $folder) : null;
    }
}
