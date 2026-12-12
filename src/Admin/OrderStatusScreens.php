<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Admin;

use Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface;
use Svenbluege\Eventgallery\Vendor\Joomla\Database\ParameterType;
use Svenbluege\Component\Eventgallery\Administrator\Library\Order\OrderStatusScreenData;
use Svenbluege\Component\Eventgallery\Administrator\Library\Order\OrderStatusToolbars;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\OrderStatusFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Order\OrderStatusRecord;
use Svenbluege\Component\Eventgallery\Site\Library\OrderStatus;

defined('ABSPATH') || exit;

/**
 * What the views of the order status list and of the form of a status hand their templates on
 * WordPress - what View\Orderstatuses\HtmlView and View\Orderstatus\HtmlView of the component hand
 * them on Joomla: the statuses grouped by type, the form of a status with what it says of it, and
 * the toolbars as definitions of the shared code (Order\OrderStatusToolbars). The rules of the
 * record are shared code (Order\OrderStatusRecord), which the records port, the save of the form
 * (before(), copy()) and the tasks of the list ask. concepts/order-screens.md, "On WordPress".
 */
final class OrderStatusScreens
{
    /** The record of an order status in the records port. */
    public const RECORD = 'Orderstatus';

    /**
     * The list: every status in the order of the list - by type, then by position -, grouped by
     * type as the order screens show the types; the star and the arrows for who may change the
     * state.
     */
    public static function list(BackendView $view): void
    {
        $factory = OrderStatusFactory::getInstance();
        $items = [];
        foreach (array_keys(OrderStatusScreenData::GROUPS) as $type) {
            foreach ((array) $factory->getOrderStatuses($type) as $status) {
                if ($status instanceof OrderStatus) {
                    $items[] = $status;
                }
            }
        }

        $view->items = $items;
        $view->state = null;
        $view->groups = OrderStatusScreenData::groups($items);
        $view->canChange = Screens::may('core.edit.state');
        $view->setToolbar(OrderStatusToolbars::list());
    }

    /**
     * The form: the form engine over admin/forms/orderstatus.xml with Joomla's form control `jform`,
     * bound with the row - or with the posted fields of a save which was refused. A system status
     * shows its internal name and its type disabled with the hint why. The default posted from the
     * form leads back to it by the address of its form screen, which reads no return. An id nobody
     * has leads back to the list with the note `notfound`.
     *
     * @param array<string, mixed>|null $posted the fields of a refused save
     * @param int|null                  $id     the status; null: the id of the address
     */
    public static function form(BackendView $view, ?array $posted = null, ?int $id = null): void
    {
        $id = $id ?? Screens::idOfTheRequest();
        $status = $id > 0 ? OrderStatusFactory::getInstance()->getOrderStatusById($id) : null;
        if ($id > 0 && $status === null) {
            Screens::redirect(Notes::address('orderstatuses', 'notfound'));
        }

        $form = WatermarkScreens::engineForm('orderstatus');
        OrderStatusRecord::fixSystemFields($form, $id);
        $form->bind($posted ?? ($id > 0 ? (array) self::row($id) : []));
        $form->setValue('id', null, $id);

        $view->form = $form;
        $view->item = (object) ['id' => $id];
        $view->isNew = $id < 1;
        $view->state = null;
        $view->status = $status;
        $view->canChange = Screens::may('core.edit.state');
        foreach (OrderStatusScreenData::ofTheForm($status, $view->canChange) as $property => $value) {
            $view->$property = $value;
        }
        $view->returnToForm = '';

        $view->setToolbar(OrderStatusToolbars::form($view->isNew, OrderStatusScreenData::name($status)));
    }

    /**
     * The fields of a save as the record takes them: a system status keeps its internal name and
     * its type (OrderStatusRecord::keepSystemFields()) - the disabled fields are not posted. A copy
     * of a system status starts from them too.
     *
     * @param array<string, mixed> $data the filtered fields
     *
     * @return array<string, mixed>
     */
    public static function before(array $data, int $id): array
    {
        return OrderStatusRecord::keepSystemFields($data, $id);
    }

    /**
     * Save as Copy of a status: named "paid (2)", neither the default nor a system status and behind
     * the last status, by the rules of the record (OrderStatusRecord::copy()).
     *
     * @param array<string, mixed> $data the fields of the save
     *
     * @return array<string, mixed>
     */
    public static function copy(array $data, int $id): array
    {
        return OrderStatusRecord::copy($data, OrderStatusRecord::names());
    }

    /**
     * Delete of the checked statuses by the rule of the record (OrderStatusRecord::keptDelete()): a
     * system status is never deleted, a status which orders have is kept, the others go through the
     * records port. A delete which keeps nothing and deletes something answers as the other lists
     * do, with the note of the deleted rows. Else it answers the list with one warning per kept
     * status, as Joomla shows them, then the sentence of the deleted rows - or, when nothing went
     * and nothing was kept for its orders, "Nothing was deleted: ...".
     *
     * @param int[] $ids
     *
     * @return array{0: string, 1: int}|array{notices: array<int, array{0: string, 1: string}>}
     */
    public static function delete(string $action, array $ids): array
    {
        [$delete, $kept] = OrderStatusRecord::keptDelete($ids);

        $records = Container::records();
        foreach ($delete as $id) {
            $records->delete(self::RECORD, $id);
        }
        $deleted = \count($delete);

        if ($kept === [] && $deleted > 0) {
            return ['deleted', $deleted];
        }

        $notices = array_map(static fn (string $sentence): array => ['warning', $sentence], $kept);
        if ($deleted > 0) {
            $notices[] = ['success', Notes::sentence('deleted', $deleted)];
        } elseif ($kept === []) {
            $notices[] = ['error', Container::translator()->t(OrderStatusRecord::NOTHING)];
        }

        return ['notices' => $notices];
    }

    /**
     * The arrows: the first checked status one place up or down among the statuses of its type
     * (OrderStatusRecord::move()).
     *
     * @param int[] $ids
     *
     * @return array{0: string, 1: null}
     */
    public static function move(string $action, array $ids): array
    {
        OrderStatusRecord::move($ids[0], $action === 'orderup' ? -1 : 1);

        return ['ordered', null];
    }

    /** The stored row of a status, which the form is bound with. */
    private static function row(int $id): ?object
    {
        $db = Container::get(DatabaseInterface::class);

        return $db->setQuery($db->getQuery(true)
            ->select('*')
            ->from($db->quoteName(OrderStatusRecord::TABLE))
            ->where($db->quoteName(OrderStatusRecord::KEY) . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER))
            ->loadObject() ?: null;
    }
}
