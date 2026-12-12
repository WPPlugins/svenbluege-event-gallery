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
use Svenbluege\Component\Eventgallery\Administrator\Library\Format\FormatSetEditorData;
use Svenbluege\Component\Eventgallery\Administrator\Library\Format\FormatToolbars;
use Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\ImageTypeFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\ImageTypeSetFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Format\FormatSetRecord;
use Svenbluege\Component\Eventgallery\Site\Library\ImageTypeSet;

defined('ABSPATH') || exit;

/**
 * What the views of the set list and the set page hand their templates on WordPress - what
 * View\Imagetypesets\HtmlView and View\Imagetypeset\HtmlView of the component hand them on Joomla:
 * the sets in the order of the list with their formats per tab and where they are used, the form
 * of a set with what its editor starts from, and the toolbars as definitions of the shared code
 * (Format\FormatToolbars). The rules of the record are shared code (Format\FormatSetRecord), which
 * the records port, the save of the form (after()) and the tasks of the list ask.
 * concepts/format-screens.md.
 */
final class FormatSetScreens
{
    /** The record of a format set in the records port. */
    public const RECORD = 'Imagetypeset';

    /**
     * The list: every set in the order of the list - the default set first, then by position and
     * id, as ImageTypeSetFactory reads them -, the formats of each per tab, where each is used, the
     * sets the arrows move, and the shop switched off with the link to the options for who may
     * change them.
     */
    public static function list(BackendView $view): void
    {
        $sets = array_values(array_filter(ImageTypeSetFactory::getInstance()->getImageTypeSets(false), static fn ($set): bool => $set instanceof ImageTypeSet));
        $formats = ImageTypeFactory::getInstance()->getImageTypes(false);
        $data = new FormatListData(Container::get(DatabaseInterface::class));
        $formatsPerSet = $data->formatsPerSet();

        $summaries = [];
        $movable = [];
        $hasDefault = false;
        foreach ($sets as $set) {
            $id = (int) $set->getId();
            $summaries[$id] = FormatListData::summarizeSet($formatsPerSet[$id] ?? [], $formats);
            if ($set->isDefault()) {
                $hasDefault = true;
            } else {
                $movable[] = $id;
            }
        }

        $view->items = $sets;
        $view->state = null;
        $view->summaries = $summaries;
        $view->usage = $data->usagePerSet();
        $view->movable = $movable;
        $view->hasDefault = $hasDefault;
        $view->shopOff = !Main::getInstance()->getCart()->doUseCart();
        $view->optionsUrl = self::optionsUrl();
        // the toggles, the star and the arrows for who may change the state
        $view->canChange = Screens::may('core.edit.state');
        $view->setToolbar(FormatToolbars::setList($view->canChange));
    }

    /**
     * The form: the form engine over admin/forms/imagetypeset.xml with Joomla's form control
     * `jform`, bound with the row - or with the posted fields of a save which was refused, whose
     * formats the editor shows in the posted order. A user without core.edit.state sees Published
     * disabled, at No on a new set, and no "Make this the default set". The addresses of the editor
     * are those of the dashboard. An id nobody has leads back to the list with the note `notfound`.
     *
     * @param array<string, mixed>|null $posted the fields of a refused save
     * @param int|null                  $id     the set; null: the id of the address
     */
    public static function form(BackendView $view, ?array $posted = null, ?int $id = null): void
    {
        $id = $id ?? Screens::idOfTheRequest();
        $row = $id > 0 ? self::row($id) : null;
        if ($id > 0 && $row === null) {
            Screens::redirect(Notes::address('imagetypesets', 'notfound'));
        }

        $canChange = Screens::may('core.edit.state');
        $form = WatermarkScreens::engineForm('imagetypeset');
        if (!$canChange) {
            $form->setFieldAttribute('published', 'disabled', 'true');
            if ($form->getFieldAttribute('published', 'default') === '1') {
                $form->setFieldAttribute('published', 'default', '0');
            }
        }
        $form->bind($posted ?? ($row !== null ? (array) $row : []));
        $form->setValue('id', null, $id);

        $view->form = $form;
        $view->item = $row ?? (object) ['id' => 0, 'name' => ''];
        $view->isNew = $id < 1;
        $view->isDefault = $row !== null && (int) $row->default === 1;
        $view->canChange = $canChange;
        $view->state = null;
        $view->editor = self::addressesOfTheDashboard(FormatSetEditorData::ofTheForm($form, $id));
        $view->usedBy = $id > 0 ? (new FormatListData(Container::get(DatabaseInterface::class)))->usageOfSet($id) : ['events' => [], 'images' => []];
        $view->shopOff = !Main::getInstance()->getCart()->doUseCart();
        $view->optionsUrl = self::optionsUrl();
        $view->siteLanguage = Container::translator()->defaultTag();
        $view->currency = (string) Main::getInstance()->getCheckout()->getCurrencyCode();
        // the default posted from the page leads back to it by the address of its form screen
        $view->returnToForm = '';

        $view->setToolbar(FormatToolbars::setForm($view->isNew, (string) ($row->name ?? '')));
    }

    /**
     * Save as Copy of a set: the posted fields named "Expensive Image Set (2)" and unpublished, by
     * the rules of the record (FormatSetRecord::copy()); after() stores the posted formats with it.
     *
     * @param array<string, mixed> $data the filtered fields
     *
     * @return array<string, mixed>
     */
    public static function copy(array $data, int $id): array
    {
        return FormatSetRecord::copy($data, FormatSetRecord::names());
    }

    /**
     * What goes with the stored set: its formats in the posted order with the fallback
     * (FormatSetRecord::storeFormats()). A save which posts no format leaves the set empty.
     *
     * @param array<string, mixed> $fields the fields as the form filtered them
     */
    public static function after(object $row, array $fields, ?object $before, string $action): void
    {
        FormatSetRecord::storeFormats((int) $row->id, $fields['imagetypes'] ?? [], $fields['imagetypesdefault'] ?? 0);
    }

    /**
     * Delete of the checked sets: each row through the records port, then what points to it
     * (FormatSetRecord::deleteWhatPointsTo()), as the model of Joomla deletes a set. An id nobody
     * has is not counted.
     *
     * @param int[] $ids
     *
     * @return array{0: string, 1: int}
     */
    public static function delete(string $action, array $ids): array
    {
        $records = Container::records();
        $deleted = 0;
        foreach ($ids as $id) {
            if (self::row($id) === null) {
                continue;
            }
            $records->delete(self::RECORD, $id);
            FormatSetRecord::deleteWhatPointsTo($id);
            $deleted++;
        }

        return ['deleted', $deleted];
    }

    /**
     * The arrows: the first checked set one place up or down among the sets which are not the
     * default (FormatSetRecord::move()).
     *
     * @param int[] $ids
     *
     * @return array{0: string, 1: null}
     */
    public static function move(string $action, array $ids): array
    {
        FormatSetRecord::move($ids[0], $action === 'orderup' ? -1 : 1);

        return ['ordered', null];
    }

    /**
     * The editor data with the addresses of the dashboard: the format and the group of a row, and
     * "Create a new format".
     *
     * @param array<string, mixed> $editor
     *
     * @return array<string, mixed>
     */
    private static function addressesOfTheDashboard(array $editor): array
    {
        $urls = Container::urlBuilder();
        foreach (['formats', 'groups'] as $list) {
            foreach ($editor[$list] as $n => $entry) {
                $editor[$list][$n]['edit'] = $urls->url((string) $entry['edit'], false);
            }
        }
        $editor['create'] = $urls->url((string) $editor['create'], false);

        return $editor;
    }

    /** The options for who may change them, as Joomla's EventgalleryHelper::optionsUrl() offers them; null for anybody else. */
    private static function optionsUrl(): ?string
    {
        return OptionsScreen::may() ? Container::urlBuilder()->url(OptionsScreen::INTERNAL, false) : null;
    }

    private static function row(int $id): ?object
    {
        $db = Container::get(DatabaseInterface::class);

        return $db->setQuery($db->getQuery(true)
            ->select('*')
            ->from($db->quoteName(FormatSetRecord::TABLE))
            ->where($db->quoteName(FormatSetRecord::KEY) . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER))
            ->loadObject() ?: null;
    }
}
