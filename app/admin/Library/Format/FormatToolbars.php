<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Administrator\Library\Format;

use Svenbluege\Component\Eventgallery\Administrator\Library\Backend\Toolbar;

defined('ABSPATH') || exit;

/**
 * The toolbars of the format list and the format page, of the group list and the group page, and
 * of the set list and the set page, as definitions the views hand to the platform
 * (Backend\Toolbar). See
 * documentation_internal/concepts/format-screens.md, "The screens".
 */
final class FormatToolbars
{
    /**
     * The list: New; New Format Group, where the platform has the screen of a group - a format needs
     * a group, and a new group is the usual reason to go there; Actions with Edit, Publish and
     * Unpublish for a user who may change the state (the tasks refuse anybody else), and Delete
     * with its question; Options.
     *
     * @param bool $canChange  the user may change the state (core.edit.state)
     * @param bool $withGroups the platform has the screens of the format groups
     */
    public static function list(bool $canChange, bool $withGroups): Toolbar
    {
        $actions = [Toolbar::button('edit', 'imagetype.edit')];
        if ($canChange) {
            $actions[] = Toolbar::button('publish', 'imagetypes.publish');
            $actions[] = Toolbar::button('unpublish', 'imagetypes.unpublish');
        }
        $actions[] = Toolbar::button('delete', 'imagetypes.delete', ['message' => 'COM_EVENTGALLERY_IMAGETYPES_DELETE_CONFIRM', 'listCheck' => true]);

        $toolbar = (new Toolbar('COM_EVENTGALLERY_IMAGETYPES'))->add('new', 'imagetype.add');
        if ($withGroups) {
            $toolbar->add('link', '', [
                'name' => 'new-group',
                'icon' => 'plus',
                'label' => 'COM_EVENTGALLERY_IMAGETYPES_NEW_GROUP',
                'url' => 'index.php?option=com_eventgallery&task=imagetypegroup.add',
            ]);
        }

        return $toolbar->addActions($actions)->add('options');
    }

    /**
     * The page: "Format: Print 5x7 Premium" or "New Format" (the guideline "Type: Name" of every
     * form); Save, Save & Close, Save as Copy for a saved format, Close - Close last, never at the
     * far right on its own.
     *
     * @param bool   $isNew the format is not saved yet
     * @param string $name  the internal name of a saved format
     */
    public static function form(bool $isNew, string $name): Toolbar
    {
        $toolbar = $isNew
            ? new Toolbar('COM_EVENTGALLERY_IMAGETYPE_TITLE_NEW')
            : new Toolbar('COM_EVENTGALLERY_IMAGETYPE_TITLE_EDIT', [$name]);

        $toolbar->add('apply', 'imagetype.apply')->add('save', 'imagetype.save');
        if (!$isNew) {
            $toolbar->add('save2copy', 'imagetype.save2copy');
        }

        return $toolbar->add('cancel', 'imagetype.cancel', ['label' => 'JTOOLBAR_CLOSE']);
    }

    /**
     * The group list: New, Edit and Delete with its question - two actions on the selection, plain
     * buttons, no Actions menu -, Options. No Publish: a group has no published state.
     */
    public static function groupList(): Toolbar
    {
        return (new Toolbar('COM_EVENTGALLERY_IMAGETYPEGROUPS'))
            ->add('new', 'imagetypegroup.add')
            ->add('edit', 'imagetypegroup.edit', ['listCheck' => true])
            ->add('delete', 'imagetypegroups.delete', ['message' => 'COM_EVENTGALLERY_IMAGETYPEGROUPS_DELETE_CONFIRM', 'listCheck' => true])
            ->add('options');
    }

    /**
     * The group page: "Format Group: Prints" or "New Format Group"; Save, Save & Close, Save as
     * Copy for a saved group, Close - Close last.
     *
     * @param bool   $isNew the group is not saved yet
     * @param string $name  the internal name of a saved group
     */
    public static function groupForm(bool $isNew, string $name): Toolbar
    {
        $toolbar = $isNew
            ? new Toolbar('COM_EVENTGALLERY_IMAGETYPEGROUP_TITLE_NEW')
            : new Toolbar('COM_EVENTGALLERY_IMAGETYPEGROUP_TITLE_EDIT', [$name]);

        $toolbar->add('apply', 'imagetypegroup.apply')->add('save', 'imagetypegroup.save');
        if (!$isNew) {
            $toolbar->add('save2copy', 'imagetypegroup.save2copy');
        }

        return $toolbar->add('cancel', 'imagetypegroup.cancel', ['label' => 'JTOOLBAR_CLOSE']);
    }

    /**
     * The set list: New; Actions with Edit, Publish and Unpublish for a user who may change the
     * state (the tasks refuse anybody else), and Delete with its question; Options. The default and
     * the order are the star and the arrows of a row.
     *
     * @param bool $canChange the user may change the state (core.edit.state)
     */
    public static function setList(bool $canChange): Toolbar
    {
        $actions = [Toolbar::button('edit', 'imagetypeset.edit')];
        if ($canChange) {
            $actions[] = Toolbar::button('publish', 'imagetypesets.publish');
            $actions[] = Toolbar::button('unpublish', 'imagetypesets.unpublish');
        }
        $actions[] = Toolbar::button('delete', 'imagetypesets.delete', ['message' => 'COM_EVENTGALLERY_IMAGETYPESETS_DELETE_CONFIRM', 'listCheck' => true]);

        return (new Toolbar('COM_EVENTGALLERY_IMAGETYPESETS'))->add('new', 'imagetypeset.add')->addActions($actions)->add('options');
    }

    /**
     * The set page: "Format Set: Expensive Image Set" or "New Format Set"; Save, Save & Close, Save
     * as Copy for a saved set, Close - Close last.
     *
     * @param bool   $isNew the set is not saved yet
     * @param string $name  the name of a saved set
     */
    public static function setForm(bool $isNew, string $name): Toolbar
    {
        $toolbar = $isNew
            ? new Toolbar('COM_EVENTGALLERY_IMAGETYPESET_TITLE_NEW')
            : new Toolbar('COM_EVENTGALLERY_IMAGETYPESET_TITLE_EDIT', [$name]);

        $toolbar->add('apply', 'imagetypeset.apply')->add('save', 'imagetypeset.save');
        if (!$isNew) {
            $toolbar->add('save2copy', 'imagetypeset.save2copy');
        }

        return $toolbar->add('cancel', 'imagetypeset.cancel', ['label' => 'JTOOLBAR_CLOSE']);
    }
}
