<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Page;

use Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main;

defined('ABSPATH') || exit;

/**
 * The placement a page is assembled for: where the site owner put the gallery the request
 * shows, and with which options. It is what "the active menu item" was for the views of
 * Joomla - on Joomla the menu item of the request with its parameters, on WordPress the page
 * which holds the block or the shortcode with its attributes (decisions D12 and D14 of the
 * maintainer) -, as a value which names no platform. The shell of a platform makes it and
 * hands it to a page assembler (EventsPage and its neighbours); an assembler never asks a
 * platform for "the page of the request" itself.
 *
 * What a page reads of it:
 *
 * - id(): what an internal address carries as `Itemid` - the page the addresses of the
 *   request stay on;
 * - view(): what the placement shows, `events`, `categories` or `event`
 *   (Port\PlacementsInterface says the same of the placements it finds);
 * - configuration(): the options of the site with the options of the placement on top. The
 *   options a menu item of Joomla has for every page - the title, the heading, the
 *   description, the keywords, the robots - are the getters of
 *   `configuration()->getMenuItem()` (Configuration\MenuItem); the options of a list or an
 *   event are the other parts of the configuration;
 * - query(): what the address of the placement itself says, where a page needs it - on
 *   Joomla the link of the menu item (`layout`, `catid`, `folder`), on WordPress the
 *   attributes of the block which are no options;
 * - isOwn() and hasPage(): the two corners of Joomla, see there.
 */
final class Placement
{
    /**
     * @param array<string, mixed> $query
     */
    private function __construct(
        private readonly int|string|null $id,
        private readonly string $view,
        private readonly Main $configuration,
        private readonly array $query,
        private readonly bool $own,
        private readonly bool $hasPage
    ) {
    }

    /**
     * @param int|string|null      $id            the id of the placement, null where the request has none
     * @param string               $view          what the placement shows: `events`, `categories`, `event`
     * @param Main                 $configuration the options of the site with those of the placement on
     *                                            top: `Main::getInstance($optionsOfThePlacement)`
     * @param array<string, mixed> $query         what the address of the placement says (`layout`, `catid`, `folder`)
     * @param bool                 $own           false when the page of the request shows something of
     *                                            another extension (see isOwn())
     * @param bool                 $hasPage       false when the request found no page of its own and
     *                                            another one stands in (see hasPage())
     */
    public static function of(int|string|null $id, string $view, Main $configuration, array $query = [], bool $own = true, bool $hasPage = true): self
    {
        return new self($id, $view, $configuration, $query, $own, $hasPage);
    }

    /** @return int|string|null what an internal address carries as `Itemid` */
    public function id(): int|string|null
    {
        return $this->id;
    }

    /**
     * What the placement shows. On Joomla this is the `view` of the link of the active menu
     * item whatever component it belongs to, as the views always read it; isOwn() says
     * whether it is a view of Event Gallery.
     */
    public function view(): string
    {
        return $this->view;
    }

    /** @return Main the options of the site with the options of the placement on top */
    public function configuration(): Main
    {
        return $this->configuration;
    }

    /**
     * What the address of the placement itself says.
     *
     * @param string $name `layout`, `catid`, `folder`
     */
    public function query(string $name, mixed $default = null): mixed
    {
        return $this->query[$name] ?? $default;
    }

    /**
     * Whether the placement is one of Event Gallery. On Joomla an event can be opened below
     * the menu item of an article or of the home page: the page has an id and options then,
     * and shows nothing of ours. On WordPress a placement is always a page with a block or a
     * shortcode of the plugin.
     */
    public function isOwn(): bool
    {
        return $this->own;
    }

    /**
     * Whether the placement shows a list of galleries - a list of events or a category tree
     * of Event Gallery on a page of the request: the page an event or an image leads back to.
     */
    public function isList(): bool
    {
        return $this->hasPage && $this->own && in_array($this->view, ['events', 'categories'], true);
    }

    /**
     * Whether the request runs on a page of its own. On Joomla a request without an active
     * menu item gets the id and the options of the home page, which stands in; such a page
     * keeps the heading of its options (no title replaces it) and has no way back. On
     * WordPress a page is always there.
     */
    public function hasPage(): bool
    {
        return $this->hasPage;
    }
}
