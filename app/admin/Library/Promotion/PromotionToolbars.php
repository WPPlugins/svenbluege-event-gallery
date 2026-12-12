<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Administrator\Library\Promotion;

use Svenbluege\Component\Eventgallery\Administrator\Library\Backend\Toolbar;

defined('ABSPATH') || exit;

/**
 * The toolbars of the promotion list and of the form of a promotion, as definitions the views hand
 * to the platform (Backend\Toolbar). See documentation_internal/concepts/promotions.md.
 */
final class PromotionToolbars
{
    /**
     * The list: New; Actions with Edit, Publish and Unpublish for a user who may change the state
     * (the tasks refuse anybody else), and Delete with its question; Options.
     *
     * @param bool $canChange the user may change the state (core.edit.state)
     */
    public static function list(bool $canChange): Toolbar
    {
        $actions = [Toolbar::button('edit', 'promotion.edit')];
        if ($canChange) {
            $actions[] = Toolbar::button('publish', 'promotions.publish');
            $actions[] = Toolbar::button('unpublish', 'promotions.unpublish');
        }
        $actions[] = Toolbar::button('delete', 'promotions.delete', ['message' => 'COM_EVENTGALLERY_PROMOTIONS_DELETE_CONFIRM', 'listCheck' => true]);

        return (new Toolbar('COM_EVENTGALLERY_PROMOTIONS', [], 'tag'))
            ->add('new', 'promotion.add')
            ->addActions($actions)
            ->add('options');
    }

    /**
     * The form: "Promotion: Summer sale" or "New Promotion"; Save, Save & Close, Save as Copy for a
     * saved promotion, Close - Close last.
     *
     * @param bool   $isNew the promotion is not saved yet
     * @param string $name  the name of a saved promotion
     */
    public static function form(bool $isNew, string $name): Toolbar
    {
        $toolbar = $isNew
            ? new Toolbar('COM_EVENTGALLERY_PROMOTION_TITLE_NEW', [], 'tag')
            : new Toolbar('COM_EVENTGALLERY_PROMOTION_TITLE_EDIT', [$name], 'tag');

        $toolbar->add('apply', 'promotion.apply')->add('save', 'promotion.save');
        if (!$isNew) {
            $toolbar->add('save2copy', 'promotion.save2copy');
        }

        return $toolbar->add('cancel', 'promotion.cancel', ['label' => 'JTOOLBAR_CLOSE']);
    }
}
