<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Form;

use Svenbluege\Component\Eventgallery\Site\Library\OrderStatus;

defined('ABSPATH') || exit;

/**
 * A filter of the order list (type orderstatusfilter, admin/forms/filter_orders.xml): a list with
 * the statuses of one kind (attribute statustype = order, payment or shipping; order for any
 * other) by their display names, after the options of the XML (the empty "- Select -"). The
 * Joomla field of the component is a shell over choices().
 */
final class OrderstatusfilterField extends ListField
{
    private const KINDS = [
        'order' => OrderStatus::TYPE_ORDER,
        'payment' => OrderStatus::TYPE_PAYMENT,
        'shipping' => OrderStatus::TYPE_SHIPPING,
    ];

    protected $type = 'orderstatusfilter';

    protected function options(): array
    {
        return array_merge(parent::options(), self::asOptions(self::choices((string) $this->element['statustype'])));
    }

    /**
     * @param string $statusType order, payment or shipping
     *
     * @return array<int, array{0: string, 1: string}> the value and the text of each option the
     *         list adds to the options of its XML
     */
    public static function choices(string $statusType): array
    {
        $choices = [];
        foreach (OrderstatustypesField::options(self::KINDS[$statusType] ?? OrderStatus::TYPE_ORDER) as $option) {
            $choices[] = [$option[0], $option[1]];
        }

        return $choices;
    }
}
