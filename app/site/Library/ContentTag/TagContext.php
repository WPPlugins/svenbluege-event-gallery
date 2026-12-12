<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\ContentTag;

use Svenbluege\Component\Eventgallery\Site\Library\Common\CSSRenderer;
use Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main;
use Svenbluege\Component\Eventgallery\Site\Library\View\ViewContextInterface;
use Svenbluege\Component\Eventgallery\Site\Library\View\ViewContextTrait;

defined('ABSPATH') || exit;

/**
 * The view context of a content tag: $this of the layouts of a tag (event, image, locked) and
 * of the snippets they show. It is the view context of the application, ViewContextTrait, with
 * the properties of the tag being rendered - $this->config, mode, attr, doCrop, cssClass,
 * entries, eagerThumbnails, the names the layouts and their overrides read since 6.x - and it
 * is what TagRenderer renders a layout with (renderer()).
 *
 * What a tag renders is the same on every platform, so it is said here. A platform says two
 * things, in a class of its own: where the layouts are and where the snippets are. On Joomla
 * that is View\ContentTagContext of the content plugin, with the overrides of the site
 * template in front of both; the WordPress plugin has one folder for each
 * (documentation_internal/concepts/content-plugin.md, "The view context of a tag").
 */
#[\AllowDynamicProperties]
abstract class TagContext implements ViewContextInterface
{
    use ViewContextTrait;

    /**
     * The container the layout "event" prints around the lists of a tag (image list, grid,
     * tiles, squares): the rules of the breakpoint editor of a tag are scoped to it, so the
     * columns of a tag never reach a list of a page or of a module beside it.
     */
    public const LIST_SCOPE = '.plg-eventgallery-list';

    /**
     * @param Main $config the configuration of the page with the values of the tag
     * @param array<string, mixed> $properties further properties the layouts read
     */
    final public function __construct(public Main $config, array $properties = [])
    {
        foreach ($properties as $name => $value) {
            $this->$name = $value;
        }
    }

    /**
     * What TagRenderer renders a layout with: a context of this platform per layout, with the
     * properties of the tag.
     *
     * @param Main $config the configuration the renderer of the tags was given
     *
     * @return \Closure(string, array<string, mixed>, array<string, mixed>): string
     */
    public static function renderer(Main $config): \Closure
    {
        return static fn (string $layout, array $properties, array $variables): string
            => (new static($config, $properties))->render($layout, $variables);
    }

    /**
     * Renders a layout with this context as $this and returns what it printed. A layout which
     * fails leaves no buffer open.
     *
     * @param string $layout event, image or locked
     * @param array<string, mixed> $variables of the layout: folder, files, file
     */
    public function render(string $layout, array $variables): string
    {
        ob_start();
        try {
            $this->includeLayout($this->layoutPath($layout), $variables);
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }

        return (string) ob_get_clean();
    }

    /**
     * The rules of the breakpoint editor for the lists a tag can show - the grid, the tiles
     * and the squares -, each as the snippet of its list hands it to the page while a tag is
     * rendered ($this->showBreakpoints(), Port\PageStylesInterface). They depend on the
     * options of the site alone and on no tag, so a platform which has to know its styles
     * before the first tag is rendered asks for them here: WordPress prints its styles in the
     * head, and a shortcode runs in the body. Joomla prints the rules where the list stands
     * and does not ask. The lists and their selectors are named a second time here;
     * TagContextTest holds them to what the snippets hand over.
     *
     * @return string[] CSS without a tag, one entry per list which has breakpoints
     */
    public static function breakpointRules(Main $config): array
    {
        $lists = [
            'div.eventgallery-event-gridlist' => $config->getEventGrid()->getBreakpointJSON(),
            'div.eventgallery-tiles-list' => $config->getEventTiles()->getBreakpointJSON(),
            'div.eventgallery-square-list' => $config->getEventSquare()->getBreakpointJSON(),
        ];

        $rules = [];
        foreach ($lists as $list => $json) {
            $css = CSSRenderer::rulesIn(self::LIST_SCOPE, $json, $list);
            if ($css !== '') {
                $rules[] = $css;
            }
        }

        return $rules;
    }

    /**
     * The file of a layout of the tags.
     *
     * @param string $layout event, image or locked
     */
    abstract protected function layoutPath(string $layout): string;

    /**
     * The include of a layout, with the variables the layouts know since 6.x and nothing else
     * of this class in its scope: $folder, the event; $files, the images the tag shows; $file,
     * the image of an image tag. A variable the tag does not have is null.
     *
     * @param array<string, mixed> $__variables
     */
    private function includeLayout(string $__layout, array $__variables): void
    {
        $folder = $__variables['folder'] ?? null;
        $files = $__variables['files'] ?? null;
        $file = $__variables['file'] ?? null;

        include $__layout;
    }
}
