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
use Svenbluege\Component\Eventgallery\Administrator\Library\Format\FormatPageData;
use Svenbluege\Component\Eventgallery\Administrator\Library\Format\FormatToolbars;
use Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\ImageTypeFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\ImageTypeGroupFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Format\FormatRecord;
use Svenbluege\Component\Eventgallery\Site\Library\ImageType;

defined('ABSPATH') || exit;

/**
 * What the views of the format list and the format page hand their templates on WordPress - what
 * View\Imagetypes\HtmlView and View\Imagetype\HtmlView of the component hand them on Joomla: the
 * formats in one block per group with the sets each is in, whether the user may change the state,
 * the form of a format with its sets, its quantity prices and what "How buyers see it" starts
 * from, and the toolbar as the definition of the shared code (Format\FormatToolbars). The rules of
 * the record are shared code (Format\FormatRecord), which the records port asks. concepts/format-screens.md.
 */
final class FormatScreens
{
    /** The record of a format in the records port. */
    public const RECORD = 'Imagetype';

    /**
     * The list: every format in the order of its id, as Model\ImagetypesModel reads them, in one
     * block per group (FormatListData::groupFormats()), and the sets of each.
     */
    public static function list(BackendView $view): void
    {
        $formats = array_values(array_filter(ImageTypeFactory::getInstance()->getImageTypes(false), static fn ($format): bool => $format instanceof ImageType));
        usort($formats, static fn (ImageType $a, ImageType $b): int => (int) $a->getId() <=> (int) $b->getId());

        $view->items = $formats;
        $view->state = null;
        $view->groups = FormatListData::groupFormats($formats, ImageTypeGroupFactory::getInstance()->getImageTypeGroups(false));
        $view->setsPerFormat = (new FormatListData(Container::get(DatabaseInterface::class)))->setsPerFormat();
        // the toggles and Publish and Unpublish for who may change the state
        $view->canChange = Screens::may('core.edit.state');
        $view->setToolbar(FormatToolbars::list($view->canChange, $view->offers('imagetypegroups')));
    }

    /**
     * The form: the form engine over admin/forms/imagetype.xml with Joomla's form control `jform`,
     * bound with the row - or with the posted fields of a save which was refused. A new format
     * opened with "New format in this group" starts in the group of the address, when it exists
     * (FormatRecord::groupOf()). A user without core.edit.state sees Published disabled, at No on a
     * new format, as on Joomla (Model\StateFieldsTrait); the save leaves it out. The hint of the
     * price names the currency of the shop and links the options for who may change them. An id
     * nobody has leads back to the list with the note `notfound`.
     *
     * @param array<string, mixed>|null $posted the fields of a refused save
     * @param int|null                  $id     the format; null: the id of the address
     */
    public static function form(BackendView $view, ?array $posted = null, ?int $id = null): void
    {
        $id = $id ?? Screens::idOfTheRequest();
        $row = $id > 0 ? self::row($id) : null;
        if ($id > 0 && $row === null) {
            Screens::redirect(Notes::address('imagetypes', 'notfound'));
        }

        $form = WatermarkScreens::engineForm('imagetype');
        if (!Screens::may('core.edit.state')) {
            $form->setFieldAttribute('published', 'disabled', 'true');
            if ($form->getFieldAttribute('published', 'default') === '1') {
                $form->setFieldAttribute('published', 'default', '0');
            }
        }
        // "Manage groups" beside the group select only where the plugin has the screen of the groups
        if (!isset(Screens::SCREENS['imagetypegroups'])) {
            $form->setFieldAttribute('imagetypegroupid', 'manage', 'false');
        }

        $data = $posted ?? ($row !== null ? (array) $row : []);
        if ($row === null && $posted === null) {
            $group = FormatRecord::groupOf(self::groupOfTheRequest());
            if ($group !== null) {
                $data['imagetypegroupid'] = $group;
            }
        }
        $form->bind($data);
        $form->setValue('id', null, $id);
        $form->setFieldAttribute('price', 'description', self::priceHint());

        $view->form = $form;
        $view->item = $row ?? (object) ['id' => 0, 'name' => ''];
        $view->isNew = $id < 1;
        $view->state = null;
        $view->sets = $id > 0 ? (new FormatListData(Container::get(DatabaseInterface::class)))->setsOfFormat($id) : [];
        $view->hasQuantityPrices = FormatPageData::hasQuantityPrices($form->getValue('scaleprice'));
        $view->preview = FormatPageData::preview(Container::translator()->defaultTag());

        $view->setToolbar(FormatToolbars::form($view->isNew, (string) ($row->name ?? '')));
    }

    /**
     * Save as Copy of a format: the posted fields named "Print 5x7 Premium (2)" and unpublished, by
     * the rules of the record (FormatRecord::copy()).
     *
     * @param array<string, mixed> $data the filtered fields
     *
     * @return array<string, mixed>
     */
    public static function copy(array $data, int $id): array
    {
        return FormatRecord::copy($data, FormatRecord::names());
    }

    /**
     * Delete of the checked formats: each row through the records port, then its rows in the sets
     * (FormatRecord::removeFromSets()), as the model of Joomla deletes a format. An id nobody has
     * is not counted.
     *
     * @param int[] $ids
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
            FormatRecord::removeFromSets($id);
            $deleted++;
        }

        return ['deleted', $deleted];
    }

    /**
     * The hint of the price: per image, in the currency of the shop, which the options change - a
     * link to them for who may change them, the words alone for anyone else, as Joomla's view writes
     * it (EventgalleryHelper::optionsLink()).
     */
    private static function priceHint(): string
    {
        $translator = Container::translator();
        $words = esc_html($translator->t('COM_EVENTGALLERY_IMAGETYPE_OPTIONS_CHECKOUT'));
        $options = OptionsScreen::may()
            ? '<a href="' . esc_url(Container::urlBuilder()->url(OptionsScreen::INTERNAL, false)) . '">' . $words . '</a>'
            : $words;

        return $translator->t('COM_EVENTGALLERY_IMAGETYPE_PRICE_DESCRIPTION', esc_html((string) Main::getInstance()->getCheckout()->getCurrencyCode()), $options);
    }

    /** The group the address names (`imagetypegroupid`, "New format in this group"); 0 for none. */
    private static function groupOfTheRequest(): int
    {
        $group = filter_input(INPUT_GET, 'imagetypegroupid', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return \is_int($group) ? $group : 0;
    }

    private static function row(int $id): ?object
    {
        $db = Container::get(DatabaseInterface::class);

        return $db->setQuery($db->getQuery(true)
            ->select('*')
            ->from($db->quoteName(FormatRecord::TABLE))
            ->where($db->quoteName(FormatRecord::KEY) . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER))
            ->loadObject() ?: null;
    }
}
