<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Form;

use Svenbluege\Component\Eventgallery\Site\Library\Factory\OrderStatusFactory;
use Svenbluege\Component\Eventgallery\Site\Library\OrderStatus;

defined('ABSPATH') || exit;

/**
 * The status of an order of one kind (types orderstatustypes, paymentstatustypes and
 * shippingstatustypes, admin/forms/order.xml; the kind by the type of the XML): a select of the
 * statuses of the kind by their display names. Without a value the default status of the kind is
 * selected, and none when the kind has no status. The select is written as Joomla's
 * select.genericlist writes it (SelectMarkup), with the class form-select and required. The
 * Joomla fields of the component are shells over markup().
 */
final class OrderstatustypesField extends Field
{
    /** The kind of the statuses by the type of the field. */
    public const KINDS = [
        'orderstatustypes' => OrderStatus::TYPE_ORDER,
        'paymentstatustypes' => OrderStatus::TYPE_PAYMENT,
        'shippingstatustypes' => OrderStatus::TYPE_SHIPPING,
    ];

    protected $type = 'orderstatustypes';

    protected function setup(): void
    {
        $type = strtolower((string) $this->element['type']);
        $this->type = isset(self::KINDS[$type]) ? $type : 'orderstatustypes';
    }

    protected function control(): string
    {
        return self::markup($this->name, $this->id, $this->value, self::KINDS[$this->type], $this->required);
    }

    /**
     * @param mixed $value the id of the status; empty for the default status of the kind
     * @param int   $kind  OrderStatus::TYPE_ORDER, TYPE_PAYMENT or TYPE_SHIPPING
     */
    public static function markup(string $name, string $id, $value, int $kind, bool $required): string
    {
        $factory = OrderStatusFactory::getInstance();

        if ($value == null) {
            $default = $factory->getDefaultOrderStatus($kind);
            $value = $default instanceof OrderStatus ? $default->getId() : '';
        }

        return SelectMarkup::list($name, $id, 'class="form-select"' . ($required ? ' required' : ''), self::options($kind), is_scalar($value) ? (string) $value : '');
    }

    /**
     * The statuses of a kind as options of a select, in their order: the id and the display name.
     *
     * @return array<int, array{0: string, 1: string, disable: bool, class: string, onclick: string}>
     */
    public static function options(int $kind): array
    {
        $options = [];
        foreach (OrderStatusFactory::getInstance()->getOrderStatuses($kind) ?? [] as $status) {
            /** @var OrderStatus $status */
            $options[] = [(string) $status->getId(), (string) $status->getDisplayName(), 'disable' => false, 'class' => '', 'onclick' => ''];
        }

        return $options;
    }
}
