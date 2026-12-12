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
 * The user groups of the platform, as far as an access decision needs them - which key means
 * "everybody", and which groups a member of a group belongs to with it -, and the list of the
 * groups a form offers to choose from (all()).
 *
 * An event and three options name the groups which may see something by their keys
 * (`usergroupids` of an event, comma separated; `eventgallery_default_usergroup`,
 * `download_original_images_usergroup`). A key is the platform's: on Joomla the id of a user
 * group, on WordPress the name of a role. Common\UserGroups compares them with the groups of
 * a visitor (VisitorInterface::groups()) and asks this port for the two things it cannot
 * know itself.
 *
 * The answers decide who sees an event. An adapter answers what is true and nothing else: a
 * group it does not know has no members, so it matches nobody.
 */
interface GroupsInterface
{
    /**
     * @return string the key of the group every visitor is in, a guest included: a list of
     *                groups which names it limits nothing. On Joomla the public user group
     */
    public function everybody(): string;

    /**
     * The groups a member of this group is a member of: the group itself and every group above
     * it, where the platform puts groups below each other - who is in a group is in the groups
     * above it. An event for one of them is open to a visitor of $group.
     *
     * @param int|string $group the key of a group, as a visitor names it
     *
     * @return array<int, int|string> keys of groups, to be compared as texts; the root first
     *         where there is an order. Empty for a group the platform does not know
     */
    public function withAncestors(int|string $group): array;

    /**
     * Every group of the site with its title, for a list to choose groups from (the event form,
     * the options, the user groups of the batch dialog of the event list) and for the badge
     * "Visible to" of the event list: on Joomla every user group, the Super Users included, in the
     * order of their tree, each with its depth in the tree; on WordPress the roles of the site,
     * all at the depth 0.
     *
     * @return array<int, array{id: int|string, title: string, level: int}> the key of the group,
     *         its title as the platform shows it, and its depth below the root (0 for the root)
     */
    public function all(): array;
}
