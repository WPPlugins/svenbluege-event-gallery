<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Administrator\Library\Watermark;

use Svenbluege\Component\Eventgallery\Administrator\Library\Backend\Toolbar;

defined('ABSPATH') || exit;

/**
 * The toolbars of the two screens of the watermarks, as definitions the views hand to the
 * platform (Backend\Toolbar). See documentation_internal/concepts/watermarks.md.
 */
final class WatermarkToolbars
{
    /**
     * The list: New; Actions with Edit, Publish and Unpublish for a user who may change the state
     * (the tasks refuse anybody else), and Delete with its question; Clear Cache, because a
     * changed watermark shows only after the cache is cleared; Options.
     *
     * @param bool $canChange the user may change the state (core.edit.state)
     */
    public static function list(bool $canChange): Toolbar
    {
        $actions = [Toolbar::button('edit', 'watermark.edit')];
        if ($canChange) {
            $actions[] = Toolbar::button('publish', 'watermarks.publish');
            $actions[] = Toolbar::button('unpublish', 'watermarks.unpublish');
        }
        $actions[] = Toolbar::button('delete', 'watermarks.delete', ['message' => 'COM_EVENTGALLERY_WATERMARKS_DELETE_CONFIRM', 'listCheck' => true]);

        return (new Toolbar('COM_EVENTGALLERY_WATERMARKS'))
            ->add('new', 'watermark.add')
            ->addActions($actions)
            ->add('link', '', ['icon' => 'trash', 'label' => 'COM_EVENTGALLERY_SUBMENU_CLEAR_CACHE', 'url' => 'index.php?option=com_eventgallery&view=cache'])
            ->add('options');
    }

    /**
     * The form: "Watermark: Studio logo" or "New Watermark" (the guideline "Type: Name" of every
     * form); Save, Save & Close, Save as Copy for a saved watermark, Close - Close last, never at
     * the far right on its own.
     *
     * @param bool   $isNew the watermark is not saved yet
     * @param string $name  the name of a saved watermark
     */
    public static function form(bool $isNew, string $name): Toolbar
    {
        $toolbar = $isNew
            ? new Toolbar('COM_EVENTGALLERY_WATERMARK_TITLE_NEW')
            : new Toolbar('COM_EVENTGALLERY_WATERMARK_TITLE_EDIT', [$name]);

        $toolbar->add('apply', 'watermark.apply')->add('save', 'watermark.save');
        if (!$isNew) {
            $toolbar->add('save2copy', 'watermark.save2copy');
        }

        return $toolbar->add('cancel', 'watermark.cancel', ['label' => 'JTOOLBAR_CLOSE']);
    }
}
