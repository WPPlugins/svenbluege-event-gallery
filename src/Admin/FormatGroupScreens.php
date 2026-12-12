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
use Svenbluege\Component\Eventgallery\Administrator\Library\Format\FormatListData;
use Svenbluege\Component\Eventgallery\Administrator\Library\Format\FormatToolbars;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\ImageTypeFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\ImageTypeGroupFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\ImageTypeSetFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Format\FormatGroupRecord;
use Svenbluege\Component\Eventgallery\Site\Library\ImageTypeGroup;

defined('ABSPATH') || exit;

/**
 * What the views of the group list and the group page hand their templates on WordPress - what
 * View\Imagetypegroups\HtmlView and View\Imagetypegroup\HtmlView of the component hand them on
 * Joomla: the groups by display name with their formats, the form of a group with its formats and
 * the dialog of the first published set which shows it, and the toolbars as definitions of the
 * shared code (Format\FormatToolbars). The rules of the record are shared code
 * (Format\FormatGroupRecord), which the records port and the delete of the list ask.
 * concepts/format-screens.md.
 */
final class FormatGroupScreens
{
    /** The record of a format group in the records port. */
    public const RECORD = 'Imagetypegroup';

    /**
     * The list: every group by display name, as Model\ImagetypegroupsModel reads them, and the
     * formats of each by display name (FormatListData::groupFormats()).
     */
    public static function list(BackendView $view): void
    {
        $groups = array_values(array_filter(ImageTypeGroupFactory::getInstance()->getImageTypeGroups(false), static fn ($group): bool => $group instanceof ImageTypeGroup));
        $groups = FormatListData::sortGroups($groups);

        $formatsPerGroup = [];
        foreach (FormatListData::groupFormats(ImageTypeFactory::getInstance()->getImageTypes(false), $groups) as $block) {
            if ($block['group'] !== null) {
                $formatsPerGroup[(int) $block['group']->getId()] = $block['formats'];
            }
        }

        $view->items = $groups;
        $view->state = null;
        $view->formatsPerGroup = $formatsPerGroup;
        $view->setToolbar(FormatToolbars::groupList());
    }

    /**
     * The form: the form engine over admin/forms/imagetypegroup.xml with Joomla's form control
     * `jform`, bound with the row - or with the posted fields of a save which was refused. A saved
     * group shows its formats and the dialog of the first published set which shows its tab, in
     * the order of the set list. An id nobody has leads back to the list with the note `notfound`.
     *
     * @param array<string, mixed>|null $posted the fields of a refused save
     * @param int|null                  $id     the group; null: the id of the address
     */
    public static function form(BackendView $view, ?array $posted = null, ?int $id = null): void
    {
        $id = $id ?? Screens::idOfTheRequest();
        $row = $id > 0 ? self::row($id) : null;
        if ($id > 0 && $row === null) {
            Screens::redirect(Notes::address('imagetypegroups', 'notfound'));
        }

        $form = WatermarkScreens::engineForm('imagetypegroup');
        $form->bind($posted ?? ($row !== null ? (array) $row : []));
        $form->setValue('id', null, $id);

        $view->form = $form;
        $view->item = $row ?? (object) ['id' => 0, 'name' => ''];
        $view->isNew = $id < 1;
        $view->state = null;
        $view->group = $id > 0 ? ImageTypeGroupFactory::getInstance()->getImagetypegroupById($id) : null;
        $view->formats = $id > 0 ? FormatListData::formatsOfGroup(ImageTypeFactory::getInstance()->getImageTypes(false), $id) : [];
        $view->formatNames = FormatListData::distinctNames($view->formats);
        // the published sets in the order of the set list: the default set first
        $view->dialog = $view->group !== null ? FormatListData::dialogOfGroup(array_values(ImageTypeSetFactory::getInstance()->getImageTypeSets(true)), $id) : null;
        $view->groupName = $view->group !== null ? FormatListData::groupName($view->group) : '';

        $view->setToolbar(FormatToolbars::groupForm($view->isNew, (string) ($row->name ?? '')));
    }

    /**
     * Save as Copy of a group: the posted fields named "Prints (2)" by the rules of the record
     * (FormatGroupRecord::copy()).
     *
     * @param array<string, mixed> $data the filtered fields
     *
     * @return array<string, mixed>
     */
    public static function copy(array $data, int $id): array
    {
        return FormatGroupRecord::copy($data, FormatGroupRecord::names());
    }

    /**
     * Delete of the checked groups by the rule of the record (FormatGroupRecord::keptDelete()): a
     * group with formats is kept, the others go through the records port. A delete which keeps no
     * group answers as the other lists do, with the note of the deleted rows; one which keeps a
     * group answers the list with one warning per kept group, as Joomla shows them, then the
     * sentence of the deleted rows, or "No format group was deleted." when none went. An id
     * nobody has is not counted.
     *
     * @param int[] $ids
     *
     * @return array{0: string, 1: int}|array{notices: array<int, array{0: string, 1: string}>}
     */
    public static function delete(string $action, array $ids): array
    {
        [$delete, $kept] = FormatGroupRecord::keptDelete($ids);

        $records = Container::records();
        $deleted = 0;
        foreach ($delete as $id) {
            if (self::row($id) === null) {
                continue;
            }
            $records->delete(self::RECORD, $id);
            $deleted++;
        }

        if ($kept === []) {
            return ['deleted', $deleted];
        }

        $notices = array_map(static fn (string $sentence): array => ['warning', $sentence], $kept);
        $notices[] = $deleted > 0
            ? ['success', Notes::sentence('deleted', $deleted)]
            : ['error', Container::translator()->t(FormatGroupRecord::NOTHING)];

        return ['notices' => $notices];
    }

    private static function row(int $id): ?object
    {
        $db = Container::get(DatabaseInterface::class);

        return $db->setQuery($db->getQuery(true)
            ->select('*')
            ->from($db->quoteName(FormatGroupRecord::TABLE))
            ->where($db->quoteName(FormatGroupRecord::KEY) . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER))
            ->loadObject() ?: null;
    }
}
