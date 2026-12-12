<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Platform;

use Svenbluege\Component\Eventgallery\Site\Library\Port\GroupsInterface;

defined('ABSPATH') || exit;

/**
 * The user groups of WordPress as an access decision asks for them: the roles of the site, by
 * their names (administrator, editor, subscriber ...), as WordPressVisitor::groups() names the
 * groups of a visitor.
 *
 * A role inherits from no other role - an editor is no subscriber -, so a member of a role is
 * in that role and in nothing above it. An event which is limited to roles (`usergroupids`,
 * comma separated role names) is open to a visitor who has one of them.
 *
 * "Everybody" is the key 1, as on Joomla: the default of the options and the meaning of an
 * event which names it are the same on both platforms. A role with the name `1` would be
 * read as everybody.
 *
 * "Everybody who is signed in" is the key `registered` (decision D18 of the WordPress plan),
 * what Joomla sites use the group 2 for. It is no role and stands above none: it is a group
 * of the visitor (WordPressVisitor::groups()), so a user of a network who has no role on this
 * site is in it. This class only knows the key as a group which exists. A role which is
 * really named `registered` cannot be told from it: an event for it is open to everybody who
 * is signed in. shadowedRoles() names such roles, for the system check and the command.
 *
 * An event which names anything but a role of this site or one of the two keys - the group
 * ids of a table which was copied from Joomla, for one - is open to nobody.
 */
final class WordPressGroups implements GroupsInterface
{
    public const EVERYBODY = '1';

    /** The key of the group of every visitor who is signed in, whatever their roles. */
    public const REGISTERED = 'registered';

    public function everybody(): string
    {
        return self::EVERYBODY;
    }

    /**
     * A role is its own and only ancestor, and so is the group of everybody who is signed
     * in. A name which is no role of the site has no members: WordPress hands a user only the
     * roles which exist (WP_User::$roles), so this is asked for nothing else in a request,
     * and answered with nothing all the same.
     */
    public function withAncestors(int|string $group): array
    {
        $role = (string) $group;

        if ($role === self::REGISTERED) {
            return [self::REGISTERED];
        }

        return wp_roles()->is_role($role) ? [$role] : [];
    }

    /**
     * The roles of the site, in the order WordPress lists them, each by its name with its title
     * in the language of the request, all at the depth 0: a role is below no other role. The
     * group of everybody who is signed in is no role and is not listed: an event names it only
     * through the command (decision D18 of the WordPress plan).
     */
    public function all(): array
    {
        $groups = [];
        foreach (wp_roles()->get_names() as $role => $title) {
            $groups[] = ['id' => (string) $role, 'title' => translate_user_role((string) $title), 'level' => 0];
        }

        return $groups;
    }

    /**
     * The roles of the site whose name Event Gallery reads as one of its two keys, each with
     * the key it is read as: a role `registered` is everybody who is signed in, and a role
     * `1` - or a name which is a number of that value, as the key of everybody is compared
     * (Common\UserGroups::includesEverybody()) - is everybody. No event can be limited to
     * such a role.
     *
     * @return array<string, string> the name of a role => self::EVERYBODY or self::REGISTERED
     */
    public static function shadowedRoles(): array
    {
        $shadowed = [];
        foreach (array_keys(wp_roles()->roles) as $role) {
            $role = (string) $role;
            if ($role === self::REGISTERED) {
                $shadowed[$role] = self::REGISTERED;
            } elseif (\in_array(self::EVERYBODY, [$role])) {
                // compared as the shared code compares the key of everybody: loosely
                $shadowed[$role] = self::EVERYBODY;
            }
        }

        return $shadowed;
    }
}
