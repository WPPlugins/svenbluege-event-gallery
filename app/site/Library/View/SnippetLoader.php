<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\View;

use Svenbluege\Component\Eventgallery\Site\Library\Common\Quoted;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Exception\TranslatedException;

defined('ABSPATH') || exit;

/**
 * Finds and renders a snippet: a PHP template fragment under tmpl/snippets which
 * is included with the rendering object as $this, so that it reads the
 * properties of the view and calls its methods the way a layout does.
 *
 * The loader is given a stack of folders and takes the first which has the file
 * (an override folder of the site's template before the shipped snippets). Which
 * file a name resolves to is remembered for the request; every view, module and
 * plugin used to look it up on its own.
 */
final class SnippetLoader
{
    /** @var array<string, string|false> resolved file per folder stack and name */
    private static array $resolved = [];

    /**
     * Snippets which were renamed, new name => old name. 6.5.0 renamed the snippets
     * of the grid layout from "simple" (its name up to 6.0) to "grid". A 6.0 override
     * still asks for the old name, and a site may still have an override file under
     * the old name; both keep working (decisions/distribution-and-supported-versions.md).
     */
    private const RENAMED = [
        'event/grid' => 'event/simple',
        'event/grid_thumbnails' => 'event/simple_thumbnails',
    ];

    /** @var string[] */
    private readonly array $paths;

    /**
     * @param string[] $paths the folders in the order they are searched
     */
    public function __construct(array $paths)
    {
        $this->paths = array_values($paths);
    }

    /**
     * @param string $name e.g. cart/lineitem
     * @return string|null the file of the snippet, null when no folder has it
     */
    public function find(string $name): ?string
    {
        $file = self::fileName($name);
        $key = implode('|', $this->paths) . '|' . $file;

        if (!array_key_exists($key, self::$resolved)) {
            // An old name asks for the new snippet; a folder may still hold its
            // override under the old name, which counts after the new name.
            $base = substr($file, 0, -4);
            $renamedFrom = array_search($base, self::RENAMED, true);
            if ($renamedFrom !== false) {
                $base = $renamedFrom;
            }
            $names = [$base . '.php'];
            if (isset(self::RENAMED[$base])) {
                $names[] = self::RENAMED[$base] . '.php';
            }

            $found = false;
            foreach ($this->paths as $dir) {
                foreach ($names as $candidateName) {
                    $candidate = rtrim($dir, '/\\') . '/' . $candidateName;
                    if (is_file($candidate)) {
                        $found = $candidate;
                        break 2;
                    }
                }
            }
            self::$resolved[$key] = $found;
        }

        return self::$resolved[$key] === false ? null : self::$resolved[$key];
    }

    /**
     * Renders the snippet with $context as $this and returns what it printed.
     *
     * @param array<string, mixed> $values what the caller hands to the snippet, which reads it
     *                                     as $values
     *
     * @throws \RuntimeException when no folder has the snippet
     */
    public function render(string $name, object $context, array $values = []): string
    {
        ob_start();
        try {
            $this->show($name, $context, $values);
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }

        return (string) ob_get_clean();
    }

    /**
     * Prints the snippet where the call stands, with $context as $this: an include, without a
     * buffer and without a string. It is what a template of the output contract calls
     * ($this->show(), documentation_internal/concepts/output-contract.md) - markup is printed
     * by the template which holds it and is never handed on as a value. render() is this
     * call with a buffer around it.
     *
     * @param array<string, mixed> $values what the caller hands to the snippet, which reads it
     *                                     as $values
     *
     * @throws \RuntimeException when no folder has the snippet
     */
    public function show(string $name, object $context, array $values = []): void
    {
        $template = $this->find($name);
        if ($template === null) {
            throw new TranslatedException('JLIB_APPLICATION_ERROR_LAYOUTFILE_NOT_FOUND', 500, json_encode($name, Quoted::FLAGS));
        }

        // Bound to the context and scoped to its class, so that the snippet sees
        // $this exactly as an include inside one of its methods did. Only the
        // template path and the values of the caller are in the local scope of the include.
        $include = \Closure::bind(
            function (string $__template, array $values): void {
                include $__template;
            },
            $context,
            \get_class($context)
        );

        $include($template, $values);
    }

    /**
     * The file a snippet name stands for: the name cleaned of anything but
     * letters, digits, underscore, dot and slash (the rule the views always
     * applied), lower case, with .php. A name is never user input; the cleaning
     * keeps a typo from reaching the file system.
     */
    public static function fileName(string $name): string
    {
        $clean = (string) preg_replace('/[^A-Z0-9_\.-\/]/i', '', $name);
        $clean = ltrim(str_replace('..', '', $clean), '/');

        return strtolower($clean) . '.php';
    }

    /**
     * Forgets the resolved files. The unit tests use it; a request never needs it.
     */
    public static function clearCache(): void
    {
        self::$resolved = [];
    }
}
