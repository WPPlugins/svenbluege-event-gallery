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
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Database\RowOrdering;
use Svenbluege\Eventgallery\WordPress\Platform\Input;

defined('ABSPATH') || exit;

/**
 * The tasks of a list of the dashboard, generic over the screens of Admin\Screens: what the list
 * controllers of the component do with the checked rows (`cid[]`), each answered with a 303 to
 * the list and the note of what it did - or with the list itself and its notices, where a hook
 * says more than one word can (answer()).
 *
 * - `publish`, `unpublish`: the state of the checked rows, as Joomla's table writes it;
 * - `default`, `undefault`: the first checked row the default, or no default (the star of a row;
 *   the screen says who makes the default, for the watermarks WatermarkRecord::makeDefault());
 *   posted from the form page of the list ("Make this the default") back to that form;
 * - `orderup`, `orderdown`: the first checked row one place up or down, after the rows are
 *   numbered 1..n in the order of the list where a position is missing or shared - the rule of
 *   shared code (Database\RowOrdering), which NumberedOrderingTrait asks before Table::move() on
 *   Joomla;
 * - `delete`: every checked row through the records port.
 *
 * The checked rows are whole numbers, or texts for a list whose rows have ids of text (the
 * orders, `textIds` of the entry of the screen).
 *
 * A screen whose records have rules of their own names the hook of each of its tasks in its
 * entry (`tasks`): the event list publishes, moves and deletes its events through the shared
 * code of the events, and has tasks no other list has (In the shop, the batch); the image list
 * of an event its flags, its order and the files of its images. A hook gets the task and the
 * checked rows and answers the note and the number of rows it names, and may add the words of
 * the address of its answer (the page of a moved image) and the row it leads back to
 * (`file-12`). A hook may answer `['notices' => [[kind, sentence], ...]]` instead: the request
 * then ends with the list and those notices, not with a 303 - a delete which keeps rows others
 * use says per kept row why (Database\KeptDelete), with values a word of the address cannot
 * carry. The hook makes the sentences from the language files. A list which shows the rows of
 * one record keeps its words in every address (`words` of the entry: the event of the image
 * list, `folderid`).
 *
 * Nothing checked is the note `noselection`, and nothing changes - but for a task of the list
 * which needs no checked row (`withoutSelection` of the entry: Number the images of the image
 * list). A task the list neither knows
 * generically nor names a hook for is refused, and so is a generic task of a list which runs only
 * its own (`ownTasksOnly`: the download log). The caller has checked the method, the nonce and
 * the permission of the task (Admin\Screens, PERMISSIONS).
 * architecture/wordpress-backend.md, "The tasks".
 */
final class ListTasks
{
    /**
     * What a task of a list needs beside core.manage, as Joomla checks the same task: the action,
     * and the note of its refusal - the default and the order are states like published
     * (StatePermissionTrait of the component).
     */
    public const PERMISSIONS = [
        'publish' => ['core.edit.state', 'noeditstate'],
        'unpublish' => ['core.edit.state', 'noeditstate'],
        'default' => ['core.edit.state', 'noeditstate'],
        'undefault' => ['core.edit.state', 'noeditstate'],
        'orderup' => ['core.edit.state', 'noeditstate'],
        'orderdown' => ['core.edit.state', 'noeditstate'],
        'delete' => ['core.delete', 'nodelete'],
        // In the shop and the batch dialog of the event list: a state, and an edit of the events
        'cartable' => ['core.edit.state', 'noeditstate'],
        'notcartable' => ['core.edit.state', 'noeditstate'],
        'batch' => ['core.edit', 'noedit'],
        // the image list: the flags and the order are states of the images, the thumbnails and
        // the hits an edit (FilesController of the component)
        'ismainimage' => ['core.edit.state', 'noeditstate'],
        'isnotmainimage' => ['core.edit.state', 'noeditstate'],
        'ismainimageonly' => ['core.edit.state', 'noeditstate'],
        'isnotmainimageonly' => ['core.edit.state', 'noeditstate'],
        'moveto' => ['core.edit.state', 'noeditstate'],
        'sort' => ['core.edit.state', 'noeditstate'],
        'clearordering' => ['core.edit.state', 'noeditstate'],
        'deletethumbnails' => ['core.edit', 'noedit'],
        'resethits' => ['core.edit', 'noedit'],
        // the image reports: Unpublish image and Publish image are the state of an image, as
        // MessagesController of the component asks it
        'unpublishimage' => ['core.edit.state', 'noeditstate'],
        'publishimage' => ['core.edit.state', 'noeditstate'],
        // the download log: Export reads only, as DownloadlogController asks no more than the
        // component; Clear Log deletes every entry
        'export' => ['core.manage', 'refused'],
        'truncate' => ['core.delete', 'nodelete'],
    ];

    /** The tasks every list knows without a hook of its screen. */
    private const GENERIC = ['publish', 'unpublish', 'default', 'undefault', 'orderup', 'orderdown', 'delete'];

    /**
     * The tasks of a list its form page posts ("Make this the default", Screens::fromItsForm()):
     * they lead back to the form of the id of the address.
     */
    public const FROM_THE_FORM = ['default', 'undefault'];

    /**
     * Runs a task of a list: it ends the request with its 303, or prepares the list with the
     * notices of the task for render() (Screens::show()), as a refused save shows its form.
     *
     * @param string               $list   the list screen, a key of Screens::SCREENS
     * @param array<string, mixed> $screen its entry
     * @param string               $action the task without its controller
     */
    public static function run(string $list, array $screen, string $action): void
    {
        $hook = $screen['tasks'][$action] ?? null;
        if (!isset(self::PERMISSIONS[$action]) || ($hook === null && (!\in_array($action, self::GENERIC, true) || !empty($screen['ownTasksOnly'])))
            || (str_ends_with($action, 'default') && !isset($screen['default']))) {
            Screens::refuse();
        }

        $answer = self::answer($list, $screen, $action, self::checked(!empty($screen['textIds'])));
        if (isset($answer['address'])) {
            Screens::redirect($answer['address']);
        }

        $view = Screens::prepare($list, null);
        $view->notices = $answer['notices'];
        Screens::show($view);
    }

    /**
     * What a task of a list does with the checked rows, and what the request ends with: the
     * address of the 303 (`address`), or the notices the list is shown with (`notices`, each
     * [kind, sentence]) - the answer of a hook which says more than a note can. The caller has
     * checked that the list runs the task.
     *
     * @param string               $list   the list screen, a key of Screens::SCREENS
     * @param array<string, mixed> $screen its entry
     * @param string               $action the task without its controller
     * @param int[]                $ids    the checked rows
     *
     * @return array{address: string}|array{notices: array<int, array{0: string, 1: string}>}
     */
    public static function answer(string $list, array $screen, string $action, array $ids): array
    {
        // the words the list keeps in every address: the event of the image list
        $words = Screens::wordsOf($screen);
        if ($ids === [] && !\in_array($action, $screen['withoutSelection'] ?? [], true)) {
            return ['address' => Notes::address($list, 'noselection', null, $words)];
        }
        $hook = $screen['tasks'][$action] ?? null;
        if ($hook !== null) {
            $answer = (array) \call_user_func($hook, $action, $ids);
            if (isset($answer['notices']) && \is_array($answer['notices'])) {
                return ['notices' => self::notices($answer['notices'])];
            }
            $more = \is_array($answer[2] ?? null) ? $answer[2] : [];
            $anchor = (string) ($answer[3] ?? '');
            $address = Notes::address($list, (string) $answer[0], $answer[1] ?? null, $more + $words);

            return ['address' => $address . (preg_match('/^[a-z][a-z0-9-]*$/', $anchor) ? '#' . $anchor : '')];
        }

        $table = (string) $screen['table'];
        switch ($action) {
            case 'publish':
            case 'unpublish':
                self::publish($table, $ids, $action === 'publish' ? 1 : 0);

                return ['address' => Notes::address($list, $action . 'ed', \count($ids), $words)];
            case 'default':
            case 'undefault':
                \call_user_func($screen['default'], $action === 'default' ? $ids[0] : null);
                // from the form page: back to the form of the id of the address - no value of
                // the body becomes the address
                $view = AdminRequest::current()->view;
                if (Screens::fromItsForm($view, $list, $action)) {
                    return ['address' => FormTasks::form($view, Screens::idOfTheRequest(), $action)];
                }

                return ['address' => Notes::address($list, $action, 1, $words)];
            case 'orderup':
            case 'orderdown':
                RowOrdering::move(self::database(), $table, $ids[0], $action === 'orderup' ? -1 : 1);

                return ['address' => Notes::address($list, 'ordered', null, $words)];
            case 'delete':
                $records = Container::records();
                foreach ($ids as $id) {
                    $records->delete((string) $screen['record'], $id);
                }

                return ['address' => Notes::address($list, 'deleted', \count($ids), $words)];
            default:
                Screens::refuse();
        }
    }

    /**
     * The notices of a hook as the view prints them: a kind of notice of WordPress (success,
     * warning, error, info - anything else is info) and a sentence.
     *
     * @param array<mixed> $notices
     *
     * @return array<int, array{0: string, 1: string}>
     */
    private static function notices(array $notices): array
    {
        $shown = [];
        foreach ($notices as $notice) {
            if (!\is_array($notice) || !isset($notice[1]) || !\is_string($notice[1])) {
                continue;
            }
            $kind = \is_string($notice[0] ?? null) && \in_array($notice[0], BackendView::NOTICE_KINDS, true) ? $notice[0] : 'info';
            $shown[] = [$kind, $notice[1]];
        }

        return $shown;
    }

    /**
     * The checked rows of the list form, as whole numbers above 0, each once, in their order - or,
     * for a list whose rows have ids of text (`textIds` of its entry: the orders), as the ids of
     * text an order has (Admin\OrderScreens::ID). Anything else is no row.
     *
     * @return int[]|string[]
     */
    public static function checked(bool $text = false): array
    {
        if ($text) {
            $cid = Input::texts(INPUT_POST, 'cid');

            return \is_array($cid) ? array_values(array_unique(array_filter($cid, [OrderScreens::class, 'isId']))) : [];
        }
        $cid = filter_input(INPUT_POST, 'cid', FILTER_VALIDATE_INT, ['flags' => FILTER_REQUIRE_ARRAY, 'options' => ['min_range' => 1]]);

        return \is_array($cid) ? array_values(array_unique(array_filter($cid, 'is_int'))) : [];
    }

    /**
     * @param int[] $ids
     */
    private static function publish(string $table, array $ids, int $state): void
    {
        $db = self::database();
        $db->setQuery($db->getQuery(true)
            ->update($db->quoteName($table))
            ->set($db->quoteName('published') . ' = :state')
            // every id a bound whole number (decisions/request-checks-and-escaping.md)
            ->whereIn($db->quoteName('id'), $ids, ParameterType::INTEGER)
            ->bind(':state', $state, ParameterType::INTEGER))
            ->execute();
    }

    private static function database(): DatabaseInterface
    {
        return Container::get(DatabaseInterface::class);
    }
}
