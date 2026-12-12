<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Port;

defined('ABSPATH') || exit;

/**
 * Who asks: a user of the site or a guest, as far as the application needs to know - who it
 * is, which groups it is in, and what it may do in the backend of Event Gallery.
 *
 * The visitor of a request comes from the identity port (IdentityInterface::current()). On
 * Joomla it wraps the user of Joomla (Platform\Joomla\JoomlaVisitor), on WordPress the user
 * of WordPress with its roles as groups.
 */
interface VisitorInterface
{
    /**
     * @return int the id of the user; 0 for a guest
     */
    public function id(): int;

    public function isGuest(): bool;

    /**
     * @return string the name the visitor goes by, as the account says it ('' for a guest): the
     *                checkout tells a member who he is signed in as. A text, never markup
     */
    public function name(): string;

    /**
     * @return string the name the visitor signs in with ('' for a guest)
     */
    public function username(): string;

    /**
     * @return array<int, int|string> the groups the visitor is a member of, as an event or an
     *         option names them (on Joomla the ids of the user groups). A guest is in the
     *         group of the guests where the platform has one
     */
    public function groups(): array;

    /**
     * @return array<int, int|string> groups() and the groups they inherit from
     */
    public function authorisedGroups(): array;

    /**
     * @return bool whether the visitor may manage Event Gallery (may('core.manage')): such a
     *              visitor sees the thumbnail of an image the rules hide from visitors
     */
    public function canManage(): bool;

    /**
     * Whether the visitor may do an action of the backend of Event Gallery.
     *
     * @param string $action the action as Joomla names it: core.manage, core.create, core.edit,
     *                       core.edit.state, core.delete, core.options or core.admin. Joomla asks
     *                       the permissions of the component; WordPress the capability of the
     *                       plugin for the action, and an action without one is refused
     *                       (architecture/platform-ports.md, "Identity, visitor and groups")
     */
    public function may(string $action): bool;

    /**
     * @return \DateTimeZone the time zone the visitor reads dates in: its own, or the one of the site
     */
    public function timezone(): \DateTimeZone;
}
