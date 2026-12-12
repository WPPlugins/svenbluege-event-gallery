<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Administrator\Library\Format;

use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\ImageTypeFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\ImageTypeGroupFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\ImageTypeSetFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Format\FormatSetRecord;
use Svenbluege\Component\Eventgallery\Site\Library\ImageType;
use Svenbluege\Component\Eventgallery\Site\Library\ImageTypeGroup;

defined('ABSPATH') || exit;

/**
 * What the format set editor (media/backend/js/FormatSetEditor.js) starts from: every format of
 * the site with what a row shows, the groups, the formats of the set in their order and its
 * fallback format, and its texts. The page writes it as JSON into an attribute of the editor; the
 * script draws the blocks, the rows and the formats to add from it and posts jform[imagetypes][]
 * and jform[imagetypesdefault]. Shared code: the view of Joomla and the set screen of the
 * WordPress plugin ask it.
 * See documentation_internal/concepts/format-screens.md, "The format set page".
 */
class FormatSetEditorData
{
    /**
     * The language keys of the editor's texts, by the name the script uses (texts()).
     */
    public const TEXT_KEYS = [
        'ofFormats' => 'COM_EVENTGALLERY_IMAGETYPESET_EDITOR_OF_FORMATS',
        'noFormats' => 'COM_EVENTGALLERY_IMAGETYPESET_EDITOR_NO_FORMATS',
        'tabs' => 'COM_EVENTGALLERY_IMAGETYPESETS_SUMMARY_TABS',
        'tabs_1' => 'COM_EVENTGALLERY_IMAGETYPESETS_SUMMARY_TABS_1',
        'fallbackSummary' => 'COM_EVENTGALLERY_IMAGETYPESETS_SUMMARY_FALLBACK',
        'formats' => 'COM_EVENTGALLERY_IMAGETYPESETS_SUMMARY_FORMATS',
        'formats_1' => 'COM_EVENTGALLERY_IMAGETYPESETS_SUMMARY_FORMATS_1',
        'empty' => 'COM_EVENTGALLERY_IMAGETYPESET_EDITOR_EMPTY',
        'tabOf' => 'COM_EVENTGALLERY_IMAGETYPESET_EDITOR_TAB_OF',
        'tabUp' => 'COM_EVENTGALLERY_IMAGETYPESET_EDITOR_TAB_UP',
        'tabDown' => 'COM_EVENTGALLERY_IMAGETYPESET_EDITOR_TAB_DOWN',
        'moveUp' => 'COM_EVENTGALLERY_LIST_MOVE_UP',
        'moveDown' => 'COM_EVENTGALLERY_LIST_MOVE_DOWN',
        'noTab' => 'COM_EVENTGALLERY_IMAGETYPESET_EDITOR_NO_TAB',
        'noTabHint' => 'COM_EVENTGALLERY_IMAGETYPESET_EDITOR_NO_TAB_HINT',
        'fallback' => 'COM_EVENTGALLERY_IMAGETYPESET_EDITOR_FALLBACK',
        'makeFallback' => 'COM_EVENTGALLERY_IMAGETYPESET_EDITOR_MAKE_FALLBACK',
        'publishFirst' => 'COM_EVENTGALLERY_IMAGETYPESET_EDITOR_PUBLISH_FIRST',
        'remove' => 'COM_EVENTGALLERY_IMAGETYPESET_EDITOR_REMOVE',
        'add' => 'COM_EVENTGALLERY_IMAGETYPESET_EDITOR_ADD',
        'notInSet' => 'COM_EVENTGALLERY_IMAGETYPESET_EDITOR_NOT_IN_SET',
        'addSelected' => 'COM_EVENTGALLERY_IMAGETYPESET_EDITOR_ADD_SELECTED',
        'addHint' => 'COM_EVENTGALLERY_IMAGETYPESET_EDITOR_ADD_HINT',
        'allInSet' => 'COM_EVENTGALLERY_IMAGETYPESET_EDITOR_ALL_IN_SET',
        'create' => 'COM_EVENTGALLERY_IMAGETYPESET_EDITOR_CREATE',
        'fallbackHint' => 'COM_EVENTGALLERY_IMAGETYPESET_EDITOR_FALLBACK_HINT',
        'moved' => 'COM_EVENTGALLERY_IMAGETYPESET_EDITOR_MOVED',
        'tabMoved' => 'COM_EVENTGALLERY_IMAGETYPESET_EDITOR_TAB_MOVED',
        'removed' => 'COM_EVENTGALLERY_IMAGETYPESET_EDITOR_REMOVED',
        'added' => 'COM_EVENTGALLERY_IMAGETYPESET_EDITOR_ADDED',
        'added_1' => 'COM_EVENTGALLERY_IMAGETYPESET_EDITOR_ADDED_1',
        'nothingSelected' => 'COM_EVENTGALLERY_IMAGETYPESET_EDITOR_NOTHING_SELECTED',
        'fallbackNow' => 'COM_EVENTGALLERY_IMAGETYPESET_EDITOR_FALLBACK_NOW',
        'noFallback' => 'COM_EVENTGALLERY_IMAGETYPESET_EDITOR_NO_FALLBACK',
        'badgeDigital' => 'COM_EVENTGALLERY_IMAGETYPES_BADGE_DIGITAL',
        'badgeVideos' => 'COM_EVENTGALLERY_IMAGETYPES_BADGE_VIDEOS',
        'badgeImagesAndVideos' => 'COM_EVENTGALLERY_IMAGETYPES_BADGE_IMAGES_AND_VIDEOS',
        'badgeUnpublished' => 'JUNPUBLISHED',
        'previewFallback' => 'COM_EVENTGALLERY_IMAGETYPESET_PREVIEW_FALLBACK',
        'more' => 'COM_EVENTGALLERY_IMAGETYPESETS_MORE',
        'notShown' => 'COM_EVENTGALLERY_IMAGETYPESET_PREVIEW_NOT_SHOWN',
        'fallbackUnpublished' => 'COM_EVENTGALLERY_IMAGETYPESETS_FALLBACK_UNPUBLISHED',
        'noPublished' => 'COM_EVENTGALLERY_IMAGETYPESET_PREVIEW_NO_PUBLISHED',
        'setUnpublished' => 'COM_EVENTGALLERY_IMAGETYPESET_PREVIEW_UNPUBLISHED',
    ];

    /**
     * @param ImageType[] $formats all formats of the site, by id
     * @param ImageTypeGroup[] $groups all format groups
     * @param int[]|string[] $order the formats of the set in their order
     * @param int|string|null $fallback the fallback format as it is stored (also an unpublished one), 0 for none
     * @return array{formats: list<array>, groups: list<array{id: int, name: string, edit: string}>, order: int[], fallback: int}
     */
    public static function build(array $formats, array $groups, array $order, $fallback): array
    {
        $byId = [];
        foreach ($formats as $format) {
            $byId[(int)$format->getId()] = $format;
        }

        // the formats in the order of the format list - by group, then by display name, the
        // formats without a group last -, which is the order of "Add formats"
        $labels = FormatListData::distinctNames($byId);
        $rows = [];
        foreach (FormatListData::groupFormats(array_values($byId), $groups) as $block) {
            foreach ($block['formats'] as $format) {
                $rows[] = self::format($format, $labels[(int)$format->getId()], $block['group']);
            }
        }

        $groupRows = [];
        foreach (FormatListData::sortGroups($groups) as $group) {
            $groupRows[] = [
                'id' => (int)$group->getId(),
                'name' => FormatListData::groupName($group),
                'edit' => 'index.php?option=com_eventgallery&task=imagetypegroup.edit&id=' . (int)$group->getId(),
            ];
        }

        // formats which no longer exist are left out; the fallback is one of the set's formats
        $ids = array_values(array_filter(FormatSetRecord::formatIds($order), static fn(int $id) => isset($byId[$id])));
        $fallbackId = (int)$fallback;
        if (!in_array($fallbackId, $ids, true)) {
            $fallbackId = $ids[0] ?? 0;
        }

        return ['formats' => $rows, 'groups' => $groupRows, 'order' => $ids, 'fallback' => $fallbackId];
    }

    /**
     * What the editor of the page of a set starts from: the formats of the site, the formats of the
     * set in their order and its fallback - from the form after a save which failed (the posted
     * order), else from the database -, whether the form says Published, the address of "Create a
     * new format" and the texts. The addresses are internal ones; a platform which needs them
     * otherwise changes them.
     *
     * @param object $form the form of the page: Joomla's, or the one of the form engine
     * @param int    $id   the set; 0 for a new one
     * @return array
     */
    public static function ofTheForm(object $form, int $id): array
    {
        /** @var ImageTypeFactory $formatFactory */
        $formatFactory = ImageTypeFactory::getInstance();
        /** @var ImageTypeGroupFactory $groupFactory */
        $groupFactory = ImageTypeGroupFactory::getInstance();
        /** @var ImageTypeSetFactory $setFactory */
        $setFactory = ImageTypeSetFactory::getInstance();

        $order = [];
        $fallback = 0;
        $posted = $form->getValue('imagetypes');
        if (is_array($posted)) {
            $order = $posted;
            $fallback = (int)$form->getValue('imagetypesdefault');
        } elseif ($id > 0) {
            $order = array_keys($setFactory->getImagetypes($id));
            // the stored fallback, also an unpublished one - the page says so
            $stored = $setFactory->getDefaultImagetype($id);
            $fallback = $stored === null ? 0 : (int)$stored->getId();
        }

        $data = self::build($formatFactory->getImageTypes(false), $groupFactory->getImageTypeGroups(false), $order, $fallback);
        $data['published'] = (int)$form->getValue('published', null, 1) === 1;
        $data['create'] = 'index.php?option=com_eventgallery&task=imagetype.add';
        $data['texts'] = self::texts();

        return $data;
    }

    /**
     * The texts of the editor, translated; %s and %d are filled in by the script. A text with a
     * plural has its form for one under "<key>_1".
     *
     * @return array<string, string>
     */
    public static function texts(): array
    {
        $translator = Container::translator();

        return array_map(static fn (string $key): string => $translator->t($key), self::TEXT_KEYS);
    }

    /**
     * One format as a row of the editor shows it.
     *
     * @param ImageTypeGroup|null $group the group of the format, null when it has none or its group no longer exists
     * @return array{id: int, name: string, label: string, internal: string, size: string, price: string, vat: string, digital: bool, media: string, published: bool, group: int|null, edit: string}
     */
    public static function format(ImageType $format, string $label, ?ImageTypeGroup $group): array
    {
        $media = '';
        if ($format->supportsVideo()) {
            $media = $format->supportsImage() ? 'images-and-videos' : 'videos';
        }

        return [
            'id' => (int)$format->getId(),
            // the display name, what the buyer reads
            'name' => FormatListData::formatName($format),
            // the name in the labels of the buttons: unique on the page
            'label' => $label,
            'internal' => (string)$format->getName(),
            'size' => FormatListData::sizeText($format),
            'price' => (string)$format->getPrice(),
            'vat' => FormatListData::vatText($format),
            'digital' => (bool)$format->isDigital(),
            'media' => $media,
            'published' => (bool)$format->isPublished(),
            'group' => $group === null ? null : (int)$group->getId(),
            'edit' => 'index.php?option=com_eventgallery&task=imagetype.edit&id=' . (int)$format->getId(),
        ];
    }
}
