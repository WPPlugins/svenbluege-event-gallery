<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Promotion\Condition;

defined('ABSPATH') || exit;

/**
 * Restricts a promotion to members of certain Joomla user groups, which makes
 * customer group specific discounts possible.
 */
class UserGroupCondition extends AbstractCondition
{
    const TYPE = 'customer.usergroup';

    /**
     * @param \Svenbluege\Component\Eventgallery\Site\Library\LineitemContainer $lineitemcontainer
     *
     * @return bool
     */
    public function matches($lineitemcontainer)
    {
        $groups = $this->toArray($this->get('usergroupid', $this->get('usergroupids')));

        if (count($groups) == 0) {
            return false;
        }

        // The cart is created for a session id for guests, so we have to look at
        // the current identity rather than at the owner of the cart.
        $user = \Svenbluege\Component\Eventgallery\Site\Library\Container::identity()->current();

        foreach ($user->authorisedGroups() as $groupid) {
            if (in_array((string)$groupid, $groups)) {
                return true;
            }
        }

        return false;
    }
}
