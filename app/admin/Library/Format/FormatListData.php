<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Administrator\Library\Format;

use Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface;
use Svenbluege\Eventgallery\Vendor\Joomla\Database\ParameterType;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Database\Localizablestring;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\FormatNames;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\ShortNumber;
use Svenbluege\Component\Eventgallery\Site\Library\ImageType;
use Svenbluege\Component\Eventgallery\Site\Library\ImageTypeGroup;
use Svenbluege\Component\Eventgallery\Site\Library\ImageTypeSet;

defined('ABSPATH') || exit;

/**
 * What the screens of the format family show besides their own rows: the formats of every
 * set in the order of the set with its fallback format, the sets which hold a format, how many
 * events and images use a set and which ones, and the grouping, order and wording of formats and
 * groups. Every lookup is one query for the whole list, never one per row. See
 * documentation_internal/concepts/format-screens.md, "The screens".
 */
class FormatListData
{
    /**
     * @var DatabaseInterface
     */
    private $db;

    public function __construct(DatabaseInterface $db)
    {
        $this->db = $db;
    }

    /**
     * The formats of every set, in the order of the set, with the fallback format marked. The
     * fallback is the format stored as the default of the set, else the first format - the same
     * rule as ImageTypeSetFactory::getDefaultImagetype(). Rows of formats which no longer exist
     * are left out.
     *
     * @return array<int, array<int, bool>> per set id: format id => whether it is the fallback
     */
    public function formatsPerSet(): array
    {
        $db = $this->db;
        $query = $db->getQuery(true)
            ->select([$db->quoteName('m.imagetypesetid'), $db->quoteName('m.imagetypeid'), $db->quoteName('m.default')])
            ->from($db->quoteName('#__eventgallery_imagetypeset_imagetype', 'm'))
            ->join('INNER', $db->quoteName('#__eventgallery_imagetype', 't'), $db->quoteName('t.id') . ' = ' . $db->quoteName('m.imagetypeid'))
            ->order([$db->quoteName('m.imagetypesetid'), $db->quoteName('m.ordering'), $db->quoteName('m.imagetypeid')]);

        return self::markFallbacks($db->setQuery($query)->loadObjectList());
    }

    /**
     * The sets which hold each format, in the order of the set list (the default set first, then
     * by ordering), with the sets in which the format is the fallback marked.
     *
     * @return array<int, list<array{id: int, name: string, fallback: bool}>> per format id
     */
    public function setsPerFormat(): array
    {
        $db = $this->db;
        $query = $db->getQuery(true)
            ->select([$db->quoteName('m.imagetypesetid'), $db->quoteName('m.imagetypeid'), $db->quoteName('m.default'), $db->quoteName('s.name')])
            ->from($db->quoteName('#__eventgallery_imagetypeset_imagetype', 'm'))
            ->join('INNER', $db->quoteName('#__eventgallery_imagetypeset', 's'), $db->quoteName('s.id') . ' = ' . $db->quoteName('m.imagetypesetid'))
            ->join('INNER', $db->quoteName('#__eventgallery_imagetype', 't'), $db->quoteName('t.id') . ' = ' . $db->quoteName('m.imagetypeid'))
            ->order([
                $db->quoteName('s.default') . ' DESC',
                $db->quoteName('s.ordering'),
                $db->quoteName('s.id'),
                $db->quoteName('m.ordering'),
                $db->quoteName('m.imagetypeid'),
            ]);
        $rows = $db->setQuery($query)->loadObjectList();

        $names = [];
        foreach ($rows as $row) {
            $names[(int)$row->imagetypesetid] = (string)$row->name;
        }

        $result = [];
        // markFallbacks() keeps the sets in the order they come, which is the order of the set list
        foreach (self::markFallbacks($rows) as $setId => $formats) {
            foreach ($formats as $formatId => $isFallback) {
                $result[$formatId][] = ['id' => $setId, 'name' => $names[$setId], 'fallback' => $isFallback];
            }
        }
        return $result;
    }

    /**
     * The sets which hold one format, for the card "Used in sets" of the format page: in the order
     * of the set list, each with whether the format is its fallback format (the stored default,
     * else the first format of the set - the rule of setsPerFormat()).
     *
     * @return list<array{id: int, name: string, fallback: bool}>
     */
    public function setsOfFormat(int $formatId): array
    {
        return $this->setsPerFormat()[$formatId] ?? [];
    }

    /**
     * How many events and how many single images name each set as their own. Events without a
     * set use the default set; they are not counted here. An image stores -1 or 0 for "the set of
     * the event".
     *
     * @return array<int, array{events: int, images: int}> per set id, only sets which are used
     */
    public function usagePerSet(): array
    {
        $result = [];
        foreach (['events' => '#__eventgallery_folder', 'images' => '#__eventgallery_file'] as $key => $table) {
            $db = $this->db;
            $query = $db->getQuery(true)
                ->select([$db->quoteName('imagetypesetid'), 'COUNT(*) AS ' . $db->quoteName('uses')])
                ->from($db->quoteName($table))
                ->where($db->quoteName('imagetypesetid') . ' > 0')
                ->group($db->quoteName('imagetypesetid'));
            foreach ($db->setQuery($query)->loadObjectList() as $row) {
                $setId = (int)$row->imagetypesetid;
                $result[$setId] = ($result[$setId] ?? ['events' => 0, 'images' => 0]);
                $result[$setId][$key] = (int)$row->uses;
            }
        }
        return $result;
    }

    /**
     * The events and the images which name one set as their own, for the card "Used by" of the set
     * page: the events by display name, and per event the number of its images which name the set.
     * Events without a set use the default set; they are not listed here.
     *
     * @return array{events: list<array{id: int, name: string}>, images: list<array{eventId: int, name: string, count: int}>}
     */
    public function usageOfSet(int $setId): array
    {
        $db = $this->db;

        $query = $db->getQuery(true)
            ->select([$db->quoteName('id'), $db->quoteName('folder'), $db->quoteName('description')])
            ->from($db->quoteName('#__eventgallery_folder'))
            ->where($db->quoteName('imagetypesetid') . ' = :setid')
            ->bind(':setid', $setId, ParameterType::INTEGER);
        $events = [];
        foreach ($db->setQuery($query)->loadObjectList() as $row) {
            $events[] = ['id' => (int)$row->id, 'name' => self::eventName($row)];
        }

        // an image names its event by the folder name; the link goes to the image list of the event
        $query = $db->getQuery(true)
            ->select([$db->quoteName('fo.id'), $db->quoteName('fo.folder'), $db->quoteName('fo.description'), 'COUNT(*) AS ' . $db->quoteName('uses')])
            ->from($db->quoteName('#__eventgallery_file', 'fi'))
            ->join('INNER', $db->quoteName('#__eventgallery_folder', 'fo'), $db->quoteName('fo.folder') . ' = ' . $db->quoteName('fi.folder'))
            ->where($db->quoteName('fi.imagetypesetid') . ' = :setid')
            ->bind(':setid', $setId, ParameterType::INTEGER)
            ->group([$db->quoteName('fo.id'), $db->quoteName('fo.folder'), $db->quoteName('fo.description')]);
        $images = [];
        foreach ($db->setQuery($query)->loadObjectList() as $row) {
            $images[] = ['eventId' => (int)$row->id, 'name' => self::eventName($row), 'count' => (int)$row->uses];
        }

        $byName = static function (array $a, array $b): int {
            return strnatcasecmp($a['name'], $b['name']) ?: (($a['id'] ?? $a['eventId']) <=> ($b['id'] ?? $b['eventId']));
        };
        usort($events, $byName);
        usort($images, $byName);

        return ['events' => $events, 'images' => $images];
    }

    /**
     * The name of an event as the event list shows it: its display name, else its folder name.
     *
     * @param object $row folder and description of #__eventgallery_folder
     */
    private static function eventName(object $row): string
    {
        $displayName = trim((string)(new Localizablestring((string)$row->description))->get());
        return $displayName !== '' ? $displayName : (string)$row->folder;
    }

    /**
     * The size of a format as the lab list reads it; for a digital format the longest edge in
     * pixels ("640 px"), 0 = "Original".
     */
    public static function sizeText(ImageType $format): string
    {
        $size = trim((string)$format->getSize());
        if ($format->isDigital() && $size === '0') {
            return Container::translator()->t('COM_EVENTGALLERY_IMAGETYPES_SIZE_ORIGINAL');
        }
        if ($format->isDigital() && ctype_digit($size)) {
            return Container::translator()->t('COM_EVENTGALLERY_IMAGETYPES_SIZE_PIXELS', $size);
        }
        return $size;
    }

    /**
     * The VAT a price includes ("incl. 19 % VAT"), or '' for a format without VAT - as the method
     * lists leave the line out at 0 %.
     */
    public static function vatText(ImageType $format): string
    {
        $taxrate = (float)$format->getTaxrate();

        return $taxrate > 0 ? Container::translator()->t('COM_EVENTGALLERY_IMAGETYPES_VAT', ShortNumber::text($taxrate)) : '';
    }

    /**
     * Marks the fallback format of every set: the first row stored as the default, else the first
     * row of the set.
     *
     * @param object[] $rows imagetypesetid, imagetypeid and default, each set in its order
     * @return array<int, array<int, bool>> per set id: format id => whether it is the fallback
     */
    public static function markFallbacks(array $rows): array
    {
        $result = [];
        $fallback = [];
        foreach ($rows as $row) {
            $setId = (int)$row->imagetypesetid;
            $formatId = (int)$row->imagetypeid;
            if (isset($result[$setId][$formatId])) {
                continue;
            }
            $result[$setId][$formatId] = false;
            if (!isset($fallback[$setId]) && (int)$row->default === 1) {
                $fallback[$setId] = $formatId;
            }
        }
        foreach ($result as $setId => $formats) {
            $result[$setId][$fallback[$setId] ?? array_key_first($formats)] = true;
        }
        return $result;
    }

    /**
     * The tabs of the format dialog for the formats of a set: one per group, in the order in which
     * a group first occurs among the formats (ImageTypeSet::groupImageTypes()), each with its formats
     * in the order of the set. Formats without a group get no tab; they are returned apart.
     *
     * @param ImageType[] $formats in the order of the set
     * @return array{tabs: list<array{group: ImageTypeGroup, formats: ImageType[]}>, withoutTab: ImageType[]}
     */
    public static function tabsOf(array $formats): array
    {
        $tabs = [];
        $withoutTab = [];
        foreach ($formats as $format) {
            $group = $format->getImageTypeGroup();
            if ($group === null) {
                $withoutTab[] = $format;
                continue;
            }
            $key = (int)$group->getId();
            if (!isset($tabs[$key])) {
                $tabs[$key] = ['group' => $group, 'formats' => []];
            }
            $tabs[$key]['formats'][] = $format;
        }
        return ['tabs' => array_values($tabs), 'withoutTab' => $withoutTab];
    }

    /**
     * The Formats column of one set in the set list: the tabs of the format dialog in their order,
     * the formats without a tab, the fallback format and how many formats are unpublished.
     *
     * @param array<int, bool> $members format id => whether it is the fallback, in the order of the set
     * @param ImageType[] $formats all formats by id
     * @return array{count: int, tabs: list<array{group: ImageTypeGroup, formats: ImageType[]}>, withoutTab: int, fallback: ImageType|null, unpublished: int}
     */
    public static function summarizeSet(array $members, array $formats): array
    {
        $ordered = [];
        $fallback = null;
        $unpublished = 0;
        foreach ($members as $formatId => $isFallback) {
            if (!isset($formats[$formatId])) {
                continue;
            }
            $format = $formats[$formatId];
            $ordered[] = $format;
            if ($isFallback) {
                $fallback = $format;
            }
            if (!$format->isPublished()) {
                $unpublished++;
            }
        }
        $tabs = self::tabsOf($ordered);

        return [
            'count' => count($ordered),
            'tabs' => $tabs['tabs'],
            'withoutTab' => count($tabs['withoutTab']),
            'fallback' => $fallback,
            'unpublished' => $unpublished,
        ];
    }

    /**
     * The formats of one group, for the card "Formats in this group" of the group page: by display
     * name, like a block of the format list.
     *
     * @param ImageType[] $formats all formats of the site
     * @return ImageType[]
     */
    public static function formatsOfGroup(array $formats, int $groupId): array
    {
        $result = [];
        foreach ($formats as $format) {
            $group = $format->getImageTypeGroup();
            if ($group !== null && (int)$group->getId() === $groupId) {
                $result[] = $format;
            }
        }
        return self::sortFormats($result);
    }

    /**
     * The tabs of the format dialog in which a group appears, for "How buyers see it" of the group
     * page: the first of the given sets whose dialog shows a tab for the group - a tab needs a
     * published format of the group in the set -, with its tabs in tab order and the group's tab
     * marked. Null when no set shows the group.
     *
     * @param ImageTypeSet[] $sets in the order to look at them, e.g. the set list (default set first)
     * @return array{set: ImageTypeSet, tabs: list<array{id: int, name: string, current: bool}>}|null
     */
    public static function dialogOfGroup(array $sets, int $groupId): ?array
    {
        foreach ($sets as $set) {
            $tabs = [];
            $found = false;
            foreach ($set->getImageTypeGroups(true) as $key => $formats) {
                $group = $key === '' || count($formats) === 0 ? null : $formats[0]->getImageTypeGroup();
                if ($group === null) {
                    // formats without a group get no tab
                    continue;
                }
                $current = (int)$group->getId() === $groupId;
                $found = $found || $current;
                $tabs[] = ['id' => (int)$group->getId(), 'name' => self::groupName($group), 'current' => $current];
            }
            if ($found) {
                return ['set' => $set, 'tabs' => $tabs];
            }
        }
        return null;
    }

    /**
     * The formats of the format list, one block per group: every group sorted by display name -
     * also a group without formats -, the formats of a group sorted by display name, and last a
     * block without a group (null) for the formats whose group is missing, only when there are any.
     *
     * @param ImageType[] $formats
     * @param ImageTypeGroup[] $groups
     * @return list<array{group: ImageTypeGroup|null, formats: ImageType[]}>
     */
    public static function groupFormats(array $formats, array $groups): array
    {
        $blocks = [];
        foreach (self::sortGroups($groups) as $group) {
            $blocks[(int)$group->getId()] = ['group' => $group, 'formats' => []];
        }
        $orphans = [];
        foreach ($formats as $format) {
            $group = $format->getImageTypeGroup();
            if ($group === null || !isset($blocks[(int)$group->getId()])) {
                $orphans[] = $format;
                continue;
            }
            $blocks[(int)$group->getId()]['formats'][] = $format;
        }

        $result = [];
        foreach ($blocks as $block) {
            $block['formats'] = self::sortFormats($block['formats']);
            $result[] = $block;
        }
        if (count($orphans) > 0) {
            $result[] = ['group' => null, 'formats' => self::sortFormats($orphans)];
        }
        return $result;
    }

    /**
     * @param ImageTypeGroup[] $groups
     * @return ImageTypeGroup[] by display name, then internal name, then id
     */
    public static function sortGroups(array $groups): array
    {
        $groups = array_values($groups);
        usort($groups, static function (ImageTypeGroup $a, ImageTypeGroup $b) {
            return self::compare(self::groupName($a), (string)$a->getName(), (int)$a->getId(), self::groupName($b), (string)$b->getName(), (int)$b->getId());
        });
        return $groups;
    }

    /**
     * @param ImageType[] $formats
     * @return ImageType[] by display name, then internal name, then id
     */
    public static function sortFormats(array $formats): array
    {
        $formats = array_values($formats);
        usort($formats, static function (ImageType $a, ImageType $b) {
            return self::compare(self::formatName($a), (string)$a->getName(), (int)$a->getId(), self::formatName($b), (string)$b->getName(), (int)$b->getId());
        });
        return $formats;
    }

    /**
     * The name a list shows for a format: its display name in the current language, or the
     * internal name when it has none.
     */
    public static function formatName(ImageType $format): string
    {
        $displayName = trim((string)$format->getDisplayName());
        return $displayName !== '' ? $displayName : (string)$format->getName();
    }

    /**
     * The name a list shows for a group: its display name, or the internal name when it has none
     * (Helper\FormatNames, which the select of the group of a format asks on every platform).
     */
    public static function groupName(ImageTypeGroup $group): string
    {
        return FormatNames::groupName($group);
    }

    /**
     * The name of a format in the label of a row action ("Select ...", "Publish ..."): the display
     * name, followed by the internal name when the two differ - two formats may share a display
     * name ("Digital Copy"), their internal names tell them apart.
     */
    public static function formatLabel(ImageType $format): string
    {
        $name = self::formatName($format);
        $internal = (string)$format->getName();
        return ($internal !== '' && $internal !== $name) ? $name . ' (' . $internal . ')' : $name;
    }

    /**
     * The names of formats listed side by side (a tab of a set, the formats of a group): the display
     * name, and the display name with the internal name where two of them share a display name.
     *
     * @param ImageType[] $formats
     * @return array<int, string> per format id
     */
    public static function distinctNames(array $formats): array
    {
        $uses = [];
        foreach ($formats as $format) {
            $name = self::formatName($format);
            $uses[$name] = ($uses[$name] ?? 0) + 1;
        }
        $result = [];
        foreach ($formats as $format) {
            $name = self::formatName($format);
            $result[(int)$format->getId()] = $uses[$name] > 1 ? self::formatLabel($format) : $name;
        }
        return $result;
    }

    private static function compare(string $nameA, string $internalA, int $idA, string $nameB, string $internalB, int $idB): int
    {
        return strnatcasecmp($nameA, $nameB) ?: (strnatcasecmp($internalA, $internalB) ?: $idA <=> $idB);
    }
}
