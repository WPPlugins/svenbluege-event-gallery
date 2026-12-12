<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Admin;

use Svenbluege\Component\Eventgallery\Administrator\Library\File\FileScreenData;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Database\EntryRecord;
use Svenbluege\Component\Eventgallery\Site\Library\File\FileRecord;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\FolderRecord;
use Svenbluege\Component\Eventgallery\Site\Library\Format\FormatGroupRecord;
use Svenbluege\Component\Eventgallery\Site\Library\Format\FormatRecord;
use Svenbluege\Component\Eventgallery\Site\Library\Format\FormatSetRecord;
use Svenbluege\Component\Eventgallery\Site\Library\Mail\EmailTemplateRecord;
use Svenbluege\Component\Eventgallery\Site\Library\Methods\MethodRecord;
use Svenbluege\Component\Eventgallery\Site\Library\Order\OrderRecord;
use Svenbluege\Component\Eventgallery\Site\Library\Order\OrderStatusRecord;
use Svenbluege\Component\Eventgallery\Site\Library\Promotion\PromotionRecord;
use Svenbluege\Component\Eventgallery\Site\Library\Watermark\WatermarkRecord;
use Svenbluege\Eventgallery\WordPress\Frontend\Assets;
use Svenbluege\Eventgallery\WordPress\Platform\Input;
use Svenbluege\Eventgallery\WordPress\Plugin;
use Svenbluege\Eventgallery\WordPress\Setup\Capabilities;
use Svenbluege\Eventgallery\WordPress\Setup\Taxonomies;

defined('ABSPATH') || exit;

/**
 * The admin page of Event Gallery and the screens below it (architecture/wordpress-backend.md).
 *
 * **One admin page**, `admin.php?page=eventgallery`, the entry *Event Gallery* of the menu of the
 * dashboard (N4 of the WordPress edition). Without a view it shows the overview, the shared page of
 * the component (Admin\OverviewScreens); the screens hang below it by their view -
 * `view=systemcheck`, `view=events`, `view=event`, `view=watermarks`, `view=watermark`,
 * `view=imagetypes`, `view=imagetype`, `view=imagetypegroups`, `view=imagetypegroup`,
 * `view=imagetypesets`, `view=imagetypeset`, `view=orderstatuses`, `view=orderstatus`,
 * `view=paymentmethods`, `view=shippingmethods`, `view=surcharges`, `view=orders`, `view=order`,
 * `view=emailtemplates`, `view=emailtemplate`, `view=s3accounts`, `view=s3account`, `view=promotions`,
 * `view=promotion`, `view=messages`, `view=downloadlog`, `view=salesstatistics`, `view=gdpr` - and are
 * reached by their addresses
 * from the overview, as on Joomla, and the options by `view=options` (Admin\OptionsScreen). A view
 * the plugin has no screen for is the overview with the note `notfound`.
 *
 * **The dispatcher** runs on `load-<hook>`, before WordPress prints anything (N5); WordPress has
 * checked the capability of the menu (Setup\Capabilities::MANAGE) by then. A request with a task:
 *
 * - is a POST which carries the nonce of its screen (Platform\WordPressCsrf), by a user who may
 *   manage Event Gallery, for a task of that screen (opensTheTask()); else it is refused: a 303
 *   to the overview with the note `refused` - a task of a form posted from the form, and the
 *   default of a list posted from its form, to that form -, and nothing is changed. A GET with
 *   a task is refused the same way: a task changes something, and a link carries no nonce;
 * - a form runs the tasks of its own controller and `default`, `undefault` of its list: the small
 *   form "Make this the default" of a form page posts to the address of the form screen with the
 *   nonce of that page (fromItsForm()), and leads back to the form;
 * - but for the two which only lead to a form, `add` and `edit`: as a link they show the form,
 *   posted from the toolbar of a list they lead there with a 303;
 * - needs the action of the task, as a link too (mayRunTheTask()), as Joomla's controllers check
 *   it; a refused action is a 303 to the list with the sentence Joomla says. The address of a
 *   form without a task needs the action of its link: `edit` with an id, `add` without one;
 * - runs, and answers with a 303 to its screen with the note of what it did. A save which is
 *   refused answers the POST itself with the form (Admin\FormTasks), a task of a list whose hook
 *   answers notices with the list (Admin\ListTasks), a task of a page whose hook answers null
 *   with the page it showed (show(): the export of the page GDPR with an entry which is no address).
 *
 * A page runs no task but those its entry names - the sales statistics (Admin\SalesstatisticsScreens)
 * none -: the overview runs the two clean-ups of its
 * statistics (`eventgallery.removeoldfiles`, `eventgallery.removeoldcarts`) and `eventgallery.createpages`
 * (the card "Shop pages", Admin\OverviewScreens), by the same rules, for who may manage Event Gallery.
 * `createpages` also needs `core.options` and answers `nooptions` without it. The page GDPR runs
 * `gdpr.export` (Admin\GdprScreens), which needs `core.options` too and answers `gdprnotpermitted`.
 * The licence page of the paid plugin runs `licence.save` (Admin\LicenceScreens), which needs
 * `core.options` too and answers `nooptions`.
 *
 * No session: a form opens by its id and the permission, a note is a word in the address
 * (Admin\Notes), the search, the filters, the sort and the page of a list are words of the
 * address and its page size a Screen Option (Admin\ListRequest).
 *
 * **The screens** are entries of SCREENS (screens()): the record, its table and templates, the form of a form
 * screen, and what the view hands the template (Admin\WatermarkScreens, Admin\EventScreens,
 * Admin\FormatScreens, Admin\FormatGroupScreens, Admin\FormatSetScreens, Admin\OrderStatusScreens,
 * Admin\OrderScreens, Admin\MethodScreens for
 * the three lists of the payment methods, the shipping methods and the surcharges, whose tasks are
 * all generic, Admin\EmailTemplateScreens for the list of the email templates, whose tasks are
 * generic as well, and the form of a template, Admin\S3AccountScreens for the S3 accounts (where
 * the plugin has them: screens()),
 * Admin\PromotionScreens for the promotions, Admin\ImageReportScreens for the image reports,
 * Admin\DownloadlogScreens for the download log). The tasks of a list and
 * of a form are generic over the records port (Admin\ListTasks, Admin\FormTasks), but for a list
 * or a form which names the hooks of its tasks: the event list, the event form, the delete of the
 * format list and of the group list, and the delete and the arrows of the set list and the save of
 * the set form, the delete, the arrows and the save of the order statuses, the delete and the save
 * of the S3 accounts, the delete and the save of the promotions, the delete of the orders, Unpublish
 * image, Publish image and the delete of the image reports, Export and Clear Log of the download
 * log, which runs no generic task, and the save, Resend Order Mail and the ZIP of the page of an order, and the preview and Send test
 * mail of the form of an email template. A tool screen -
 * Sync Database, the Thumbnail Creator, Clear Cache, the upload -
 * has no record and no task of this page: its scripts ask the routes of the REST API (Admin\ToolScreens,
 * Admin\UploadScreen, Rest\AdminRoutes), and a task posted to it is refused. The options are a
 * screen of their own kind: no record, the tasks of Admin\OptionsScreen, and for who may change the
 * options (`core.options` or `core.admin`) - who may not gets the overview with the note `nooptions`,
 * for the screen and for its tasks.
 */
final class Screens
{
    /** The bundle of the screens below the media folder of the plugin: its script and its stylesheet. */
    public const BUNDLE = 'dist/backend-wordpress';

    /** The handle of the bundle in the enqueue API. */
    public const HANDLE = 'eventgallery-backend';

    /** The view which sends the preview of a saved watermark (Admin\Preview). */
    public const PREVIEW = 'watermarkpreview';

    /** The screen of the admin page without a view. */
    public const OVERVIEW = 'eventgallery';

    /**
     * The screens, by their view.
     *
     * - `kind`: `list`, `form`, `tool` (a screen whose scripts ask the routes of the tools; no
     *   record, no task of this page), `options` (the options of the component, Admin\OptionsScreen)
     *   or `page` - a page which shows and runs no task but those its `tasks` name (the overview,
     *   the system check);
     * - `record`: the record of the records port, `table` its table;
     * - `template`: the template below app/tmpl/admin;
     * - `form`: the form screen of a list, `list`: the list of a form screen, `xml`: the form;
     * - `prepare`: what the view hands the template, fn (BackendView, ...): void;
     * - `check`: what a save of a form refuses beside the rules of its form, fn (array $data,
     *   int $id, string $action): string[], the sentences; none for a form whose rules say
     *   everything; `formOf`, `stateFields`, `copy`, `before` and `after`: the other hooks of the
     *   save of a form (Admin\FormTasks); `preview`: the sample of the posted fields, fn (int $id): never -
     *   a form without it refuses the task `preview`;
     * - `default`: who makes a row the default, fn (?int): void, for a list with a default;
     * - `perPage`: true for a list whose page size the user chooses in the Screen Options
     *   (Admin\ListRequest);
     * - `textIds`: true for a list or a form whose records have ids of text, not whole numbers (the
     *   orders): the checked rows and the id of the address are read as text (Admin\ListTasks::checked(),
     *   idOfTheRequest());
     * - `tasks`: the hook of each task of a list whose records have rules of their own,
     *   fn (string $action, int[] $ids): array{0: string, 1: ?int} - the note and the number
     *   of rows -, or array{notices: array} - the notices the list is shown with
     *   (Admin\ListTasks); of a form, the tasks of its own, fn (int|string $id): string - the
     *   note (Reset Hits of the event form, Resend Order Mail) -, or never for a task which ends the
     *   request with a file (the ZIP of an order); of a page, the tasks it runs, fn (): array{0: string,
     *   1: ?int}|null - the note and the number of rows (the two clean-ups of the overview), or null
     *   after the task showed the page itself (show()); a task which sends a file ends the request;
     * - `formTasks`: the tasks of the controller of its form which a list runs itself, with its
     *   nonce: the batch dialog of the event list posts event.batch with the form of the list;
     * - `withoutSelection`: the tasks of a list which need no checked row (Number the images,
     *   Clear ordering and Reset Hits of the image list act on its event);
     * - `ownTasksOnly`: true for a list which runs only the tasks its `tasks` name, none of the
     *   generic ones (the download log has no state and no delete of one entry);
     * - `words`: the query words every address of the screen keeps, fn (int $id): array - the event
     *   of the image list (`folderid`), read from the request for the list and from the image for
     *   its form; the 303 of a task and of a refused task carry them.
     */
    public const SCREENS = [
        self::OVERVIEW => [
            'kind' => 'page',
            'template' => 'eventgallery/default',
            'prepare' => [OverviewScreens::class, 'overview'],
            // the clean-ups of the statistics, as Joomla's EventgalleryController names them, and the shop pages
            'tasks' => [
                'removeoldfiles' => [OverviewScreens::class, 'removeOldFiles'],
                'removeoldcarts' => [OverviewScreens::class, 'removeOldCarts'],
                'createpages' => [OverviewScreens::class, 'createPages'],
            ],
        ],
        OptionsScreen::SCREEN => [
            'kind' => 'options',
            'template' => 'options/default',
            'prepare' => [OptionsScreen::class, 'prepare'],
        ],
        'systemcheck' => [
            'kind' => 'page',
            'template' => 'systemcheck/default',
            'prepare' => [OverviewScreens::class, 'systemCheck'],
        ],
        'events' => [
            'kind' => 'list',
            'record' => 'Folder',
            'table' => FolderRecord::TABLE,
            'template' => 'events/default',
            'form' => 'event',
            'perPage' => true,
            'prepare' => [EventScreens::class, 'list'],
            'tasks' => [
                'publish' => [EventScreens::class, 'publish'],
                'unpublish' => [EventScreens::class, 'publish'],
                'orderup' => [EventScreens::class, 'move'],
                'orderdown' => [EventScreens::class, 'move'],
                'moveto' => [EventScreens::class, 'moveTo'],
                'delete' => [EventScreens::class, 'delete'],
                'cartable' => [EventScreens::class, 'cartable'],
                'notcartable' => [EventScreens::class, 'cartable'],
                'batch' => [EventScreens::class, 'batch'],
            ],
            'formTasks' => ['batch'],
        ],
        'event' => [
            'kind' => 'form',
            'record' => 'Folder',
            'table' => FolderRecord::TABLE,
            'template' => 'event/default',
            'list' => 'events',
            'xml' => 'event',
            'prepare' => [EventScreens::class, 'form'],
            'stateFields' => EventScreens::STATE_FIELDS,
            'before' => [EventScreens::class, 'before'],
            'check' => [EventScreens::class, 'check'],
            'after' => [EventScreens::class, 'after'],
            'tasks' => [
                'resethits' => [EventScreens::class, 'resetHits'],
            ],
        ],
        // the image list of the event of the address: view=files&folderid=<id>
        'files' => [
            'kind' => 'list',
            'record' => FileRecord::NAME,
            'table' => FileRecord::TABLE,
            'template' => 'files/default',
            'form' => 'file',
            'perPage' => true,
            'prepare' => [FileScreens::class, 'list'],
            'words' => [FileScreens::class, 'words'],
            'tasks' => [
                'publish' => [FileScreens::class, 'publish'],
                'unpublish' => [FileScreens::class, 'publish'],
                'ismainimage' => [FileScreens::class, 'flag'],
                'isnotmainimage' => [FileScreens::class, 'flag'],
                'ismainimageonly' => [FileScreens::class, 'flag'],
                'isnotmainimageonly' => [FileScreens::class, 'flag'],
                'orderup' => [FileScreens::class, 'move'],
                'orderdown' => [FileScreens::class, 'move'],
                'moveto' => [FileScreens::class, 'moveTo'],
                'sort' => [FileScreens::class, 'sort'],
                'clearordering' => [FileScreens::class, 'clearOrdering'],
                'delete' => [FileScreens::class, 'delete'],
                'deletethumbnails' => [FileScreens::class, 'deleteThumbnails'],
                'resethits' => [FileScreens::class, 'resetHits'],
            ],
            'withoutSelection' => FileScreens::WITHOUT_SELECTION,
        ],
        // the form of an image: task=file.edit&id=<id>; it leads back to the list of its event
        'file' => [
            'kind' => 'form',
            'record' => FileRecord::NAME,
            'table' => FileRecord::TABLE,
            'template' => 'file/default',
            'list' => 'files',
            'xml' => 'file',
            'prepare' => [FileScreens::class, 'form'],
            'words' => [FileScreens::class, 'wordsOfImage'],
            'stateFields' => FileScreenData::STATE_FIELDS,
            'before' => [FileScreens::class, 'before'],
            'check' => [FileScreens::class, 'check'],
        ],
        'watermarks' => [
            'kind' => 'list',
            'record' => 'Watermark',
            'table' => WatermarkRecord::TABLE,
            'template' => 'watermarks/default',
            'form' => 'watermark',
            'prepare' => [WatermarkScreens::class, 'list'],
            'default' => [WatermarkRecord::class, 'makeDefault'],
        ],
        'watermark' => [
            'kind' => 'form',
            'record' => 'Watermark',
            'table' => WatermarkRecord::TABLE,
            'template' => 'watermark/default',
            'list' => 'watermarks',
            'xml' => 'watermark',
            'prepare' => [WatermarkScreens::class, 'form'],
            'stateFields' => ['published', 'default'],
            'copy' => [WatermarkScreens::class, 'copy'],
            'check' => [WatermarkScreens::class, 'refusals'],
            'preview' => [WatermarkScreens::class, 'preview'],
        ],
        // the formats of the shop: the list in one block per group, the page of a format; a delete
        // takes the rows of the format in the sets with it
        'imagetypes' => [
            'kind' => 'list',
            'record' => FormatScreens::RECORD,
            'table' => FormatRecord::TABLE,
            'template' => 'imagetypes/default',
            'form' => 'imagetype',
            'prepare' => [FormatScreens::class, 'list'],
            'tasks' => [
                'delete' => [FormatScreens::class, 'delete'],
            ],
        ],
        'imagetype' => [
            'kind' => 'form',
            'record' => FormatScreens::RECORD,
            'table' => FormatRecord::TABLE,
            'template' => 'imagetype/default',
            'list' => 'imagetypes',
            'xml' => 'imagetype',
            'prepare' => [FormatScreens::class, 'form'],
            'stateFields' => ['published'],
            'copy' => [FormatScreens::class, 'copy'],
        ],
        // the format groups: the list by display name, the page of a group; a delete keeps a group
        // which has formats and answers the list with a warning per kept group
        'imagetypegroups' => [
            'kind' => 'list',
            'record' => FormatGroupScreens::RECORD,
            'table' => FormatGroupRecord::TABLE,
            'template' => 'imagetypegroups/default',
            'form' => 'imagetypegroup',
            'prepare' => [FormatGroupScreens::class, 'list'],
            'tasks' => [
                'delete' => [FormatGroupScreens::class, 'delete'],
            ],
        ],
        'imagetypegroup' => [
            'kind' => 'form',
            'record' => FormatGroupScreens::RECORD,
            'table' => FormatGroupRecord::TABLE,
            'template' => 'imagetypegroup/default',
            'list' => 'imagetypegroups',
            'xml' => 'imagetypegroup',
            'prepare' => [FormatGroupScreens::class, 'form'],
            'copy' => [FormatGroupScreens::class, 'copy'],
        ],
        // the format sets: the list with the default set first, the page of a set with the editor of
        // its formats; the default from the star of a row and from the page, the arrows among the
        // sets which are not the default, a delete which sends events and images back
        'imagetypesets' => [
            'kind' => 'list',
            'record' => FormatSetScreens::RECORD,
            'table' => FormatSetRecord::TABLE,
            'template' => 'imagetypesets/default',
            'form' => 'imagetypeset',
            'prepare' => [FormatSetScreens::class, 'list'],
            'default' => [FormatSetRecord::class, 'makeDefault'],
            'tasks' => [
                'delete' => [FormatSetScreens::class, 'delete'],
                'orderup' => [FormatSetScreens::class, 'move'],
                'orderdown' => [FormatSetScreens::class, 'move'],
            ],
        ],
        'imagetypeset' => [
            'kind' => 'form',
            'record' => FormatSetScreens::RECORD,
            'table' => FormatSetRecord::TABLE,
            'template' => 'imagetypeset/default',
            'list' => 'imagetypesets',
            'xml' => 'imagetypeset',
            'prepare' => [FormatSetScreens::class, 'form'],
            'stateFields' => ['published'],
            'copy' => [FormatSetScreens::class, 'copy'],
            'after' => [FormatSetScreens::class, 'after'],
        ],
        // the order statuses: the list grouped by type, the form of a status; the default from the
        // star of an order status and from the form, the arrows within a type, a delete which keeps
        // a system status and a status of orders. A system status keeps its name and type
        'orderstatuses' => [
            'kind' => 'list',
            'record' => OrderStatusScreens::RECORD,
            'table' => OrderStatusRecord::TABLE,
            'template' => 'orderstatuses/default',
            'form' => 'orderstatus',
            'prepare' => [OrderStatusScreens::class, 'list'],
            'default' => [OrderStatusRecord::class, 'makeDefault'],
            'tasks' => [
                'delete' => [OrderStatusScreens::class, 'delete'],
                'orderup' => [OrderStatusScreens::class, 'move'],
                'orderdown' => [OrderStatusScreens::class, 'move'],
            ],
        ],
        'orderstatus' => [
            'kind' => 'form',
            'record' => OrderStatusScreens::RECORD,
            'table' => OrderStatusRecord::TABLE,
            'template' => 'orderstatus/default',
            'list' => 'orderstatuses',
            'xml' => 'orderstatus',
            'prepare' => [OrderStatusScreens::class, 'form'],
            // a status has no published state, and its default is a task of the list
            'stateFields' => [],
            'before' => [OrderStatusScreens::class, 'before'],
            'copy' => [OrderStatusScreens::class, 'copy'],
        ],
        // the orders: the list with the quick status change (Rest\OrderEditorRoute); a delete
        // takes the line items and the addresses of an order with it. The page of an order:
        // task=order.edit&id=<id>, an id of text; its save goes through the order service, Resend
        // Order Mail and the ZIP are tasks of its own
        'orders' => [
            'kind' => 'list',
            'record' => OrderScreens::RECORD,
            'table' => OrderRecord::TABLES[OrderScreens::RECORD],
            'template' => 'orders/default',
            'perPage' => true,
            'textIds' => true,
            'prepare' => [OrderScreens::class, 'list'],
            'tasks' => [
                'delete' => [OrderScreens::class, 'delete'],
            ],
        ],
        'order' => [
            'kind' => 'form',
            'record' => OrderScreens::RECORD,
            'table' => OrderRecord::TABLES[OrderScreens::RECORD],
            'template' => 'order/default',
            'list' => 'orders',
            'xml' => 'order',
            'textIds' => true,
            'prepare' => [OrderScreens::class, 'form'],
            'stateFields' => [],
            'save' => [OrderScreens::class, 'save'],
            'tasks' => [
                'resendmail' => [OrderScreens::class, 'resendMail'],
                'download' => [OrderScreens::class, 'download'],
            ],
        ],
        // the email templates: "Which mail is sent" and the own templates grouped by mail; publish,
        // unpublish and the delete generic. The form of a template: the generic save with the
        // attachments of the Media Library and the text filter of the user (formOf), the preview
        // as JSON and Send test mail, which shows the form itself when the mail did not go out
        'emailtemplates' => [
            'kind' => 'list',
            'record' => EmailTemplateScreens::RECORD,
            'table' => EmailTemplateRecord::TABLE,
            'template' => 'emailtemplates/default',
            'form' => EmailTemplateScreens::FORM,
            'prepare' => [EmailTemplateScreens::class, 'list'],
        ],
        EmailTemplateScreens::FORM => [
            'kind' => 'form',
            'record' => EmailTemplateScreens::RECORD,
            'table' => EmailTemplateRecord::TABLE,
            'template' => 'emailtemplate/default',
            'list' => 'emailtemplates',
            'xml' => 'emailtemplate',
            'prepare' => [EmailTemplateScreens::class, 'form'],
            'formOf' => [EmailTemplateScreens::class, 'formOf'],
            'stateFields' => ['published'],
            'before' => [EmailTemplateScreens::class, 'before'],
            'copy' => [EmailTemplateScreens::class, 'copy'],
            'preview' => [EmailTemplateScreens::class, 'preview'],
            'tasks' => [
                'sendtestmail' => [EmailTemplateScreens::class, 'sendTestMail'],
            ],
        ],
        // the promotions: the list on one page, publish and unpublish generic, a delete which takes
        // the codes and the redemption log; the form of a promotion with its codes and the rows of
        // its rules, refused and stored by the rules of the record, a copy without codes
        'promotions' => [
            'kind' => 'list',
            'record' => PromotionScreens::RECORD,
            'table' => PromotionRecord::TABLE,
            'template' => 'promotions/default',
            'form' => 'promotion',
            'prepare' => [PromotionScreens::class, 'list'],
            'tasks' => [
                'delete' => [PromotionScreens::class, 'delete'],
            ],
        ],
        'promotion' => [
            'kind' => 'form',
            'record' => PromotionScreens::RECORD,
            'table' => PromotionRecord::TABLE,
            'template' => 'promotion/default',
            'list' => 'promotions',
            'xml' => 'promotion',
            'prepare' => [PromotionScreens::class, 'form'],
            'stateFields' => ['published'],
            'before' => [PromotionScreens::class, 'before'],
            'check' => [PromotionScreens::class, 'check'],
            'copy' => [PromotionScreens::class, 'copy'],
            'after' => [PromotionScreens::class, 'after'],
        ],
        // the image reports: the list with the page size of the Screen Options; Unpublish image and
        // Publish image change the image of a report and keep it, the delete removes reports only
        'messages' => [
            'kind' => 'list',
            'record' => ImageReportScreens::RECORD,
            'table' => EntryRecord::TABLES[ImageReportScreens::RECORD],
            'template' => 'messages/default',
            'perPage' => true,
            'prepare' => [ImageReportScreens::class, 'list'],
            'tasks' => [
                'unpublishimage' => [ImageReportScreens::class, 'publishImage'],
                'publishimage' => [ImageReportScreens::class, 'publishImage'],
                'delete' => [ImageReportScreens::class, 'delete'],
            ],
        ],
        // the download log: the list with the page size of the Screen Options; Export sends the
        // CSV of the posted filter, Clear Log empties the log. No generic task: the log has no
        // state and no delete of one entry
        'downloadlog' => [
            'kind' => 'list',
            'record' => DownloadlogScreens::RECORD,
            'table' => EntryRecord::TABLES[DownloadlogScreens::RECORD],
            'template' => 'downloadlog/default',
            'perPage' => true,
            'prepare' => [DownloadlogScreens::class, 'list'],
            'ownTasksOnly' => true,
            'withoutSelection' => DownloadlogScreens::TASKS,
            'tasks' => [
                'export' => [DownloadlogScreens::class, 'export'],
                'truncate' => [DownloadlogScreens::class, 'truncate'],
            ],
        ],
        // the sales statistics: a page which only reads and runs no task; the dialog of the sold
        // images asks its route of the REST API (Rest\SalesStatisticsRoute)
        'salesstatistics' => [
            'kind' => 'page',
            'template' => 'salesstatistics/default',
            'prepare' => [SalesstatisticsScreens::class, 'page'],
        ],
        // the lists of the methods in the order of checkout: the star of the payment and the
        // shipping methods, publish, the arrows and the delete generic; no star for surcharges -
        // the order decides. A form takes the fieldset of its provider into its save (formOf) and
        // stores the settings of the provider after it; a surcharge has no Default
        'paymentmethods' => [
            'kind' => 'list',
            'record' => 'Paymentmethod',
            'table' => MethodRecord::TABLES['Paymentmethod'],
            'template' => 'paymentmethods/default',
            'form' => 'paymentmethod',
            'prepare' => [MethodScreens::class, 'list'],
            'default' => [MethodScreens::class, 'paymentDefault'],
        ],
        'paymentmethod' => [
            'kind' => 'form',
            'record' => 'Paymentmethod',
            'table' => MethodRecord::TABLES['Paymentmethod'],
            'template' => 'paymentmethod/default',
            'list' => 'paymentmethods',
            'xml' => 'paymentmethod',
            'prepare' => [MethodScreens::class, 'form'],
            'formOf' => [MethodScreens::class, 'saveForm'],
            'stateFields' => ['published', 'default'],
            'before' => [MethodScreens::class, 'before'],
            'check' => [MethodScreens::class, 'check'],
            'reload' => [MethodScreens::class, 'reload'],
            'copy' => [MethodScreens::class, 'copy'],
            'after' => [MethodScreens::class, 'after'],
        ],
        'shippingmethods' => [
            'kind' => 'list',
            'record' => 'Shippingmethod',
            'table' => MethodRecord::TABLES['Shippingmethod'],
            'template' => 'shippingmethods/default',
            'form' => 'shippingmethod',
            'prepare' => [MethodScreens::class, 'list'],
            'default' => [MethodScreens::class, 'shippingDefault'],
        ],
        'shippingmethod' => [
            'kind' => 'form',
            'record' => 'Shippingmethod',
            'table' => MethodRecord::TABLES['Shippingmethod'],
            'template' => 'shippingmethod/default',
            'list' => 'shippingmethods',
            'xml' => 'shippingmethod',
            'prepare' => [MethodScreens::class, 'form'],
            'formOf' => [MethodScreens::class, 'saveForm'],
            'stateFields' => ['published', 'default'],
            'before' => [MethodScreens::class, 'before'],
            'check' => [MethodScreens::class, 'check'],
            'reload' => [MethodScreens::class, 'reload'],
            'copy' => [MethodScreens::class, 'copy'],
            'after' => [MethodScreens::class, 'after'],
        ],
        'surcharges' => [
            'kind' => 'list',
            'record' => 'Surcharge',
            'table' => MethodRecord::TABLES['Surcharge'],
            'template' => 'surcharges/default',
            'form' => 'surcharge',
            'prepare' => [MethodScreens::class, 'list'],
        ],
        'surcharge' => [
            'kind' => 'form',
            'record' => 'Surcharge',
            'table' => MethodRecord::TABLES['Surcharge'],
            'template' => 'surcharge/default',
            'list' => 'surcharges',
            'xml' => 'surcharge',
            'prepare' => [MethodScreens::class, 'form'],
            'formOf' => [MethodScreens::class, 'saveForm'],
            'stateFields' => ['published'],
            'before' => [MethodScreens::class, 'before'],
            'check' => [MethodScreens::class, 'check'],
            'reload' => [MethodScreens::class, 'reload'],
            'copy' => [MethodScreens::class, 'copy'],
            'after' => [MethodScreens::class, 'after'],
        ],
        'sync' => [
            'kind' => 'tool',
            'template' => 'sync/default',
            'prepare' => [ToolScreens::class, 'sync'],
        ],
        'thumbnailgenerator' => [
            'kind' => 'tool',
            'template' => 'thumbnailgenerator/default',
            'prepare' => [ToolScreens::class, 'thumbnails'],
        ],
        'cache' => [
            'kind' => 'tool',
            'template' => 'cache/default',
            'prepare' => [ToolScreens::class, 'cache'],
        ],
        // the export of the personal data of an address and where the data is deleted; the
        // export answers with the file, or with the page and the entry which is no address
        GdprScreens::SCREEN => [
            'kind' => 'page',
            'template' => 'gdpr/default',
            'prepare' => [GdprScreens::class, 'prepare'],
            'tasks' => [
                'export' => [GdprScreens::class, 'export'],
            ],
        ],
        // the upload of the event of the address: view=upload&folderid=<id>
        'upload' => [
            'kind' => 'tool',
            'template' => 'upload/default',
            'prepare' => [UploadScreen::class, 'prepare'],
        ],
    ];

    /** The entry *Events* of the menu: the address of the event list below the admin page. */
    public const EVENTS = 'admin.php?page=' . Plugin::MENU_SLUG . '&view=events';

    /** The entry *Orders* of the menu: the address of the order list below the admin page. */
    public const ORDERS = 'admin.php?page=' . Plugin::MENU_SLUG . '&view=orders';

    /** The entry *Promotions* of the menu: the address of the promotion list below the admin page. */
    public const PROMOTIONS = 'admin.php?page=' . Plugin::MENU_SLUG . '&view=promotions';

    /** The entry *Image Reports* of the menu: the address of the image reports below the admin page. */
    public const MESSAGES = 'admin.php?page=' . Plugin::MENU_SLUG . '&view=messages';

    /** The entry *Download Log* of the menu: the address of the download log below the admin page. */
    public const DOWNLOADLOG = 'admin.php?page=' . Plugin::MENU_SLUG . '&view=downloadlog';

    /** The tasks which only lead to a form: a link may call them. */
    private const SHOWING = ['add', 'edit'];

    /** The hook suffix of the admin page, as add_menu_page() gave it. */
    private static string $hook = '';

    /**
     * The screens of the plugin: SCREENS, and the S3 accounts and the licence page where the plugin
     * has them - units of the paid plugin, which the free zip leaves out (S3AccountScreens::SCREENS,
     * LicenceScreens::SCREENS, DesignScreens::SCREENS).
     *
     * @return array<string, array<string, mixed>>
     */
    public static function screens(): array
    {
        $screens = self::SCREENS;
        if (class_exists(S3AccountScreens::class)) {
            $screens += S3AccountScreens::SCREENS;
        }
        if (class_exists(FlickrAccountScreens::class)) {
            $screens += FlickrAccountScreens::SCREENS;
            // the dialog of the Flickr albums of the event form is in the script of the Flickr screens
            $screens['event']['script'] = FlickrAccountScreens::SCRIPT;
        }
        if (class_exists(LicenceScreens::class)) {
            $screens += LicenceScreens::SCREENS;
        }
        if (class_exists(DesignScreens::class)) {
            $screens += DesignScreens::SCREENS;
        }

        return $screens;
    }

    /** The view context of the screen the request shows, made on load-. */
    private static ?BackendView $view = null;

    public static function register(): void
    {
        add_action('admin_menu', [self::class, 'menu']);
        // WordPress stores the Screen Options before the menu and the load- of a page
        add_filter('set-screen-option', [ListRequest::class, 'saveOption'], 10, 3);
        // a term screen of our taxonomies is an entry of our menu
        add_filter('parent_file', [self::class, 'parentFile']);
        add_filter('submenu_file', [self::class, 'submenuFile']);
    }

    /**
     * The entry *Event Gallery* and its entries: *Overview*, the page without a view, *Events*,
     * the event list below the page, *Orders*, the order list below the page, *Promotions*, the
     * promotion list below the page, *Download Log*, the download log below the page, *Image
     * Reports*, the list of the reports below the page, *Categories* and *Tags*, the term screens of WordPress
     * for the taxonomies of the events (Setup\Taxonomies, N4), and *Options*, the options of the
     * component for who may change them. The overview leads to the other screens, the system
     * check among them. The dispatcher hangs on the load hook of the page;
     * WordPress checks the capabilities of a taxonomy on its term screen itself.
     */
    public static function menu(): void
    {
        $hook = add_menu_page(
            __('Event Gallery', 'svenbluege-event-gallery'),
            __('Event Gallery', 'svenbluege-event-gallery'),
            Capabilities::MANAGE,
            Plugin::MENU_SLUG,
            [self::class, 'render'],
            'dashicons-format-gallery',
            26
        );

        // the first entry of a menu repeats the name of the menu unless it is named
        add_submenu_page(
            Plugin::MENU_SLUG,
            __('Overview', 'svenbluege-event-gallery'),
            __('Overview', 'svenbluege-event-gallery'),
            Capabilities::MANAGE,
            Plugin::MENU_SLUG,
            [self::class, 'render']
        );

        // an entry without a function is a link to the address it names
        add_submenu_page(Plugin::MENU_SLUG, __('Events', 'svenbluege-event-gallery'), __('Events', 'svenbluege-event-gallery'), Capabilities::MANAGE, self::EVENTS);
        add_submenu_page(Plugin::MENU_SLUG, __('Orders', 'svenbluege-event-gallery'), __('Orders', 'svenbluege-event-gallery'), Capabilities::MANAGE, self::ORDERS);
        add_submenu_page(Plugin::MENU_SLUG, __('Promotions', 'svenbluege-event-gallery'), __('Promotions', 'svenbluege-event-gallery'), Capabilities::MANAGE, self::PROMOTIONS);
        add_submenu_page(Plugin::MENU_SLUG, __('Download Log', 'svenbluege-event-gallery'), __('Download Log', 'svenbluege-event-gallery'), Capabilities::MANAGE, self::DOWNLOADLOG);
        add_submenu_page(Plugin::MENU_SLUG, __('Image Reports', 'svenbluege-event-gallery'), __('Image Reports', 'svenbluege-event-gallery'), Capabilities::MANAGE, self::MESSAGES);
        add_submenu_page(Plugin::MENU_SLUG, __('Categories', 'svenbluege-event-gallery'), __('Categories', 'svenbluege-event-gallery'), Capabilities::MANAGE, self::termScreen(Taxonomies::CATEGORY));
        add_submenu_page(Plugin::MENU_SLUG, __('Tags', 'svenbluege-event-gallery'), __('Tags', 'svenbluege-event-gallery'), Capabilities::MANAGE, self::termScreen(Taxonomies::TAG));
        add_submenu_page(Plugin::MENU_SLUG, __('Options', 'svenbluege-event-gallery'), __('Options', 'svenbluege-event-gallery'), Capabilities::OPTIONS, OptionsScreen::address());

        if (\is_string($hook) && $hook !== '') {
            self::$hook = $hook;
            add_action('load-' . $hook, [self::class, 'load']);
            add_action('admin_enqueue_scripts', [self::class, 'enqueue']);
            add_filter('admin_title', [self::class, 'documentTitle'], 10, 2);
        }
    }

    /** The address of the term screen of a taxonomy, as our menu names it. */
    public static function termScreen(string $taxonomy): string
    {
        return 'edit-tags.php?taxonomy=' . $taxonomy;
    }

    /** The taxonomy of ours whose term screen (or the screen of one of its terms) the request shows; null for another screen. */
    private static function taxonomyOfTheScreen(): ?string
    {
        $screen = \function_exists('get_current_screen') ? get_current_screen() : null;
        if (!$screen instanceof \WP_Screen || !\in_array($screen->base, ['edit-tags', 'term'], true)) {
            return null;
        }

        return \in_array($screen->taxonomy, [Taxonomies::CATEGORY, Taxonomies::TAG], true) ? $screen->taxonomy : null;
    }

    /**
     * The menu a term screen of ours is in: Event Gallery. WordPress takes the posts for a
     * taxonomy whose object type is no post type.
     *
     * @param string|null $parentFile what WordPress chose
     */
    public static function parentFile($parentFile)
    {
        return self::taxonomyOfTheScreen() !== null ? Plugin::MENU_SLUG : $parentFile;
    }

    /**
     * The entry of our menu a term screen of ours is: Categories or Tags; on the screens of the
     * events (the list, the form, the images and the upload of an event) the entry Events; on the
     * order list, the page of an order and the sales statistics the entry Orders; on the promotion list and the form of a
     * promotion the entry Promotions; on the download log the entry Download Log; on the image
     * reports the entry Image Reports; on the options the entry Options.
     *
     * @param string|null $submenuFile what WordPress chose
     */
    public static function submenuFile($submenuFile)
    {
        $taxonomy = self::taxonomyOfTheScreen();
        if ($taxonomy !== null) {
            return self::termScreen($taxonomy);
        }

        if (self::$view !== null && self::$view->screen === OptionsScreen::SCREEN) {
            return OptionsScreen::address();
        }
        if (self::$view !== null && \in_array(self::$view->screen, ['orders', 'order', 'salesstatistics'], true)) {
            return self::ORDERS;
        }
        if (self::$view !== null && \in_array(self::$view->screen, ['promotions', 'promotion'], true)) {
            return self::PROMOTIONS;
        }
        if (self::$view !== null && self::$view->screen === 'messages') {
            return self::MESSAGES;
        }
        if (self::$view !== null && self::$view->screen === 'downloadlog') {
            return self::DOWNLOADLOG;
        }

        // the event list, the form of an event, its images and its upload are the entry Events,
        // not the overview of the page
        return self::$view !== null && \in_array(self::$view->screen, ['events', 'event', 'files', 'file', 'upload'], true) ? self::EVENTS : $submenuFile;
    }

    /**
     * The title of the document of a screen: the title of the screen in the place of the one of
     * the menu entry, which WordPress takes for every page of the plugin ("Overview").
     *
     * @param string $adminTitle the title WordPress made
     * @param string $title      the title of the page in it
     */
    public static function documentTitle(string $adminTitle, string $title = ''): string
    {
        $ours = self::$view?->title() ?? '';
        if ($ours === '' || $title === '') {
            return $adminTitle;
        }

        return str_replace($title, $ours, $adminTitle);
    }

    /**
     * The bundle of the screens on the admin page of Event Gallery and on no other page of the
     * dashboard: its script, its stylesheet (scoped below the wrapper of a screen), the Dashicons
     * its icons are drawn with, and the Media Library for the picker of a media field.
     *
     * @param string $hook the hook suffix of the page of the dashboard
     */
    public static function enqueue(string $hook): void
    {
        if ($hook !== self::$hook || self::$view === null) {
            return;
        }

        $script = self::BUNDLE . '.js';
        $style = self::BUNDLE . '.css';
        wp_enqueue_style(self::HANDLE, Assets::address($style), ['dashicons'], Assets::version($style));
        wp_enqueue_script(self::HANDLE, Assets::address($script), [], Assets::version($script), ['in_footer' => true]);
        // the script of a screen of the paid plugin (S3AccountScreens::SCRIPT), after the bundle
        $own = self::screens()[self::$view->screen]['script'] ?? null;
        if ($own !== null) {
            wp_enqueue_script(self::HANDLE . '-' . basename($own, '.js'), Assets::address($own), [self::HANDLE], Assets::version($own), ['in_footer' => true]);
        }
        wp_enqueue_media();
        // the text of an event is written in the editor of WordPress, one per language
        if (self::$view->screen === 'event') {
            wp_enqueue_editor();
        }
        // the body of an email template is code: the code editor of WordPress, whose settings the
        // host script reads; false (the user switched syntax highlighting off) keeps the text area.
        // No lint: HTMLHint and JSHint take the Smarty of a template ({$data->...}, =>) for errors.
        if (self::$view->screen === EmailTemplateScreens::FORM) {
            $settings = wp_enqueue_code_editor(['type' => 'text/html', 'codemirror' => ['lint' => false, 'gutters' => []]]);
            if ($settings !== false) {
                wp_add_inline_script(self::HANDLE, 'window.eventgalleryCodeEditor = ' . wp_json_encode($settings) . ';', 'before');
            }
        }
    }

    /** The hook suffix of the admin page: what admin_enqueue_scripts names it by. */
    public static function hook(): string
    {
        return self::$hook;
    }

    /**
     * The dispatcher: a task runs and ends the request with a 303, the preview of a saved
     * watermark ends it with the picture, a screen is prepared for render().
     */
    public static function load(): void
    {
        if (!self::may('core.manage')) {
            wp_die(esc_html__('Sorry, you are not allowed to access this page.', 'svenbluege-event-gallery'), '', ['response' => 403]);
        }

        $request = AdminRequest::current();
        if ($request->task !== '') {
            self::runTask($request);

            return;
        }
        if ($request->view === self::PREVIEW) {
            Preview::sendSaved();
        }
        // the sample page of the design editor, where the plugin has the page Design
        if (class_exists(DesignScreens::class) && $request->view === DesignScreens::SPECIMEN) {
            DesignScreens::sendSpecimen();
        }
        if ($request->view !== '' && isset(self::screens()[$request->view])) {
            $screen = self::screens()[$request->view];
            if ($screen['kind'] === 'options' && !OptionsScreen::may()) {
                self::redirect(Notes::address('', 'nooptions'));
            }
            if ($screen['kind'] === 'form') {
                // the address of a form opens it as its link does: for who may edit, or create
                self::mayRunTheTask($request->view, $screen, FormTasks::isNew(self::idOfTheRequest($screen)) ? 'add' : 'edit');
            }
            if ($screen['kind'] === 'list' && !empty($screen['perPage'])) {
                ListRequest::addScreenOption($request->view);
            }
            self::$view = self::prepare($request->view, null);

            return;
        }

        // the page without a view, and a view the plugin has no screen for: the overview
        self::$view = self::prepare(self::OVERVIEW, null);
        if ($request->view !== '') {
            self::$view->errors[] = Notes::sentence('notfound');
        }
    }

    /** Prints the screen of the request in its frame: the overview without a view. */
    public static function render(): void
    {
        if (!self::may('core.manage')) {
            return;
        }

        (self::$view ?? self::prepare(self::OVERVIEW, null))->render();
    }

    /**
     * The view context of a screen with what its view hands the template.
     *
     * @param string                    $screen a key of SCREENS
     * @param array<string, mixed>|null $posted the fields of a refused save, which the form shows again
     * @param int|string|null           $id     the record of a form (a text for a form with
     *                                          `textIds`); null: the id of the address
     */
    public static function prepare(string $screen, ?array $posted, int|string|null $id = null): BackendView
    {
        $entry = self::screens()[$screen];
        $view = new BackendView($screen, $entry['template']);
        \call_user_func($entry['prepare'], $view, $posted, $id);

        return $view;
    }

    /** Runs the task of the request, or refuses it, and ends the request with its answer. */
    private static function runTask(AdminRequest $request): void
    {
        $controller = $request->controller();
        $action = $request->action();
        // a task of a form which its list runs: the batch dialog posts event.batch with the list form
        $list = self::screens()[$request->view] ?? null;
        if ($list !== null && ($list['form'] ?? null) === $controller && \in_array($action, $list['formTasks'] ?? [], true)) {
            $controller = $request->view;
        }
        $screen = self::screens()[$controller] ?? null;
        // a page runs only the tasks it names; a tool screen has no task of this page: its scripts
        // ask the routes of the tools
        if ($screen === null || $screen['kind'] === 'tool' || ($screen['kind'] === 'page' && !isset($screen['tasks'][$action]))
            || !self::opensTheTask($request->view, $controller, $action)) {
            self::refuse();
        }

        // a link to a form: the form, without a change - for who may create or edit
        if ($screen['kind'] === 'form' && \in_array($action, self::SHOWING, true) && $request->method === 'GET') {
            self::mayRunTheTask($controller, $screen, $action);
            self::$view = self::prepare($controller, null, $action === 'add' ? (empty($screen['textIds']) ? 0 : '') : self::idOfTheRequest($screen));

            return;
        }

        // a link of a form which runs a task of a saved record (`links`: "Authorise on Flickr" and
        // the way back from Flickr): a GET with the nonce of the screen in the address, for who may
        // edit the record; refused as a POST without the nonce is
        if ($screen['kind'] === 'form' && \in_array($action, $screen['links'] ?? [], true) && $request->method === 'GET') {
            if (!Container::csrf()->check('get') || !self::may('core.manage')) {
                self::refuse($controller);
            }
            self::mayRunTheTask($controller, $screen, $action);
            FormTasks::run($controller, $screen, $action);

            return;
        }

        if ($request->method !== 'POST' || !Container::csrf()->check() || !self::may('core.manage')) {
            // a task of a form, from the form, and the default of a list from its form: back to
            // that form, so who was editing finds the record again
            $form = '';
            if ($screen['kind'] === 'form' && $request->screen() === $controller) {
                $form = $controller;
            } elseif (self::fromItsForm($request->view, $controller, $action)) {
                $form = $request->view;
            }
            self::refuse($form);
        }
        // a task of a page (the tasks of the overview, the export of GDPR): it needs core.manage,
        // as Joomla's controller asks it, and leads back to the page with its note - or answers
        // its POST with the page it showed (null)
        if ($screen['kind'] === 'page') {
            $answer = \call_user_func($screen['tasks'][$action]);
            if ($answer === null) {
                return;
            }
            [$note, $count] = $answer;
            self::redirect(Notes::address($controller, $note, $count));
        }
        // the options: for who may change them, as com_config asks it, with the tasks of their screen
        if ($screen['kind'] === 'options') {
            if (!OptionsScreen::may()) {
                self::redirect(Notes::address('', 'nooptions'));
            }
            OptionsScreen::run($action);

            return;
        }
        self::mayRunTheTask($controller, $screen, $action);

        if ($screen['kind'] === 'list') {
            // a 303, or the list with the notices of the task (a delete which keeps rows)
            ListTasks::run($controller, $screen, $action);

            return;
        }
        FormTasks::run($controller, $screen, $action);
    }

    /**
     * Refuses a task whose action the user may not do, as Joomla's controllers refuse it: a 303 to
     * the list with the sentence Joomla says (`noeditstate`, `nodelete`, `nocreate`, `noedit`,
     * `nosave`), and nothing changed. A task without an action of its own needs the page alone.
     *
     * @param string               $controller the screen of the task, a key of SCREENS
     * @param array<string, mixed> $screen     its entry
     */
    private static function mayRunTheTask(string $controller, array $screen, string $action): void
    {
        $permission = $screen['kind'] === 'list'
            ? (ListTasks::PERMISSIONS[$action] ?? null)
            : FormTasks::permissionOf($action, self::idOfTheRequest($screen));
        if ($permission === null || self::may($permission[0])) {
            return;
        }

        self::redirect(Notes::address($screen['kind'] === 'list' ? $controller : (string) $screen['list'], $permission[1], null, self::wordsOf($screen, self::idOfTheRequest($screen))));
    }

    /**
     * The query words every address of a screen keeps (`words` of its entry): the event of the
     * image list; none for a screen which names none.
     *
     * @param array<string, mixed> $entry the entry of the screen
     * @param int|string           $id    the record of a form; 0 for a list
     *
     * @return array<string, int|string>
     */
    public static function wordsOf(array $entry, int|string $id = 0): array
    {
        return isset($entry['words']) ? (array) \call_user_func($entry['words'], $id) : [];
    }

    /**
     * Whether the screen a request names by its view - whose nonce it carries - may run the task:
     * a task of its own controller, on a list the two tasks which lead to its form (`add`, `edit`
     * of the toolbar), and on a form the default of its list (fromItsForm()). A request without a
     * view names its screen by the controller. So the nonce of one screen opens no task of
     * another: the nonce of a form deletes no row of its list.
     */
    private static function opensTheTask(string $view, string $controller, string $action): bool
    {
        if ($view === '' || $view === $controller) {
            return true;
        }

        return ((self::screens()[$view]['form'] ?? null) === $controller && \in_array($action, self::SHOWING, true))
            || self::fromItsForm($view, $controller, $action);
    }

    /**
     * Whether a request runs the default of a list from the form of that list: the action on the
     * record which is not a save ("Make this the default"), posted to the address of the form
     * screen (`view=watermark&layout=edit&id=N`) with `task=<list>.default` and the nonce of the
     * form page. The task leads back to the form of the id of the address.
     *
     * @param string $view   the view of the request
     * @param string $list   the controller of the task
     * @param string $action the task without its controller
     */
    public static function fromItsForm(string $view, string $list, string $action): bool
    {
        $entry = self::screens()[$view] ?? [];

        return ($entry['kind'] ?? '') === 'form' && ($entry['list'] ?? null) === $list
            && isset(self::screens()[$list]['default']) && \in_array($action, ListTasks::FROM_THE_FORM, true);
    }

    /**
     * Whether the user of the request may do an action of the backend, as Joomla names it: the
     * identity port answers with the capability of the plugin (Setup\Capabilities).
     */
    public static function may(string $action): bool
    {
        return Container::identity()->current()->may($action);
    }

    /**
     * The screen render() prints: a refused save answers its POST with its form, a task of a list
     * whose hook answers notices with the list.
     */
    public static function show(BackendView $view): void
    {
        self::$view = $view;
    }

    /**
     * A task which is not taken: 303 to the overview with the note, and nothing changed - or, for
     * a task of a form posted from that form (an expired nonce), to the form of the record of the
     * address with the note. What was posted is not shown again: a refused request may be a forged
     * one, and its values are nobody's input.
     *
     * @param string $form the form screen to go back to; '' for the overview
     */
    public static function refuse(string $form = ''): never
    {
        self::redirect($form === '' ? Notes::address('', 'refused') : FormTasks::form($form, self::idOfTheRequest(self::screens()[$form] ?? []), 'refused'));
    }

    /** The 303 of a task, to an address of the dashboard, and the end of the request. */
    public static function redirect(string $url): never
    {
        wp_safe_redirect($url, 303, 'Event Gallery');
        exit;
    }

    /**
     * The id of the address of the request (`id=5`); 0 for none. For a screen whose records have ids
     * of text (`textIds` of its entry: an order) the text an id of an order is
     * (Admin\OrderScreens::ID), '' for none - never a number read from the start of a text.
     *
     * @param array<string, mixed> $entry the entry of the screen; none for an id which is a number
     */
    public static function idOfTheRequest(array $entry = []): int|string
    {
        if (!empty($entry['textIds'])) {
            $id = Input::text(INPUT_GET, 'id');

            return OrderScreens::isId($id) ? $id : '';
        }
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);

        return \is_int($id) ? $id : 0;
    }
}
