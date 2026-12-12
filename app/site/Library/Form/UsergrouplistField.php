<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Form;

use Svenbluege\Component\Eventgallery\Site\Library\Container;

defined('ABSPATH') || exit;

/**
 * Joomla's user groups (type usergrouplist): a list whose options are the groups of the site,
 * after the options of the XML, each by its key with its title behind "- " per level, as
 * Joomla's UsergrouplistField writes them. The groups are the platform's (GroupsInterface::all()):
 * the user groups of Joomla, the roles of WordPress. A value with commas is split into its
 * groups, as there. Leaving out the groups of super users (`checksuperusergroup`) is left out:
 * no form of ours names it.
 */
final class UsergrouplistField extends ListField
{
    protected $type = 'UserGroupList';

    protected function valueOf($value)
    {
        return is_string($value) && str_contains($value, ',') ? explode(',', $value) : $value;
    }

    protected function options(): array
    {
        $groups = [];
        foreach (Container::groups()->all() as $group) {
            $groups[] = [
                (string) $group['id'],
                str_repeat('- ', (int) $group['level']) . $group['title'],
                'disable' => false,
                'class' => '',
                'onclick' => '',
            ];
        }

        return array_merge(parent::options(), $groups);
    }
}
