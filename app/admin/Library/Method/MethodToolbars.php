<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Administrator\Library\Method;

use Svenbluege\Component\Eventgallery\Administrator\Library\Backend\Toolbar;
use Svenbluege\Component\Eventgallery\Site\Library\Common\Quoted;

defined('ABSPATH') || exit;

/**
 * The toolbars of the lists and the forms of payment methods, shipping methods and surcharges, as
 * definitions the views hand to the platform (Backend\Toolbar). See
 * documentation_internal/concepts/method-screens.md, "The lists" and "The form".
 */
final class MethodToolbars
{
    /**
     * The question of Delete per list, as literal language keys, so that ToolbarDeleteConfirmTest
     * finds and checks them.
     */
    private const DELETE_CONFIRM = [
        'paymentmethods' => 'COM_EVENTGALLERY_PAYMENTMETHODS_DELETE_CONFIRM',
        'shippingmethods' => 'COM_EVENTGALLERY_SHIPPINGMETHODS_DELETE_CONFIRM',
        'surcharges' => 'COM_EVENTGALLERY_SURCHARGES_DELETE_CONFIRM',
    ];

    /**
     * A list: New; Actions with Edit, Publish and Unpublish for a user who may change the state
     * (the tasks refuse anybody else), and Delete with its question; Options. New and Edit only
     * where the platform has the form of a method. The default and the order are the star and the
     * arrows of a row.
     *
     * @param string $listName  paymentmethods, shippingmethods or surcharges
     * @param string $itemName  the form: paymentmethod, shippingmethod or surcharge
     * @param bool   $canChange the user may change the state (core.edit.state)
     * @param bool   $withForm  the platform has the form of a method
     */
    public static function list(string $listName, string $itemName, bool $canChange, bool $withForm): Toolbar
    {
        if (!isset(self::DELETE_CONFIRM[$listName])) {
            throw new \InvalidArgumentException('No list of methods: ' . json_encode($listName, Quoted::FLAGS));
        }

        $actions = $withForm ? [Toolbar::button('edit', $itemName . '.edit')] : [];
        if ($canChange) {
            $actions[] = Toolbar::button('publish', $listName . '.publish');
            $actions[] = Toolbar::button('unpublish', $listName . '.unpublish');
        }
        $actions[] = Toolbar::button('delete', $listName . '.delete', ['message' => self::DELETE_CONFIRM[$listName], 'listCheck' => true]);

        $toolbar = new Toolbar('COM_EVENTGALLERY_' . strtoupper($listName));
        if ($withForm) {
            $toolbar->add('new', $itemName . '.add');
        }

        return $toolbar->addActions($actions)->add('options');
    }

    /**
     * The titles of the forms, new and saved, as literal language keys.
     */
    private const TITLES = [
        'paymentmethod' => ['COM_EVENTGALLERY_PAYMENTMETHOD_TITLE_NEW', 'COM_EVENTGALLERY_PAYMENTMETHOD_TITLE_EDIT'],
        'shippingmethod' => ['COM_EVENTGALLERY_SHIPPINGMETHOD_TITLE_NEW', 'COM_EVENTGALLERY_SHIPPINGMETHOD_TITLE_EDIT'],
        'surcharge' => ['COM_EVENTGALLERY_SURCHARGE_TITLE_NEW', 'COM_EVENTGALLERY_SURCHARGE_TITLE_EDIT'],
    ];

    /**
     * A form: "Payment Method: PayPal" or "New Payment Method" (the guideline "Type: Name" of every
     * form); Save, Save & Close, Save as Copy for a saved method, Close - Close last, never at the
     * far right on its own.
     *
     * @param string $itemName paymentmethod, shippingmethod or surcharge
     * @param bool   $isNew    the method is not saved yet
     * @param string $name     the name of a saved method
     */
    public static function form(string $itemName, bool $isNew, string $name): Toolbar
    {
        if (!isset(self::TITLES[$itemName])) {
            throw new \InvalidArgumentException('No form of a method: ' . json_encode($itemName, Quoted::FLAGS));
        }

        $toolbar = $isNew
            ? new Toolbar(self::TITLES[$itemName][0])
            : new Toolbar(self::TITLES[$itemName][1], [$name]);

        $toolbar->add('apply', $itemName . '.apply')->add('save', $itemName . '.save');
        if (!$isNew) {
            $toolbar->add('save2copy', $itemName . '.save2copy');
        }

        return $toolbar->add('cancel', $itemName . '.cancel', ['label' => 'JTOOLBAR_CLOSE']);
    }
}
