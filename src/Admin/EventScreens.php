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
use Svenbluege\Component\Eventgallery\Administrator\Library\Backend\ListFilterOptions;
use Svenbluege\Component\Eventgallery\Administrator\Library\Backend\ListPage;
use Svenbluege\Component\Eventgallery\Administrator\Library\Event\EventBatch;
use Svenbluege\Component\Eventgallery\Administrator\Library\Event\EventFolderRules;
use Svenbluege\Component\Eventgallery\Administrator\Library\Event\EventFormData;
use Svenbluege\Component\Eventgallery\Administrator\Library\Event\EventListData;
use Svenbluege\Component\Eventgallery\Administrator\Library\Event\EventListQuery;
use Svenbluege\Component\Eventgallery\Administrator\Library\Event\EventOrder;
use Svenbluege\Component\Eventgallery\Administrator\Library\Event\EventStates;
use Svenbluege\Component\Eventgallery\Administrator\Library\Event\EventToolbars;
use Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FolderFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\FlickrFolder;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\FolderRecord;
use Svenbluege\Component\Eventgallery\Site\Library\Form\FoldertypeField;
use Svenbluege\Component\Eventgallery\Site\Library\Form\Form;
use Svenbluege\Eventgallery\WordPress\Platform\Input;
use Svenbluege\Eventgallery\WordPress\Plugin;
use Svenbluege\Eventgallery\WordPress\Setup\Taxonomies;

defined('ABSPATH') || exit;

/**
 * The event list on WordPress: what View\Events\HtmlView of the component hands its template on
 * Joomla - the events of a page of the list with what each row shows, the state of the list, its
 * filter form, whether the user may change the state and reorder, the toolbar of the shared code
 * (Event\EventToolbars) -, and the tasks of the list, each over the shared code the Joomla models
 * are shells of (architecture/wordpress-backend.md, "The tasks"; concepts/event-screens.md):
 *
 * - `publish`, `unpublish`: the state through Event\EventStates::publish(), so the protection
 *   files of the folders follow;
 * - `orderup`, `orderdown`: one event one place, through Event\EventOrder with the records port.
 *   The direction of the list does not change the move: an arrow sends the task which moves the
 *   event to the next lower or higher number, and the order of the events is one;
 * - `delete`: each event through FolderRecord::delete() - the row, the rows of its images, the
 *   folders of its originals and thumbnails;
 * - `cartable`, `notcartable`: In the shop through Event\EventStates::putInTheShop();
 * - `batch`: the batch dialog (Event\EventBatch), posted as event.batch with the form of the list.
 *
 * Each hook answers the note of what it did and the number of events it names.
 */
final class EventScreens
{
    /**
     * The list: the page of the events by the state of the address (filters, sort, page) and the
     * page size of the Screen Option.
     */
    public static function list(BackendView $view): void
    {
        $definition = EventListQuery::definition();
        $state = ListRequest::current($definition);
        $db = Container::get(DatabaseInterface::class);

        $query = (new EventListQuery($db))->query($state);
        $count = clone $query;
        $count->clear('select')->clear('order')->select('COUNT(*)');
        $page = new ListPage((int) $db->setQuery($count)->loadResult(), $state->start(), $state->limit());
        $query->setLimit($page->limit(), $page->start());
        $items = array_values((array) $db->setQuery($query)->loadObjectList());

        $view->items = $items;
        $view->rows = (new EventListData($db))->rows($items, true);
        $view->state = null;
        $view->listState = $state;
        $view->listPage = $page;
        $view->filterForm = self::filterForm();
        $view->isFiltered = $state->isFiltered();
        // the toggles, the arrows and the state actions for who may change the state
        $view->canChange = Screens::may('core.edit.state');
        $view->canReorder = $view->canChange && !$view->isFiltered && $state->ordering() === 'f.ordering';
        $view->listAscending = $state->direction() === 'ASC';
        $view->listTotal = $page->total();
        $view->listStart = $page->start();
        $view->setToolbar(EventToolbars::list($view->canChange, Container::translator()->t('COM_EVENTGALLERY_HELP_URL') . '/manage-event'));
    }

    /**
     * Publish and Unpublish of the checked events.
     *
     * @param int[] $ids
     * @return array{0: string, 1: int} the note and the number of events
     */
    public static function publish(string $action, array $ids): array
    {
        return [$action . 'ed', \count(EventStates::publish($ids, $action === 'publish'))];
    }

    /**
     * An arrow: the first checked event one place, its position swapped with its neighbour's
     * and each stored through the records port.
     *
     * @param int[] $ids
     * @return array{0: string, 1: null}
     */
    public static function move(string $action, array $ids): array
    {
        $records = Container::records();
        (new EventOrder())->move($ids[0], $action, 'DESC', static function (int $id, int $ordering) use ($records): void {
            $records->save('Folder', ['id' => $id, 'ordering' => $ordering]);
        });

        return ['ordered', null];
    }

    /**
     * The drag handle: the first checked event to the position of the request, the events
     * numbered anew (Event\EventOrder::moveTo()); the list of WordPress shows the highest number
     * first.
     *
     * @param int[] $ids
     * @return array{0: string, 1: null}
     */
    public static function moveTo(string $action, array $ids): array
    {
        $position = filter_input(INPUT_POST, 'position', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($ids === [] || !\is_int($position)) {
            return ['noselection', null];
        }
        (new EventOrder())->moveTo($ids[0], $position, 'DESC');

        return ['ordered', null];
    }

    /**
     * Delete of the checked events with what goes with each.
     *
     * @param int[] $ids
     * @return array{0: string, 1: int}
     */
    public static function delete(string $action, array $ids): array
    {
        $deleted = 0;
        foreach (EventStates::existing($ids) as $id) {
            if (FolderRecord::delete($id)) {
                $deleted++;
            }
        }

        return ['deleted', $deleted];
    }

    /**
     * In the shop and out of it.
     *
     * @param int[] $ids
     * @return array{0: string, 1: int}
     */
    public static function cartable(string $action, array $ids): array
    {
        try {
            $events = EventStates::putInTheShop($ids, $action === 'cartable');
        } catch (\RuntimeException $refused) {
            return ['notstored', null];
        }

        return [$action, \count($events)];
    }

    /**
     * The batch dialog: the fields `batch[...]` of the list form as PHP received them (without
     * the slashes of WordPress), written to the checked events by the shared rules. A dialog which
     * chose nothing is the note `batchnothing`, and nothing changes.
     *
     * @param int[] $ids
     * @return array{0: string, 1: null}
     */
    public static function batch(string $action, array $ids): array
    {
        $fields = Input::texts(INPUT_POST, 'batch');
        $batch = new EventBatch(\is_array($fields) ? $fields : []);
        if (!$batch->choosesSomething()) {
            return ['batchnothing', null];
        }

        try {
            $batch->run($ids);
        } catch (\RuntimeException $refused) {
            return ['batchfailed', null];
        }

        return ['batched', null];
    }

    // ---- the form ---------------------------------------------------------------------------------

    /**
     * The fields of the state of an event, which only a user with core.edit.state stores: as
     * EventModel::STATE_FIELDS on Joomla.
     */
    public const STATE_FIELDS = ['published', 'cartable', 'publish_up', 'publish_down'];

    /**
     * The form: the engine over admin/forms/event.xml with Joomla's form control `jform`, bound with
     * the stored row - `attribs` and `metadata` as sets of values, the roles of `usergroupids`, the
     * tags of the event - or with the posted fields of a save which was refused; the glance, the
     * record lines and the hints of the shared code (Event\EventFormData); no card "Use on your
     * site" (menu items, articles and modules are Joomla's), and the toolbar of the shared code
     * with Images, the image list of the event. A user without core.edit.state sees the state
     * disabled, and the switches of a new event at No. An id nobody has leads back to the list with
     * the note `notfound`.
     *
     * @param array<string, mixed>|null $posted the fields of a refused save
     * @param int|null                  $id     the event; null: the id of the address
     */
    public static function form(BackendView $view, ?array $posted = null, ?int $id = null): void
    {
        $id = $id ?? Screens::idOfTheRequest();
        $row = $id > 0 ? self::row($id) : null;
        if ($id > 0 && $row === null) {
            Screens::redirect(Notes::address('events', 'notfound'));
        }

        $form = WatermarkScreens::engineForm('event');
        if (!Screens::may('core.edit.state')) {
            foreach (self::STATE_FIELDS as $field) {
                $form->setFieldAttribute($field, 'disabled', 'true');
                if ($form->getFieldAttribute($field, 'default') === '1') {
                    $form->setFieldAttribute($field, 'default', '0');
                }
            }
        }
        // a new event starts with now; a stored event without a date, or a refused save with an
        // empty one, shows no date: the registry takes a NULL as no value and would show the default
        if ($row !== null || $posted !== null) {
            $form->setFieldAttribute('date', 'default', '');
        }
        $form->bind($posted ?? ($row !== null ? self::valuesOf($row) : []));
        $form->setValue('id', null, $id);
        // the hints which depend on the site: no list of the methods yet, so no links
        $form->setFieldAttribute('cartable', 'description', EventFormData::cartableHint($view->offers('paymentmethods') && $view->offers('shippingmethods')));
        $form->setFieldAttribute('watermarkid', 'description', EventFormData::watermarkHint());
        if (!$view->offers('s3accounts')) {
            // the free plugin has local folders only: no image on Flickr, Google Photos or S3
            $form->setFieldAttribute('password', 'description', 'COM_EVENTGALLERY_EVENTS_PASSWORD_DESCRIPTION_LOCAL');
        } elseif (!class_exists(FlickrFolder::class)) {
            // the paid plugin without Flickr and Google Photos: local folders and S3
            $form->setFieldAttribute('password', 'description', 'COM_EVENTGALLERY_EVENTS_PASSWORD_DESCRIPTION_S3');
        }

        $folder = $row !== null ? FolderFactory::getInstance()->getCarriedFolderById($id) : null;
        $view->form = $form;
        $view->item = $row ?? (object) ['id' => 0, 'folder' => '', 'hits' => 0];
        $view->isNew = $id < 1;
        $view->state = null;
        $view->source = FoldertypeField::currentSource($form->getValue('foldertypeid'), FoldertypeField::sources());
        // the dialog of the Flickr albums, where the plugin has the Flickr accounts and the source offers one
        $view->flickrAlbums = null;
        if (class_exists(FlickrAccountScreens::class) && FoldertypeField::offersFlickrAlbums()) {
            $view->flickrAlbums = [
                'url' => $view->toolAddress('flickr', 'albums'),
                // the form of an account without its id: the dialog appends the id of the account it shows
                'accountUrl' => Screens::may('core.edit')
                    ? add_query_arg(['page' => Plugin::MENU_SLUG, 'task' => 'flickraccount.edit'], admin_url('admin.php')) . '&id='
                    : '',
            ];
        }
        $view->record = $row !== null ? EventFormData::record($row, self::userName((int) $row->userid)) : null;
        $view->glance = $row !== null && $folder !== null ? (new EventFormData())->glance($row, $folder) : null;
        $view->useOnSite = null;
        $view->formatSets = EventFormData::formatSets();
        $view->shopOff = !Main::getInstance()->getCart()->doUseCart();
        $view->optionsUrl = null;
        $view->compareUrl = '';
        // the words of the button of a password while the password is shown
        $view->hidePassword = Container::translator()->t('JHIDEPASSWORD');

        $view->setToolbar(EventToolbars::form(
            $view->isNew,
            $row !== null ? EventListData::title($folder, (string) $row->folder) : '',
            $id,
            (int) $view->source,
            $folder !== null && $folder->supportsFileUpload(),
            (int) ($row->hits ?? 0),
            $view->offers('files')
        ));
    }

    /**
     * The fields as the row of an event takes them, before the rules of the form are asked: the
     * folder cleaned (Event\EventFolderRules::clean(); the stored name is not), an empty folder said
     * in the words of its source by check() instead of the rule of the field, the roles as the
     * column `usergroupids` - only roles the site has -, and the tags out of the row, they are terms
     * (after()). An empty date is NULL. A new event of a user without core.edit.state starts
     * unpublished and out of the shop, as its disabled switches show it: the columns default to 1.
     *
     * @param array<string, mixed> $data the filtered fields
     * @param int                  $id   the event of the address
     *
     * @return array<string, mixed>
     */
    public static function before(array $data, int $id, string $action, Form $form): array
    {
        $record = $action === 'save2copy' ? 0 : $id;
        $data = EventFolderRules::clean($data, $record);
        if (EventFolderRules::emptyFolder($data) !== null) {
            $form->setFieldAttribute('folder', 'required', 'false');
        }

        $known = array_map('strval', array_column(Container::groups()->all(), 'id'));
        $groups = array_values(array_intersect(array_map('strval', (array) ($data['usergroups'] ?? [])), $known));
        $data['usergroupids'] = EventFolderRules::groupsColumn(['usergroups' => $groups]);
        unset($data['usergroups'], $data['tags']);
        // an empty date is no date: NULL, not the zero date which MySQL without strict mode writes
        if (\array_key_exists('date', $data) && (string) $data['date'] === '') {
            $data['date'] = null;
        }

        if ($record === 0 && !Screens::may('core.edit.state')) {
            $data['published'] = 0;
            $data['cartable'] = 0;
        }

        return $data;
    }

    /**
     * What the save refuses beside the rules of the form: the folder name, by the rules of the form
     * of Joomla in their order (Event\EventFolderRules::refusal()); a copy - a new event of the
     * posted fields - first needs a folder name no event holds, with the sentence of Joomla's
     * controller. The sentence is text: the view escapes it.
     *
     * @param array<string, mixed> $data the fields as before() left them
     *
     * @return string[]
     */
    public static function check(array $data, int $id, string $action): array
    {
        $refused = $action === 'save2copy' ? EventFolderRules::copyRefusal((string) ($data['folder'] ?? '')) : null;
        $refused ??= EventFolderRules::refusal($data, $action === 'save2copy' ? 0 : $id, false);

        return $refused === null ? [] : [$refused];
    }

    /**
     * What goes with the stored event: its tags - the terms of the tag taxonomy the form names by
     * their ids; an id which is no term is left out, and nothing else makes a term - and, for a saved
     * event whose folder name changed, the rename of its folder and of the rows of its images
     * (Event\EventFolderRules::rename()).
     *
     * @param array<string, mixed> $fields the fields as the form filtered them
     * @param object|null          $before the row before the save; null for a new event and a copy
     */
    public static function after(object $row, array $fields, ?object $before, string $action): void
    {
        $tags = array_values(array_unique(array_filter(array_map('intval', (array) ($fields['tags'] ?? [])), static fn (int $tag): bool => $tag > 0)));
        wp_set_object_terms((int) $row->id, $tags, Taxonomies::TAG, false);

        if ($before !== null && $action !== 'save2copy' && (int) $before->id === (int) $row->id) {
            EventFolderRules::rename($before, (string) $row->folder);
        }
        FolderFactory::clear();
    }

    /**
     * Reset Hits of the form: the counter of the event is 0 again, through the records port.
     *
     * @return string the note: `hitsreset`, or `notfound` for an id no event has
     */
    public static function resetHits(int $id): string
    {
        return Container::records()->save('Folder', ['id' => $id, 'hits' => 0]) === false ? 'notfound' : 'hitsreset';
    }

    /** The row of an event; null for an id no event has. */
    private static function row(int $id): ?object
    {
        $db = Container::get(DatabaseInterface::class);

        return $db->setQuery($db->getQuery(true)
            ->select('*')
            ->from($db->quoteName(FolderRecord::TABLE))
            ->where($db->quoteName(FolderRecord::KEY) . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER))
            ->loadObject() ?: null;
    }

    /**
     * The values of the form of a stored event: the row with its sets of values as arrays, its roles
     * as a list and its tags by their ids, as EventModel::getItem() and loadFormData() hand them on
     * Joomla.
     *
     * @return array<string, mixed>
     */
    private static function valuesOf(object $row): array
    {
        $values = get_object_vars($row);
        foreach (['attribs', 'metadata'] as $set) {
            $decoded = json_decode((string) ($row->$set ?? ''), true);
            $values[$set] = \is_array($decoded) ? $decoded : [];
        }
        $values['usergroups'] = (string) ($row->usergroupids ?? '') === '' ? [] : explode(',', (string) $row->usergroupids);
        $tags = wp_get_object_terms((int) $row->id, Taxonomies::TAG, ['fields' => 'ids']);
        $values['tags'] = \is_array($tags) ? array_map('strval', $tags) : [];

        return $values;
    }

    /** The name WordPress shows for a user; null for none or one who is gone. */
    private static function userName(int $userId): ?string
    {
        $user = $userId > 0 ? get_userdata($userId) : false;

        return $user instanceof \WP_User && (string) $user->display_name !== '' ? (string) $user->display_name : null;
    }

    /** The search tools of the list: the engine over forms/filter_events.xml, without a form control. */
    private static function filterForm(): Form
    {
        $form = new Form('com_eventgallery.events.filter');
        if (!$form->loadFile(\dirname(EVENTGALLERY_PLUGIN_FILE) . '/app/forms/admin/filter_events.xml')) {
            throw new \RuntimeException('Event Gallery has no filter form of the event list.');
        }
        // a plugin without the accounts of S3 and Flickr has nothing to filter by
        if (ListFilterOptions::current()->options('account') === []) {
            $form->removeField('account', 'filter');
        }

        return $form;
    }
}
