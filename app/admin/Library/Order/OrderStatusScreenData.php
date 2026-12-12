<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Administrator\Library\Order;

use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\OrderStatus;

defined('ABSPATH') || exit;

/**
 * What the order status list and the form of an order status show, on every platform: the
 * statuses grouped by type, and what the form says of its status. The views of Joomla and the
 * status screens of the WordPress plugin ask it. See
 * documentation_internal/concepts/order-screens.md.
 */
final class OrderStatusScreenData
{
    /** The groups of the list in the order the other order screens use: type => its heading. */
    public const GROUPS = [
        OrderStatus::TYPE_ORDER => 'COM_EVENTGALLERY_ORDERSTATUSES_GROUP_ORDER',
        OrderStatus::TYPE_PAYMENT => 'COM_EVENTGALLERY_ORDERSTATUSES_GROUP_PAYMENT',
        OrderStatus::TYPE_SHIPPING => 'COM_EVENTGALLERY_ORDERSTATUSES_GROUP_SHIPPING',
    ];

    /**
     * The statuses grouped by type, in the order of GROUPS; each group keeps the order of the list.
     *
     * @param iterable<OrderStatus> $statuses in the order of the list
     * @return array<int, OrderStatus[]> type => its statuses; a type without statuses is empty
     */
    public static function groups(iterable $statuses): array
    {
        $groups = array_fill_keys(array_keys(self::GROUPS), []);
        foreach ($statuses as $status) {
            $type = (int) $status->getType();
            if (isset($groups[$type])) {
                $groups[$type][] = $status;
            }
        }

        return $groups;
    }

    /** The display name of a status without tags; '' for none. */
    public static function displayName(?OrderStatus $status): string
    {
        return $status === null ? '' : trim(Container::textFilter()->withoutTags((string) $status->getDisplayName()));
    }

    /** The name of a status in the title of its form: the display name, else the internal name. */
    public static function name(?OrderStatus $status): string
    {
        $name = self::displayName($status);

        return $name !== '' || $status === null ? $name : (string) $status->getName();
    }

    /**
     * What the form says of its status: a system status, the default, whether "Make this the
     * default" is offered - an order status which is no system status and not the default, for a
     * user who may change the state (the task asks for core.edit.state) -, the colour of the dot
     * (OrderStatus::getMarkerColor()) and the display name of the preview.
     *
     * @param OrderStatus|null $status    the saved status; null for a new one
     * @param bool             $canChange the user may change the state
     * @return array{systemManaged: bool, isDefault: bool, canBecomeDefault: bool, color: string, statusName: string}
     */
    public static function ofTheForm(?OrderStatus $status, bool $canChange): array
    {
        $systemManaged = $status !== null && $status->isSystemManaged();
        $isDefault = $status !== null && $status->isDefault();

        return [
            'systemManaged' => $systemManaged,
            'isDefault' => $isDefault,
            'canBecomeDefault' => $status !== null && !$isDefault && !$systemManaged
                && (int) $status->getType() === OrderStatus::TYPE_ORDER && $canChange,
            'color' => $status !== null ? $status->getMarkerColor() : '',
            'statusName' => self::displayName($status),
        ];
    }
}
