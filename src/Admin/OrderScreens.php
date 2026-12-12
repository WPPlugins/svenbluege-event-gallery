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
use Svenbluege\Component\Eventgallery\Administrator\Library\Backend\ListPage;
use Svenbluege\Component\Eventgallery\Administrator\Library\Order\OrderListData;
use Svenbluege\Component\Eventgallery\Administrator\Library\Order\OrderListQuery;
use Svenbluege\Component\Eventgallery\Administrator\Library\Order\OrderPageData;
use Svenbluege\Component\Eventgallery\Administrator\Library\Order\OrderToolbars;
use Svenbluege\Component\Eventgallery\Site\Library\Common\GeoObjects;
use Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Download\FileResponse;
use Svenbluege\Component\Eventgallery\Site\Library\Download\OrderZip;
use Svenbluege\Component\Eventgallery\Site\Library\Exception\TranslatedException;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\OrderFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Form\Form;
use Svenbluege\Component\Eventgallery\Site\Library\Manager\EmailTemplateManager;
use Svenbluege\Component\Eventgallery\Site\Library\Order;
use Svenbluege\Component\Eventgallery\Site\Library\Order\OrderRecord;
use Svenbluege\Eventgallery\WordPress\Platform\WordPressOrderNotices;

defined('ABSPATH') || exit;

/**
 * What the view of the order list hands its template on WordPress - what View\Orders\HtmlView of
 * the component hands it on Joomla: the rows of the orders of a page (Order\OrderListData), the
 * search tools over admin/forms/filter_orders.xml, the pencil of the quick status change for who
 * may edit and the toolbar of the shared code (Order\OrderToolbars). The statement is shared code
 * (Order\OrderListQuery). The quick status change is a fragment of the routes of
 * Rest\OrderEditorRoute: editor() and saveFromTheEditor().
 *
 * The page of an order (form(), the screen `order`) is what View\Order\HtmlView hands its template
 * on Joomla: the form over admin/forms/order.xml, the page data of Order\OrderPageData and the
 * toolbar of Order\OrderToolbars::form(). Its save goes through the order service (save()), Resend
 * Order Mail and Download images (ZIP) are tasks of the screen (resendMail(), download()).
 * concepts/order-screens.md, "On WordPress".
 */
final class OrderScreens
{
    /** The record of an order in the records port. */
    public const RECORD = 'Order';

    /** What an id of an order is in an address and in the checked rows of the list. */
    public const ID = '[A-Za-z0-9]{1,50}';

    /** The fields of the form of the quick status change a save takes; the rest stays on the order page. */
    private const EDITOR_FIELDS = ['orderstatusid', 'paymentstatusid', 'shippingstatusid', 'backoffice_notes', 'version'];

    /** The fields a save of the order page takes: those of the quick status change and the language of the mails. */
    private const PAGE_FIELDS = ['orderstatusid', 'paymentstatusid', 'shippingstatusid', 'backoffice_notes', 'language', 'version'];

    /** Whether a text is an id of an order (ID). */
    public static function isId(mixed $id): bool
    {
        return \is_string($id) && (bool) preg_match('/^' . self::ID . '$/D', $id);
    }

    /**
     * The list: the orders of the page in the order of the list, with the search, the status
     * filters, the sort and the page size of the Screen Options.
     */
    public static function list(BackendView $view): void
    {
        $definition = OrderListQuery::definition();
        $state = ListRequest::current($definition);
        $db = Container::get(DatabaseInterface::class);

        $query = (new OrderListQuery($db))->query($state);
        $count = clone $query;
        $count->clear('select')->clear('order')->select('COUNT(*)');
        $page = new ListPage((int) $db->setQuery($count)->loadResult(), $state->start(), $state->limit());
        $query->setLimit($page->limit(), $page->start());
        $orders = array_map(static fn (object $row): Order => new Order($row), array_values((array) $db->setQuery($query)->loadObjectList()));

        $view->items = $orders;
        $view->rows = OrderListData::rows($orders);
        $view->state = null;
        $view->listState = $state;
        $view->listPage = $page;
        $view->filterForm = self::filterForm();
        // the pencil of the quick status change, whose routes ask core.edit
        $view->canEdit = Screens::may('core.edit');
        $view->setToolbar(OrderToolbars::list($view->offers('salesstatistics')));
    }

    /**
     * Delete of the checked orders, as the model of Joomla deletes them: the row through the
     * records port, then its image and service line items and its two addresses.
     *
     * @param string[] $ids
     *
     * @return array{0: string, 1: int}
     */
    public static function delete(string $action, array $ids): array
    {
        $db = Container::get(DatabaseInterface::class);
        $records = Container::records();
        $deleted = 0;
        foreach ($ids as $id) {
            $row = self::row($id);
            if ($row === null) {
                continue;
            }
            $records->delete(self::RECORD, $id);
            foreach (['#__eventgallery_imagelineitem', '#__eventgallery_servicelineitem'] as $table) {
                $db->setQuery($db->getQuery(true)
                    ->delete($db->quoteName($table))
                    ->where($db->quoteName('lineitemcontainerid') . ' = :id')
                    ->bind(':id', $id, ParameterType::STRING))
                    ->execute();
            }
            foreach (['billingaddressid', 'shippingaddressid'] as $address) {
                if ((int) $row->$address > 0) {
                    $records->delete('Staticaddress', (int) $row->$address);
                }
            }
            $deleted++;
        }

        return ['deleted', $deleted];
    }

    /**
     * The form of the quick status change of an order: the form engine over admin/forms/order.xml
     * with Joomla's form control `jform`, bound with the row - or with the posted fields of a save
     * which was refused, shown with the reason above it. Null for an order nobody has.
     *
     * @param array<string, mixed>|null    $posted   the fields of a refused save
     * @param array<string, string[]>      $messages type => sentences, above the form
     */
    public static function editor(string $id, ?array $posted = null, array $messages = []): ?string
    {
        $row = self::row($id);
        if ($row === null) {
            return null;
        }
        $form = WatermarkScreens::engineForm('order');
        $form->bind($posted ?? get_object_vars($row));
        $form->setValue('id', null, $id);

        $view = new BackendView('orders', 'order/edit_modal');
        $view->form = $form;
        $view->item = new Order($row);
        $view->messages = $messages;
        // the script sends the nonce of the REST API in the header the wrapper of the page names
        $view->tokenName = '';

        return $view->fragment();
    }

    /**
     * A save of the quick status change: the posted fields `jform` through the filters of the form,
     * the three statuses, the notes and the version, then the records port - inside the order
     * service, which refuses a version older than the row and sends the mails of Paid and Shipped.
     * The answer is the status cell of the row, read anew, with the messages of the save and the
     * notices the order service had for the admin; a refused value or a stale version answers the
     * form again with its sentence, and nothing is stored; so does a save the records port did not
     * store. Null only for an order nobody has.
     *
     * @param array<string, mixed> $posted the fields below `jform`
     */
    public static function saveFromTheEditor(string $id, array $posted): ?string
    {
        if (self::row($id) === null) {
            return null;
        }

        $form = WatermarkScreens::engineForm('order');
        $data = array_intersect_key($form->filter($posted), array_flip(self::EDITOR_FIELDS));
        if (!$form->validate($data)) {
            return self::editor($id, $posted, ['danger' => self::errors($form)]);
        }

        WordPressOrderNotices::taken();
        try {
            $stored = Container::records()->save(self::RECORD, ['id' => $id] + $data);
        } catch (TranslatedException $e) {
            // a version older than the row: somebody saved the order meanwhile
            return self::editor($id, $posted, ['danger' => [$e->getMessage()]]);
        }
        if ($stored === false) {
            return self::editor($id, $posted, ['danger' => [Notes::sentence('notstored')]]);
        }

        $messages = ['success' => [Notes::sentence('saved')]];
        foreach (WordPressOrderNotices::taken() as $notice) {
            $messages['warning'][] = $notice;
        }

        $view = new BackendView('orders', 'order/content_modal');
        $view->item = new Order((object) self::row($id));
        $view->messages = $messages;

        return $view->fragment();
    }

    /**
     * The page of an order: the form engine over admin/forms/order.xml with Joomla's form control
     * `jform`, bound with the row - or with the posted fields of a save which was refused, whose
     * older version shows the hint of the version conflict -, the page data and the toolbar. An id
     * nobody has leads back to the list with the note `notfound`.
     *
     * @param array<string, mixed>|null $posted the fields of a refused save
     * @param int|string|null           $id     the order; null: the id of the address
     */
    public static function form(BackendView $view, ?array $posted = null, int|string|null $id = null): void
    {
        $id = (string) ($id ?? Screens::idOfTheRequest(Screens::SCREENS['order']));
        $row = self::row($id);
        $order = $row !== null ? OrderFactory::getInstance()->getOrderById($id) : null;
        if ($order === null) {
            Screens::redirect(Notes::address('orders', 'notfound'));
        }

        $form = WatermarkScreens::engineForm('order');
        $form->bind($posted ?? get_object_vars($row));
        $form->setValue('id', null, $id);

        $view->form = $form;
        $view->item = $order;
        $view->state = null;
        $view->page = OrderPageData::of($order, (string) $form->getValue('version'), [GeoObjects::class, 'getCountryName']);
        $view->setToolbar(OrderToolbars::form((string) $order->getDocumentNumber()));
    }

    /**
     * Apply and Save of the order page, in place of the generic save of a form: the posted fields
     * `jform` through the filters and the rules of the form, the three statuses, the notes, the
     * language and the version, then the records port - inside the order service, which refuses a
     * version older than the row and sends the mails of Paid and Shipped. A refused value, a stale
     * version and a save the port did not store answer the POST with the page, the posted values and
     * the sentence; nothing is stored. A stored save leads with a 303 to the page (Apply) or the list
     * (Save) with the note `saved` - or, when the order service has notices for the admin (a mail
     * which could not be sent), answers with that page and the notices as warnings: a word of the
     * address cannot carry them.
     */
    public static function save(string $action, int|string $id): void
    {
        $id = (string) $id;
        if (self::row($id) === null) {
            Screens::redirect(Notes::address('orders', 'notfound'));
        }

        $form = WatermarkScreens::engineForm('order');
        $posted = FormTasks::posted();
        $data = array_intersect_key($form->filter($posted), array_flip(self::PAGE_FIELDS));
        if (!$form->validate($data)) {
            FormTasks::refused('order', $posted, $id, self::errors($form));

            return;
        }

        WordPressOrderNotices::taken();
        try {
            $stored = Container::records()->save(self::RECORD, ['id' => $id] + $data);
        } catch (TranslatedException $e) {
            // a version older than the row: somebody saved the order meanwhile
            FormTasks::refused('order', $posted, $id, [$e->getMessage()]);

            return;
        }
        if ($stored === false) {
            FormTasks::refused('order', $posted, $id, [Notes::sentence('notstored')]);

            return;
        }

        $notices = WordPressOrderNotices::taken();
        if ($notices === []) {
            Screens::redirect($action === 'save' ? Notes::address('orders', 'saved') : FormTasks::form('order', $id, 'saved'));
        }
        $view = $action === 'save' ? Screens::prepare('orders', null) : Screens::prepare('order', null, $id);
        $view->notices = [['success', Notes::sentence('saved')]];
        foreach ($notices as $notice) {
            $view->notices[] = ['warning', $notice];
        }
        Screens::show($view);
    }

    /**
     * Resend Order Mail: the mail of a new order to the buyer and the managers again, as
     * OrderController::resendmail() sends it. The note `mailsent` or `mailfailed`; the reason of a
     * failed mail is in the order log, not in the address. `notfound` for an order nobody has.
     */
    public static function resendMail(int|string $id): string
    {
        $order = self::isId($id) ? OrderFactory::getInstance()->getOrderById($id) : null;
        if ($order === null) {
            return 'notfound';
        }
        // sendOrderMail() never throws: a mail which cannot go out comes back as its reason
        $sent = EmailTemplateManager::getInstance()->sendOrderMail('new_order', $order, (bool) Main::getInstance()->getCheckout()->doShowVat());

        return $sent === true ? 'mailsent' : 'mailfailed';
    }

    /**
     * Download images (ZIP): every file of the order as the buyer bought it, the digital and the
     * printed ones, under the names of the backend (OrderZip::entryNameOfTheBackend()), built in the
     * temporary folder and sent as `<number>.zip` through Download\FileResponse - in pieces of 64 KB,
     * private, no-store, nosniff -, then deleted; the end of the request. The path is the one the
     * ZIP was built at, never a word of the request. The task needs the nonce of the page and
     * core.edit (Admin\Screens, FormTasks::PERMISSIONS).
     */
    public static function download(int|string $id): never
    {
        $order = self::isId($id) ? OrderFactory::getInstance()->getOrderById($id) : null;
        if ($order === null) {
            Screens::redirect(Notes::address('orders', 'notfound'));
        }

        $path = OrderZip::build($order, false, OrderZip::entryNameOfTheBackend($order));
        try {
            $sent = FileResponse::getInstance()->send($path, $order->getDocumentNumber() . '.zip', 'application/octet-stream');
        } finally {
            Container::disk()->delete($path);
        }
        // a ZIP without a file (no image of the order could be read) is not sent; a download the
        // browser broke off has its headers out already
        if (!$sent && !headers_sent()) {
            wp_die(esc_html(Container::translator()->t('COM_EVENTGALLERY_ORDER_DOWNLOAD_FAILED')), '', ['response' => 500]);
        }
        exit;
    }

    /** @return string[] the sentences of a form which refused its data */
    private static function errors(Form $form): array
    {
        return array_values(array_map(static fn (\Throwable $error): string => (string) $error->getMessage(), $form->getErrors()));
    }

    /** The filter form of the list, without a form control. */
    private static function filterForm(): Form
    {
        $form = new Form('com_eventgallery.orders.filter');
        if (!$form->loadFile(\dirname(EVENTGALLERY_PLUGIN_FILE) . '/app/forms/admin/filter_orders.xml')) {
            throw new \RuntimeException('Event Gallery has no filter form of the order list.');
        }

        return $form;
    }

    /** The stored row of an order; null for an id nobody has. The id is a text, bound as one. */
    private static function row(string $id): ?object
    {
        if (!self::isId($id)) {
            return null;
        }
        $db = Container::get(DatabaseInterface::class);

        return $db->setQuery($db->getQuery(true)
            ->select('*')
            ->from($db->quoteName(OrderRecord::TABLES[self::RECORD]))
            ->where($db->quoteName(OrderRecord::KEY) . ' = :id')
            ->bind(':id', $id, ParameterType::STRING))
            ->loadObject() ?: null;
    }
}
