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
use Svenbluege\Component\Eventgallery\Administrator\Library\Event\EventListData;
use Svenbluege\Component\Eventgallery\Administrator\Library\File\FileListData;
use Svenbluege\Component\Eventgallery\Administrator\Library\File\FileListQuery;
use Svenbluege\Component\Eventgallery\Administrator\Library\File\FileOrdering;
use Svenbluege\Component\Eventgallery\Administrator\Library\File\FileScreenData;
use Svenbluege\Component\Eventgallery\Administrator\Library\File\FileStates;
use Svenbluege\Component\Eventgallery\Administrator\Library\File\FileToolbars;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FileFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FolderFactory;
use Svenbluege\Component\Eventgallery\Site\Library\File\File;
use Svenbluege\Component\Eventgallery\Site\Library\File\FileRecord;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\Folder;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\FolderRecord;
use Svenbluege\Component\Eventgallery\Site\Library\Form\Form;
use Svenbluege\Eventgallery\WordPress\Platform\Input;

defined('ABSPATH') || exit;

/**
 * The image list of an event on WordPress (`view=files&folderid=<id>`): what View\Files\HtmlView of
 * the component hands its template on Joomla - the header card, the rows, the state of the list,
 * the flags, the toolbar of the shared code (File\FileToolbars) -, and the tasks of the list, each
 * over the shared code the Joomla models are shells of (concepts/image-screens.md, "On WordPress"):
 *
 * - `publish`, `unpublish`: the column alone (File\FileStates::publish());
 * - `ismainimage`, `isnotmainimage`, `ismainimageonly`, `isnotmainimageonly`: the two flags through
 *   the records port, so `modified` follows (FileStates::flag());
 * - `orderup`, `orderdown`, `moveto`: the manual order of the event (File\FileOrdering), to the page
 *   which shows the image with the note `moved`;
 * - `sort` ("Number the images") and `clearordering`, tasks of the event without a checked row;
 * - `delete`: the rows through the records port, then the files of the rows which went;
 * - `deletethumbnails`, and `resethits` of the event (no checked row).
 *
 * A task acts on the images of the event of the list only: a checked id of another event is left
 * out. Each answers with the note of what it did, the number it names, the words it adds to the
 * address (the page of a moved image, the image a note names) and the row it leads back to; the
 * list keeps its words - the event, `folderid` - in every 303 (words()).
 *
 * The image form (`task=file.edit&id=<id>`, form()) saves through Admin\FormTasks with the hooks
 * before() and check() and leads back to the list of the event (wordsOfImage()). The inline
 * editor is a fragment of the routes of Rest\FileEditorRoute: editor() and saveFromTheEditor().
 */
final class FileScreens
{
    /** The tasks of the event which need no checked row: the entry of the screen names them. */
    public const WITHOUT_SELECTION = ['sort', 'clearordering', 'resethits'];

    /** The tasks of the flags: the column, the value, the note. */
    private const FLAGS = [
        'ismainimage' => ['ismainimage', true, 'mainimage'],
        'isnotmainimage' => ['ismainimage', false, 'notmainimage'],
        'ismainimageonly' => ['ismainimageonly', true, 'hidden'],
        'isnotmainimageonly' => ['ismainimageonly', false, 'shown'],
    ];

    /** The query word of the image a note names (the note `moved`). */
    public const FILE = 'eventgallery_file';

    // ---- the list -------------------------------------------------------------------------------

    /**
     * The list: the images of the event of the address by the state of the address (search,
     * filters, page) and the page size of the Screen Option, in the order of the event, as the
     * site shows them.
     */
    public static function list(BackendView $view): void
    {
        $folder = self::eventOfTheRequest();
        $state = ListRequest::current(FileListQuery::definition());
        $db = Container::get(DatabaseInterface::class);

        $query = (new FileListQuery($db))->query((string) $folder->getFolderName(), FileListData::folderOrder($folder), $state);
        $count = clone $query;
        $count->clear('select')->clear('order')->select('COUNT(*)');
        $page = new ListPage((int) $db->setQuery($count)->loadResult(), $state->start(), $state->limit());
        $query->setLimit($page->limit(), $page->start());
        $items = array_values((array) $db->setQuery($query)->loadObjectList());

        $view->items = $items;
        $view->rows = self::rows($items);
        $view->state = null;
        $view->listState = $state;
        $view->listPage = $page;
        $view->listAddress = self::listAddress((int) $folder->getId());
        $view->filterForm = self::filterForm();
        $view->isFiltered = $state->isFiltered();
        $view->canEdit = (bool) $folder->supportsImageDataEditing();
        $view->canEditInline = $view->canEdit && Screens::may('core.edit');
        $view->canChange = Screens::may('core.edit.state');
        $view->isManualOrder = FileOrdering::isManual($folder);
        $view->canReorder = $view->canChange && $view->isManualOrder && !$view->isFiltered;
        $view->needsNumbering = $view->isManualOrder && EventListData::needsNumbering(FileOrdering::of($db, $folder)->sequence());
        $view->withSelection = ($view->canEdit && $view->canChange) || $folder->supportsFileDeletion() || $folder->supportsThumbnailDeletion();
        $view->listTotal = $page->total();
        $view->listStart = $page->start();
        // the plugin carries no album of Flickr or Google Photos
        $view->freeHints = ['googlephotos' => false, 'flickr' => false];
        $view->summary = FileScreenData::summary($folder, $view->canEdit, FileListData::folderOrder($folder));
        $view->setToolbar(FileToolbars::list($folder, $view->canEdit, $view->canChange, Container::translator()->t('COM_EVENTGALLERY_HELP_URL') . '/manage-event#_manage_files'));
    }

    /**
     * The words every address of the list keeps: its event. Asked for the 303 of a task and of a
     * refusal (Admin\ListTasks, Screens::mayRunTheTask()).
     *
     * @return array<string, int>
     */
    public static function words(int $id = 0): array
    {
        $folderId = self::folderIdOfTheRequest();

        return $folderId > 0 ? ['folderid' => $folderId] : [];
    }

    /** The internal address of the image list of an event. */
    public static function listAddress(int $folderId): string
    {
        return 'index.php?option=com_eventgallery&view=files&folderid=' . $folderId;
    }

    // ---- the tasks ------------------------------------------------------------------------------

    /**
     * Publish and Unpublish of the checked images: the column alone.
     *
     * @param int[] $ids
     * @return array{0: string, 1: int, 2: array<string, int>, 3: string}
     */
    public static function publish(string $action, array $ids): array
    {
        $images = self::ofTheEvent($ids);
        $written = FileStates::publish($images, $action === 'publish');

        return [$action . 'ed', \count($written), [], self::anchor($images)];
    }

    /**
     * Make main image, Remove main image, Show in the image list, Hide from the image list: one
     * flag of the checked images through the records port.
     *
     * @param int[] $ids
     * @return array{0: string, 1: int, 2: array<string, int>, 3: string}
     */
    public static function flag(string $action, array $ids): array
    {
        [$column, $on, $note] = self::FLAGS[$action];
        $images = self::ofTheEvent($ids);
        $written = FileStates::flag($images, $column, $on);

        return [$note, \count($written), [], self::anchor($images)];
    }

    /**
     * An arrow: the first checked image one place up (orderup) or down (orderdown) in the list as
     * it is shown, across a page too; the first move numbers the images of the event. The 303
     * leads to the page which shows the image.
     *
     * @param int[] $ids
     * @return array{0: string, 1: int|null, 2: array<string, int>, 3: string}
     */
    public static function move(string $action, array $ids): array
    {
        $folder = self::eventOfTheRequest();
        $images = self::ofTheEvent($ids);
        if ($images === []) {
            return ['noselection', null, [], ''];
        }
        if (!FileOrdering::isManual($folder)) {
            return ['notmanual', null, [], self::anchor($images)];
        }

        $position = FileOrdering::of(Container::get(DatabaseInterface::class), $folder)->move($images[0], $action === 'orderup' ? -1 : 1);
        if ($position === null) {
            return ['', null, [], self::anchor($images)];
        }

        return self::moved($images[0], $position);
    }

    /**
     * The drop of a dragged image: the checked image to the posted position of the manual order.
     *
     * @param int[] $ids
     * @return array{0: string, 1: int|null, 2: array<string, int>, 3: string}
     */
    public static function moveTo(string $action, array $ids): array
    {
        $folder = self::eventOfTheRequest();
        $images = self::ofTheEvent($ids);
        $position = filter_input(INPUT_POST, 'position', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($images === [] || !\is_int($position)) {
            return ['noselection', null, [], ''];
        }
        $answer = self::moveImage($folder, $images[0], $position);
        if ($answer === null) {
            return ['notmanual', null, [], self::anchor($images)];
        }

        return $answer;
    }

    /**
     * Moves an image to a position of the manual order of its event, as FileModel::moveTo() does:
     * the place it has is no move.
     *
     * @return array{0: string, 1: int|null, 2: array<string, int>, 3: string}|null the answer of the
     *         task; null while the event is not in manual order
     */
    public static function moveImage(Folder $folder, int $id, int $position): ?array
    {
        if (!FileOrdering::isManual($folder)) {
            return null;
        }
        $ordering = FileOrdering::of(Container::get(DatabaseInterface::class), $folder);
        $before = $ordering->positionOf($id);
        if ($before === null) {
            return ['', null, [], ''];
        }
        if ($before === $position) {
            // the place it has: nothing to number, nothing to move - the page which shows it
            return ['', null, ['limitstart' => self::pageStartOf($before)], 'file-' . $id];
        }
        $after = $ordering->moveTo($id, $position);

        return $after === null ? ['', null, [], 'file-' . $id] : self::moved($id, $after);
    }

    /**
     * Number the images: by the file name or the date taken, ascending or descending; `ordering`
     * keeps the order shown and closes the gaps. Anything else is the file name.
     *
     * @param int[] $ids
     * @return array{0: string, 1: int}
     */
    public static function sort(string $action, array $ids): array
    {
        $folder = self::eventOfTheRequest();
        $attribute = Input::text(INPUT_POST, 'sortattribute');
        $attribute = \is_string($attribute) && \in_array($attribute, FileListData::SORT_ATTRIBUTES, true) ? $attribute : 'file';
        $direction = Input::text(INPUT_POST, 'sortdirection');
        $direction = \is_string($direction) && strtolower($direction) === 'desc' ? 'desc' : 'asc';

        $count = FileOrdering::of(Container::get(DatabaseInterface::class), $folder)->numberBy($attribute, $direction);
        $note = $attribute === 'ordering'
            ? 'numberedinorder'
            : 'numbered' . ($attribute === 'creation_date' ? 'date' : 'file') . $direction;

        return [$note, $count];
    }

    /**
     * Clear ordering: every image of the event 0 again.
     *
     * @param int[] $ids
     * @return array{0: string, 1: null}
     */
    public static function clearOrdering(string $action, array $ids): array
    {
        FileOrdering::of(Container::get(DatabaseInterface::class), self::eventOfTheRequest())->clear();

        return ['cleared', null];
    }

    /**
     * Delete images: the rows through the records port, then the original and the thumbnails of
     * the rows which went.
     *
     * @param int[] $ids
     * @return array{0: string, 1: int}
     */
    public static function delete(string $action, array $ids): array
    {
        $gone = FileStates::delete(self::ofTheEvent($ids));
        FileFactory::clear();

        return ['deleted', \count($gone)];
    }

    /**
     * Delete thumbnails of the checked images; they are made again when they are asked for.
     *
     * @param int[] $ids
     * @return array{0: string, 1: int, 2: array<string, int>, 3: string}
     */
    public static function deleteThumbnails(string $action, array $ids): array
    {
        $images = self::ofTheEvent($ids);

        return ['thumbnailsdeleted', \count(FileStates::deleteThumbnails($images)), [], self::anchor($images)];
    }

    /**
     * Reset Hits of the header card: the hits of every image of the event 0 again.
     *
     * @param int[] $ids
     * @return array{0: string, 1: null}
     */
    public static function resetHits(string $action, array $ids): array
    {
        FileStates::resetHits((string) self::eventOfTheRequest()->getFolderName());

        return ['fileshitsreset', null];
    }

    // ---- the image form ---------------------------------------------------------------------------

    /**
     * The image form (`task=file.edit&id=<id>`): the engine over admin/forms/file.xml, bound with the
     * row of the image or with the posted fields of a save which was refused - the date taken as the
     * calendar only when it converts without loss, the set of the event as `parentset`, the state
     * fields disabled for a user without core.edit.state -, the row, the event and the record lines,
     * and the toolbar of the shared code. An id nobody has, and an image of an event the plugin does
     * not carry, lead to the overview with the note `notfound`.
     *
     * @param array<string, mixed>|null $posted the fields of a refused save
     * @param int|null                  $id     the image; null: the id of the address
     */
    public static function form(BackendView $view, ?array $posted = null, ?int $id = null): void
    {
        $id = $id ?? Screens::idOfTheRequest();
        $image = $id > 0 ? self::image($id) : null;
        if ($image === null) {
            Screens::redirect(Notes::address('', 'notfound'));
        }
        [$row, $folder, $file] = $image;
        [$form] = self::boundForm($row, $folder, $posted, false);

        $view->form = $form;
        $view->item = $row;
        $view->state = null;
        $view->row = FileScreenData::row($id, $file, $row);
        $view->event = ['id' => (int) $folder->getId(), 'name' => EventListData::title($folder, (string) $folder->getFolderName())];
        $view->record = [
            'id' => $id,
            'created' => empty($row->created) ? null : (string) $row->created,
            'modified' => empty($row->modified) ? null : (string) $row->modified,
        ];
        // Close and Save & Close lead to the list of the event (the words of the screen)
        $view->returnPage = '';
        $view->setToolbar(FileToolbars::form((string) $row->file));
    }

    /**
     * The words of the list of an image: its event, for Close, Save & Close and a refusal of the form.
     *
     * @return array<string, int>
     */
    public static function wordsOfImage(int $id): array
    {
        $image = $id > 0 ? self::image($id) : null;

        return $image !== null ? ['folderid' => (int) $image[1]->getId()] : [];
    }

    /**
     * The fields as the row of an image takes them, before the rules of the form are asked: the date
     * taken of the calendar as digits (FileScreenData::creationDateForStorage()), no Position - it
     * is no column; the inline editor moves the image by it.
     *
     * @param array<string, mixed> $data the filtered fields
     *
     * @return array<string, mixed>
     */
    public static function before(array $data, int $id, string $action, Form $form): array
    {
        unset($data['position']);
        if (\array_key_exists('creation_date', $data)) {
            $data['creation_date'] = FileScreenData::creationDateForStorage(\is_scalar($data['creation_date']) ? (string) $data['creation_date'] : '');
        }

        return $data;
    }

    /**
     * What a save of the image form refuses beside the rules of its form: an image which is not
     * saved yet - an image comes with its file, by an upload or the sync - and a copy, which would
     * need a file of its own.
     *
     * @param array<string, mixed> $data
     *
     * @return string[]
     */
    public static function check(array $data, int $id, string $action): array
    {
        return $id < 1 || $action === 'save2copy' ? [Notes::sentence('notfound')] : [];
    }

    // ---- the inline editor ------------------------------------------------------------------------

    /**
     * The form of the inline editor of an image (the template file/edit_modal without the frame of
     * the page): title on one line, caption, format set, "Show in the image list" and, for a list
     * which may be reordered ($reorder) and a user who may change the state, the Position. Null for
     * an image nobody has.
     *
     * @param array<string, mixed>|null    $posted   the fields of a refused save
     * @param array<string, string[]>      $messages what the editor says above its fields
     */
    public static function editor(int $id, bool $reorder, ?array $posted = null, array $messages = []): ?string
    {
        $image = self::image($id);
        if ($image === null) {
            return null;
        }
        [$row, $folder] = $image;
        [$form, $position] = self::boundForm($row, $folder, $posted, $reorder && Screens::may('core.edit.state'));
        FileScreenData::forTheInlineEditor($form);

        $view = new BackendView('file', 'file/edit_modal');
        $view->form = $form;
        $view->item = $row;
        $view->position = $position;
        $view->messages = $messages;
        // the script sends the nonce of the REST API in the header the wrapper of the page names
        $view->tokenName = '';

        return $view->fragment();
    }

    /**
     * A save of the inline editor: the posted fields `jform` through the filters of the form, the
     * state fields only for a user with core.edit.state, then the records port; the Position moves
     * the image (moveImage()) - for a user with core.edit.state only. The answer is the texts cell of
     * the row with the messages of the save, or the address of the list page which shows a moved
     * image; a refused value answers the form again with its sentence. Null for an image nobody has.
     *
     * @param array<string, mixed> $posted the fields below `jform`
     */
    public static function saveFromTheEditor(int $id, array $posted): ?string
    {
        $image = self::image($id);
        if ($image === null) {
            return null;
        }
        [, $folder] = $image;
        $translator = Container::translator();

        $form = WatermarkScreens::engineForm('file');
        $positionPosted = \is_scalar($posted['position'] ?? null) ? trim((string) $posted['position']) : '';
        $data = $form->filter($posted);
        if (!Screens::may('core.edit.state')) {
            $data = array_diff_key($data, array_flip(FileScreenData::STATE_FIELDS));
        }
        $data = self::before($data, $id, 'save', $form);

        $errors = $form->validate($data) ? [] : array_map(static fn (\Throwable $error): string => $error->getMessage(), $form->getErrors());
        // the Position is a place of the manual order: a whole number from 1
        if ($positionPosted !== '' && (!ctype_digit($positionPosted) || (int) $positionPosted < 1)) {
            $errors[] = $translator->t('COM_EVENTGALLERY_CHECKOUT_FIELD_INVALID', $translator->t('COM_EVENTGALLERY_FILE_POSITION'));
        }
        if ($errors !== []) {
            return self::editor($id, $positionPosted !== '', $posted, ['danger' => array_values(array_map('strval', $errors))]);
        }

        unset($data['id']);
        if (Container::records()->save(FileRecord::NAME, ['id' => $id] + $data) === false) {
            return null;
        }
        FileFactory::clear();

        $messages = ['success' => [Notes::sentence('saved')]];
        $movedAddress = '';
        $moved = null;
        if ($positionPosted !== '') {
            if (!Screens::may('core.edit.state')) {
                $messages['danger'][] = Notes::sentence('noeditstate');
            } else {
                $answer = self::moveImage($folder, $id, (int) $positionPosted);
                if ($answer === null) {
                    $messages['warning'][] = Notes::sentence('notmanual');
                } elseif ($answer[0] === 'moved') {
                    $moved = (int) $answer[1];
                    $movedAddress = Notes::address('files', 'moved', $moved, $answer[2] + ['folderid' => (int) $folder->getId()]) . '#' . $answer[3];
                }
            }
        }

        $file = FileFactory::getInstance()->getFile((string) $folder->getFolderName(), (string) $image[0]->file);
        $view = new BackendView('file', 'file/content_modal');
        $view->row = FileScreenData::row($id, $file instanceof File ? $file : null, $image[0]);
        $view->messages = $messages;
        $view->moved = $moved;
        $view->movedAddress = $movedAddress;

        return $view->fragment();
    }

    /**
     * The engine form of an image, bound with its row or with posted fields, with the hints of the
     * shared code: the set of the event, the Position for $reorder, the calendar of the date taken
     * only without loss - the time of the camera, shown without a conversion into the time zone of
     * the site (`filter` raw) and with its seconds (`format` with %S) -, the state fields disabled
     * for a user without core.edit.state.
     *
     * @param array<string, mixed>|null $posted
     *
     * @return array{0: Form, 1: array{show: bool, value: int, total: int}} the form and the Position
     */
    private static function boundForm(object $row, Folder $folder, ?array $posted, bool $reorder): array
    {
        $form = WatermarkScreens::engineForm('file');
        if (!Screens::may('core.edit.state')) {
            foreach (FileScreenData::STATE_FIELDS as $field) {
                $form->setFieldAttribute($field, 'disabled', 'true');
            }
        }
        $values = $posted ?? get_object_vars($row);
        if (isset($values['creation_date']) && \is_scalar($values['creation_date'])) {
            // the input of a calendar of a browser (2025-10-03T15:55:12) as the calendar takes it again
            $values['creation_date'] = FileScreenData::creationDateForStorage((string) $values['creation_date']);
        }
        $form->bind($values);
        $form->setValue('id', null, (int) $row->id);

        $position = FileScreenData::prepareForm($form, $folder, (int) $row->id, $reorder);
        if (FileScreenData::useCalendarForCreationDate($form)) {
            $form->setFieldAttribute('creation_date', 'filter', 'raw');
        }

        return [$form, $position];
    }

    /**
     * The row of an image, its event and its file object; null for an id nobody has and for an
     * image of an event the plugin does not carry.
     *
     * @return array{0: object, 1: Folder, 2: File|null}|null
     */
    private static function image(int $id): ?array
    {
        $db = Container::get(DatabaseInterface::class);
        $row = $db->setQuery($db->getQuery(true)
            ->select('*')
            ->from($db->quoteName(FileRecord::TABLE))
            ->where($db->quoteName(FileRecord::KEY) . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER))
            ->loadObject();
        if (!\is_object($row)) {
            return null;
        }
        $folderName = (string) $row->folder;
        $folderId = (int) $db->setQuery($db->getQuery(true)
            ->select($db->quoteName('id'))
            ->from($db->quoteName(FolderRecord::TABLE))
            ->where($db->quoteName('folder') . ' = :folder')
            ->bind(':folder', $folderName, ParameterType::STRING))
            ->loadResult();
        $folder = $folderId > 0 ? FolderFactory::getInstance()->getCarriedFolderById($folderId) : null;
        if ($folder === null) {
            return null;
        }
        try {
            $file = FileFactory::getInstance()->getFile($folderName, (string) $row->file);
        } catch (\InvalidArgumentException $missing) {
            $file = null;
        }

        return [$row, $folder, $file instanceof File ? $file : null];
    }

    // ---- what the tasks share ---------------------------------------------------------------------

    /**
     * The answer of a move: the note `moved` with the position and the image as numbers - the
     * note loads the name of the image -, on the page which shows the image, at its row.
     *
     * @return array{0: string, 1: int, 2: array<string, int>, 3: string}
     */
    private static function moved(int $id, int $position): array
    {
        return ['moved', $position, [self::FILE => $id, 'limitstart' => self::pageStartOf($position)], 'file-' . $id];
    }

    /** The first row of the page of the list which shows a position, by the page size of the user. */
    private static function pageStartOf(int $position): int
    {
        return ListPage::startOfRow($position, ListRequest::perPage('files', get_current_user_id()));
    }

    /** The row the 303 of a task leads back to: the first checked image. */
    private static function anchor(array $images): string
    {
        return $images === [] ? '' : 'file-' . (int) $images[0];
    }

    /**
     * The event of the list the request names (`folderid`); an id nobody has, and an event the
     * plugin does not carry, lead to the overview with the note `notfound`.
     */
    public static function eventOfTheRequest(): Folder
    {
        $id = self::folderIdOfTheRequest();
        $folder = $id > 0 ? FolderFactory::getInstance()->getCarriedFolderById($id) : null;
        if ($folder === null) {
            Screens::redirect(Notes::address('', 'notfound'));
        }

        return $folder;
    }

    /** The id of the event of the request: `folderid` of the address, else of the posted form; 0 for none. */
    private static function folderIdOfTheRequest(): int
    {
        foreach ([INPUT_GET, INPUT_POST] as $type) {
            $id = filter_input($type, 'folderid', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if (\is_int($id)) {
                return $id;
            }
        }

        return 0;
    }

    /**
     * The checked images which belong to the event of the list, in their order: an id of another
     * event names no image of this list.
     *
     * @param int[] $ids
     * @return int[]
     */
    private static function ofTheEvent(array $ids): array
    {
        $images = FileStates::existing($ids);
        if ($images === []) {
            return [];
        }
        $folder = (string) self::eventOfTheRequest()->getFolderName();
        $db = Container::get(DatabaseInterface::class);
        $ofTheEvent = array_map('intval', $db->setQuery($db->getQuery(true)
            ->select($db->quoteName(FileRecord::KEY))
            ->from($db->quoteName(FileRecord::TABLE))
            ->whereIn($db->quoteName(FileRecord::KEY), $images, ParameterType::INTEGER)
            ->where($db->quoteName('folder') . ' = :folder')
            ->bind(':folder', $folder, ParameterType::STRING))
            ->loadColumn());

        return array_values(array_filter($images, static fn (int $id): bool => \in_array($id, $ofTheEvent, true)));
    }

    /**
     * What every row shows (FileListData::row()), with the file object of the site, which knows
     * the thumbnail and the texts.
     *
     * @param object[] $items
     * @return array<int, array<string, mixed>>
     */
    private static function rows(array $items): array
    {
        $factory = FileFactory::getInstance();
        $rows = [];
        foreach ($items as $index => $item) {
            $file = null;
            try {
                $file = $factory->getFile((string) $item->folder, (string) $item->file);
            } catch (\InvalidArgumentException $missing) {
                // a row without a file object shows its name and no thumbnail
            }
            $rows[$index] = FileListData::row($item, $file instanceof File ? $file : null);
        }

        return $rows;
    }

    /** The search tools of the list: the engine over forms/filter_files.xml, without a form control. */
    private static function filterForm(): Form
    {
        $form = new Form('com_eventgallery.files.filter');
        if (!$form->loadFile(\dirname(EVENTGALLERY_PLUGIN_FILE) . '/app/forms/admin/filter_files.xml')) {
            throw new \RuntimeException('Event Gallery has no filter form of the image list.');
        }

        return $form;
    }
}
