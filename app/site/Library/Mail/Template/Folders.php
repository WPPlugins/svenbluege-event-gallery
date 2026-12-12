<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Mail\Template;

defined('ABSPATH') || exit;

/**
 * The loader of the engine: reads the files a mail template extends or includes - the frame,
 * a building block - from a list of folders, the first which has the file wins.
 *
 * It is the only way of a template to a file, so it is strict about names: a name is folders
 * and a file below one of the folders - letters, digits, dot, dash and underscore, no part of
 * it starting with a dot - and ends with .tpl. So there is no way up (..), no absolute path,
 * no stream wrapper and no file which is no template.
 */
final class Folders
{
    /** @var string[] */
    private array $folders;

    /**
     * @param string[] $folders where the templates are, e.g. the override folder of a site and
     *                          the folder Event Gallery ships
     */
    public function __construct(array $folders)
    {
        $this->folders = $folders;
    }

    /**
     * @return string|null the template of that name, or null when there is none
     */
    public function __invoke(string $name): ?string
    {
        if (!preg_match('~^[A-Za-z0-9_-][A-Za-z0-9_.-]*(/[A-Za-z0-9_-][A-Za-z0-9_.-]*)*\.tpl$~D', $name)) {
            return null;
        }

        foreach ($this->folders as $folder) {
            $path = rtrim($folder, '/\\') . '/' . $name;

            if (is_file($path)) {
                $source = file_get_contents($path);

                return $source === false ? null : $source;
            }
        }

        return null;
    }
}
