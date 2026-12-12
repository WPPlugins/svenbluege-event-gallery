<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Page;

defined('ABSPATH') || exit;

/**
 * The answer "print the page": a layout, the properties its templates read as `$this->name`,
 * and what the page tells the document.
 *
 * The properties are the contract with the templates and with the overrides of a site: a
 * property a template reads keeps its name and its meaning. What only one platform has - on
 * Joomla the pagination object `$this->pageNav` an old override reads, a model, a form of
 * Joomla - is no property of the answer: the shell of that platform sets it beside.
 */
class Render extends PageResult
{
    private Head $head;

    /**
     * @param string|null          $layout     the layout of the view (`default`, `grid`, `noaccess`);
     *                                         null leaves the layout the request asked for
     * @param array<string, mixed> $properties what the templates read, by the name they read it by
     * @param Head|null            $head       what the page tells the document; nothing without one
     */
    public function __construct(private readonly ?string $layout, private readonly array $properties, ?Head $head = null)
    {
        $this->head = $head ?? new Head();
    }

    public function status(): int
    {
        return 200;
    }

    public function layout(): ?string
    {
        return $this->layout;
    }

    /** @return array<string, mixed> */
    public function properties(): array
    {
        return $this->properties;
    }

    /** A property by its name; null when the page does not set it. */
    public function property(string $name): mixed
    {
        return $this->properties[$name] ?? null;
    }

    public function head(): Head
    {
        return $this->head;
    }
}
