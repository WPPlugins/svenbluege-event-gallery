<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Common;

use Svenbluege\Component\Eventgallery\Site\Library\Container;

defined('ABSPATH') || exit;

/**
 * Whether the groups of a visitor are among the groups something is limited to: an event
 * (`usergroupids`), the default of the options, the originals of an event.
 *
 * A group is named by its key, which is the platform's - the id of a user group of Joomla, the
 * name of a role of WordPress. What this class cannot know about the groups of a platform it
 * asks the groups port (Port\GroupsInterface): which key means everybody, and which groups a
 * member of a group belongs to with it. It decides who sees an event, so every corner ends at
 * "no": a group nobody knows, a key which is no key, a stored value nobody can read match no
 * visitor. Only a list which names no group at all limits nothing.
 */
class UserGroups
{

    /**
     * Validates if at least one user group in userUserGroups is in $defaultUserGroups or $overrideUserGroups.
     * If $overrideUserGroups is provided, it will be used instead of $defaultUserGroups
     *
     * @param $defaultUserGroups
     * @param $overrideUserGroups
     * @param $userUserGroups
     * @return bool
     */
    static function validateWithOverride($defaultUserGroups, $overrideUserGroups, $userUserGroups) {

        // remove empty values
        if (is_array($overrideUserGroups)) {
            $overrideUserGroups = array_filter($overrideUserGroups);
        }

        if (empty($overrideUserGroups)) {
            return self::validate($defaultUserGroups, $userUserGroups);
        }

        return self::validate($overrideUserGroups, $userUserGroups);
    }

    /**
     * Checks if at least one group of $userUserGroups is in $allowedUserGroups, itself or through
     * a group above it. If $allowedUserGroups names no group, or the group of everybody, access
     * is granted anyway.
     *
     * @param $allowedUserGroups array keys of groups; empty values are no group
     * @param $userUserGroups array the groups of the visitor (VisitorInterface::groups())
     * @return bool
     */
    static function validate($allowedUserGroups, $userUserGroups) {

        // remove empty values
        if(is_array($allowedUserGroups)) {
            $allowedUserGroups = array_filter($allowedUserGroups);
        }

        if (empty($allowedUserGroups)) {
            return true;
        }

        // if the group of everybody is part of the allowed user groups
        if (self::includesEverybody($allowedUserGroups)) {
            return true;
        }

        $groups = Container::groups();

        foreach($userUserGroups as $userUserGroup) {

            // a group is named by a key; anything else names none and matches nothing
            if (!is_int($userUserGroup) && !is_string($userUserGroup)) {
                continue;
            }

            if (count(array_intersect($groups->withAncestors($userUserGroup), $allowedUserGroups))>0 ) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether a list of groups names the group every visitor is in, a guest too - on Joomla
     * the public user group. Such a list limits nothing.
     *
     * The key is the platform's (Port\GroupsInterface::everybody()). It is compared as PHP
     * compares it, not letter by letter, because that is how the public group of Joomla was
     * always found: a stored " 1" is the group 1. So on a platform whose keys are names, a
     * name which is a number of the same value is the same key.
     *
     * @param array $groups keys of groups
     */
    public static function includesEverybody(array $groups): bool
    {
        return in_array(Container::groups()->everybody(), $groups);
    }
}
