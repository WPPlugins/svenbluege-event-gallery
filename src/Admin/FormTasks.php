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
use Svenbluege\Component\Eventgallery\Site\Library\Database\StateFields;
use Svenbluege\Eventgallery\WordPress\Platform\Input;
use Svenbluege\Eventgallery\WordPress\Plugin;

defined('ABSPATH') || exit;

/**
 * The tasks of a form of the dashboard, generic over the form screens of Admin\Screens: what
 * Joomla's FormController does, without a session.
 *
 * - `add`, `edit` posted from the toolbar of a list lead to the form with a 303 (`edit` to the
 *   first checked row); as a link Admin\Screens shows the form itself;
 * - `cancel` leads back to the list;
 * - `apply`, `save`, `save2copy`: the posted fields (`jform`) through the filters of the form
 *   (Form::filter()), its rules (Form::validate()) and the check of the screen, then the records
 *   port, for the record of the id of the address - as Joomla's FormController overwrites a posted
 *   `jform[id]`. Save leads to the list, Save and Save as Copy to the form of what was saved, each
 *   with the note `saved`. A save which is refused answers the POST itself: the form with the
 *   posted values and the sentences of what was refused, nothing stored (M9);
 * - `preview`: the sample of the posted fields, for a screen whose entry names its `preview`
 *   hook (the watermark form, Admin\Preview); every other form screen refuses it;
 * - `reload`: the form again with the posted fields and nothing stored, for a screen whose entry
 *   names its `reload` hook (the provider of a method, Joomla's FormController::reload()); every
 *   other form screen refuses it;
 * - a task of the screen of its own (`tasks` of its entry: Reset Hits of the event form, Resend
 *   Order Mail, Send test mail): its hook answers the note the form is shown with, null when it
 *   shows the form itself (a test mail which did not go out, with the reason), or ends the
 *   request itself with a file (the ZIP of an order), as the preview does.
 *
 * The id is the one of the address: a whole number, or a text for a screen with `textIds` (an
 * order; Screens::idOfTheRequest()). A record is new for 0 and ''.
 *
 * What a screen adds to a save are the hooks of its entry in Screens::SCREENS, each optional:
 *
 * - `save`: fn (string $action, int|string $id): void - the whole save of apply, save and
 *   save2copy, in place of the generic one, for a record which is stored by a service of its own
 *   (an order, through the order service); it ends the request or shows the form itself;
 * - `reload`: fn (int $id): void - answers the form with the posted fields (refused());
 * - `formOf`: fn (int $id): Form - the form of the save, which filters and checks the posted
 *   fields, for a form whose fields depend on its record (the fieldset of the provider of a
 *   method); without it the form is the XML of the entry (`xml`);
 * - `stateFields`: the fields of the state, which a user without core.edit.state does not store
 *   (STATE_FIELDS when the entry names none);
 * - `before`: fn (array $data, int $id, string $action, Form $form): array - the fields as the
 *   record takes them, before the rules of the form are asked (a column the form names otherwise,
 *   a field the record has no column for);
 * - `check`: fn (array $data, int $id, string $action): string[] - what the save refuses beside
 *   the rules of its form, the sentences (a copy of an event refused for its folder name);
 * - `copy`: fn (array $data, int $id, ?string &$note): array - the fields of a copy which was not
 *   refused (a watermark named, unpublished and placed by the rules of the record); it may name
 *   the note of the form after the copy in $note (a promotion copied without its codes), else
 *   the note is `saved`;
 * - `after`: fn (object $row, array $fields, ?object $before, string $action, Form $form): void -
 *   what goes with the stored record (the terms of an event, the rename of its folder, the
 *   settings of the provider of a method), with the fields as the form filtered them, the row as
 *   it was before the save (none for a new one or a copy) and the form of the save.
 *
 * The caller has checked the method, the nonce and the permission of the task (Admin\Screens,
 * permissionOf()). architecture/wordpress-backend.md, "Forms".
 */
final class FormTasks
{
    /**
     * What a task of a form needs beside core.manage, as Joomla's FormController checks it: the
     * action, and the note of its refusal. A copy is a new record; Reset Hits changes the counter of
     * the record, an edit (EventController::resethits()). Save, Apply and the preview are in
     * permissionOf(); Cancel needs the page alone.
     */
    public const PERMISSIONS = [
        'add' => ['core.create', 'nocreate'],
        'edit' => ['core.edit', 'noedit'],
        'save2copy' => ['core.create', 'nosave'],
        'resethits' => ['core.edit', 'noedit'],
        // the order page: what the page itself needs, as Joomla's OrderController asks it of Resend
        'resendmail' => ['core.edit', 'noedit'],
        'download' => ['core.edit', 'noedit'],
        // the form of an email template: who may edit the templates may send one to themselves
        'sendtestmail' => ['core.edit', 'noedit'],
        // the form of a Flickr account: the authorisation changes the stored token, as Joomla's
        // controller asks allowEdit() for both steps
        'authorise' => ['core.edit', 'noedit'],
        'flickrcallback' => ['core.edit', 'noedit'],
    ];

    /** The fields of the state, which a save of a user without core.edit.state leaves as they are. */
    public const STATE_FIELDS = ['published', 'default'];

    /**
     * The action a task of a form needs beside core.manage, and the note of its refusal; null for
     * none. Save and Apply need core.edit for a saved record and core.create for a new one
     * (allowSave() of Joomla's FormController); the preview of the form too, as the preview task
     * of Joomla's WatermarkController asks it, and the reload of the form, which leads to a save.
     *
     * @param int|string $id the record of the address; 0 or '' for a new one
     *
     * @return array{0: string, 1: string}|null
     */
    public static function permissionOf(string $action, int|string $id): ?array
    {
        if ($action === 'apply' || $action === 'save' || $action === 'preview' || $action === 'reload') {
            return [self::isNew($id) ? 'core.create' : 'core.edit', 'nosave'];
        }

        return self::PERMISSIONS[$action] ?? null;
    }

    /** Whether an id of the address names no record: 0, a number below it, or ''. */
    public static function isNew(int|string $id): bool
    {
        return \is_int($id) ? $id < 1 : $id === '';
    }

    /**
     * Runs a task of a form. Every task ends the request, but a refused save and a task whose hook
     * shows the form.
     *
     * @param string               $screen the form screen, a key of Screens::SCREENS
     * @param array<string, mixed> $entry  its entry
     * @param string               $action the task without its controller
     */
    public static function run(string $screen, array $entry, string $action): void
    {
        $list = (string) $entry['list'];
        $id = Screens::idOfTheRequest($entry);
        // the words of the list of the form: the event of an image
        $words = Screens::wordsOf($entry, $id);

        switch ($action) {
            case 'add':
                Screens::redirect(self::form($screen, 0));
            case 'edit':
                $checked = ListTasks::checked(!empty($entry['textIds']));
                $id = $checked[0] ?? $id;
                if (self::isNew($id)) {
                    Screens::redirect(Notes::address($list, 'noselection', null, $words));
                }
                Screens::redirect(self::form($screen, $id));
            case 'cancel':
                Screens::redirect(self::listAddress($list, $words));
            case 'apply':
            case 'save':
            case 'save2copy':
                if (isset($entry['save'])) {
                    // a record with a save of its own: it ends the request, or shows the form
                    \call_user_func($entry['save'], $action, $id);

                    return;
                }
                self::save($screen, $entry, $action, (int) $id);

                return;
            case 'reload':
                if (isset($entry['reload'])) {
                    \call_user_func($entry['reload'], (int) $id);

                    return;
                }
                Screens::refuse();
            case 'preview':
                // only a form with a sample: the nonce of the event form starts no watermark preview
                if (isset($entry['preview'])) {
                    \call_user_func($entry['preview'], $id);
                }
                Screens::refuse();
            default:
                if (isset($entry['tasks'][$action]) && !self::isNew($id)) {
                    // the hook answers the note of what it did, or null when it shows the form
                    // itself (a test mail which did not go out); a record nobody has is not found
                    $note = \call_user_func($entry['tasks'][$action], $id);
                    if ($note === null) {
                        return;
                    }
                    $note = (string) $note;
                    Screens::redirect($note === 'notfound' ? Notes::address($list, 'notfound', null, $words) : self::form($screen, $id, $note));
                }
                Screens::refuse();
        }
    }

    /** The form of a record, as its link opens it. */
    public static function form(string $screen, int|string $id, string $note = ''): string
    {
        $more = ['task' => $screen . '.' . (self::isNew($id) ? 'add' : 'edit')];
        if (!self::isNew($id)) {
            $more['id'] = $id;
        }

        if ($note !== '') {
            return Notes::address('', $note, null, $more);
        }

        return add_query_arg(array_map('rawurlencode', array_map('strval', ['page' => Plugin::MENU_SLUG] + $more)), admin_url('admin.php'));
    }

    /**
     * @param array<string, int|string> $words the words the list keeps (the event of an image)
     */
    private static function listAddress(string $list, array $words = []): string
    {
        return add_query_arg(array_map('rawurlencode', array_map('strval', ['page' => Plugin::MENU_SLUG, 'view' => $list] + $words)), admin_url('admin.php'));
    }

    /**
     * The fields of the form as the request posted them, below the form control: read from the
     * body PHP received (filter_input()), so no slash of WordPress is in them; every value goes
     * through the filter of its field before it is stored.
     *
     * @return array<string, mixed>
     */
    public static function posted(): array
    {
        $posted = Input::typedList(INPUT_POST, 'jform');

        return \is_array($posted) ? $posted : [];
    }

    /**
     * @param array<string, mixed> $entry the entry of the form screen
     */
    private static function save(string $screen, array $entry, string $action, int $id): void
    {
        $form = isset($entry['formOf']) ? \call_user_func($entry['formOf'], $id) : WatermarkScreens::engineForm((string) $entry['xml']);
        $posted = self::posted();
        $data = $form->filter($posted);
        // as filter="unset" on Joomla (Model\StateFieldsTrait), by the same rule of shared code: the
        // state stays as it is, and a new record starts with the default of its table, unpublished
        $data = StateFields::withoutState($data, (array) ($entry['stateFields'] ?? self::STATE_FIELDS), Screens::may('core.edit.state'));

        $fields = $data;
        if (isset($entry['before'])) {
            $data = (array) \call_user_func($entry['before'], $data, $id, $action, $form);
        }

        $errors = $form->validate($data) ? [] : array_map(static fn (\Throwable $error): string => $error->getMessage(), $form->getErrors());
        if ($errors === [] && isset($entry['check'])) {
            $errors = (array) \call_user_func($entry['check'], $data, $id, $action);
        }
        if ($errors !== []) {
            self::refused($screen, $posted, $id, $errors);

            return;
        }
        // the note of the form after a copy: `saved`, or the one the copy hook names
        $note = 'saved';
        if ($action === 'save2copy' && isset($entry['copy'])) {
            $named = null;
            $data = (array) \call_user_func_array($entry['copy'], [$data, $id, &$named]);
            $note = \is_string($named) && isset(Notes::KINDS[$named]) ? $named : $note;
        }

        $before =$action !== 'save2copy' && $id > 0 ? self::row($entry, $id) : null;
        if ($action === 'save2copy') {
            $id = 0;
        }
        unset($data['id']);
        if ($id > 0) {
            $data['id'] = $id;
        }

        $row = Container::records()->save((string) $entry['record'], $data);
        if ($row === false) {
            Screens::redirect(Notes::address((string) $entry['list'], 'notfound', null, Screens::wordsOf($entry, $id)));
        }
        if (isset($entry['after'])) {
            \call_user_func($entry['after'], $row, $fields, $before, $action, $form);
        }

        if ($action === 'save') {
            Screens::redirect(Notes::address((string) $entry['list'], 'saved', null, Screens::wordsOf($entry, (int) $row->id)));
        }
        Screens::redirect(self::form($screen, (int) $row->id, $note));
    }

    /**
     * A save which is refused answers the POST itself: the form with the posted values and the
     * sentences, nothing stored.
     *
     * @param array<string, mixed> $posted
     * @param string[]             $errors
     */
    public static function refused(string $screen, array $posted, int|string $id, array $errors): void
    {
        $view = Screens::prepare($screen, $posted, $id);
        $view->errors = array_values(array_map('strval', $errors));
        Screens::show($view);
    }

    /**
     * The stored row of the record of the address, as it is before the save.
     *
     * @param array<string, mixed> $entry the entry of the form screen, with its table
     */
    private static function row(array $entry, int $id): ?object
    {
        if (!isset($entry['table'])) {
            return null;
        }
        $db = Container::get(DatabaseInterface::class);

        return $db->setQuery($db->getQuery(true)
            ->select('*')
            ->from($db->quoteName((string) $entry['table']))
            ->where($db->quoteName('id') . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER))
            ->loadObject() ?: null;
    }
}
