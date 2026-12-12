<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Administrator\Library\Event;

use Svenbluege\Component\Eventgallery\Administrator\Library\Backend\ListFilterOptions;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\ImageTypeSetFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\WatermarkFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Form\WatermarkField;

defined('ABSPATH') || exit;

/**
 * The options of the fields of the batch dialog of the event list (the snippets
 * events/batch/<field>), on every platform: the categories and the tags of the taxonomy store,
 * the format sets and the watermarks of their factories, the groups of the groups port. Each
 * option is a value and its words as Joomla's select of the same field wrote them, with the `- `
 * of a level in front of a category, a tag or a group below the top. See
 * documentation_internal/concepts/event-screens.md, "The batch dialog".
 */
final class EventBatchOptions
{
    /**
     * The categories a move can go to: published and unpublished, in the order of the tree, as
     * the category filter of the list lists them.
     *
     * @return array<int, array{value: string, text: string}>
     */
    public static function categories(): array
    {
        return self::plain(ListFilterOptions::current()->options('category'));
    }

    /**
     * The published tags, in the order of the tree.
     *
     * @return array<int, array{value: string, text: string}>
     */
    public static function tags(): array
    {
        return self::plain(ListFilterOptions::current()->options('tag'));
    }

    /** The name of the default format set, for "Default set (X)"; null while there is no published one. */
    public static function defaultFormatSet(): ?string
    {
        $default = ImageTypeSetFactory::getInstance()->getDefaultImageTypeSet(true);

        return $default !== null ? (string)$default->getName() : null;
    }

    /**
     * The published format sets.
     *
     * @return array<int, array{value: string, text: string}>
     */
    public static function formatSets(): array
    {
        $sets = [];
        foreach (ImageTypeSetFactory::getInstance()->getImageTypeSets(true) as $set) {
            $sets[] = ['value' => (string)(int)$set->getId(), 'text' => (string)$set->getName()];
        }

        return $sets;
    }

    /** The words of the option -1: the default watermark, or "No watermark" (Form\WatermarkField::defaultOptionText()). */
    public static function defaultWatermark(): string
    {
        return WatermarkField::defaultOptionText(WatermarkFactory::getInstance()->getDefaultWatermark());
    }

    /**
     * Every watermark, published or not, in their order.
     *
     * @return array<int, array{value: string, text: string}>
     */
    public static function watermarks(): array
    {
        $watermarks = [];
        foreach (WatermarkFactory::getInstance()->getWatermarks(false) as $watermark) {
            $watermarks[] = ['value' => (string)(int)$watermark->getId(), 'text' => (string)$watermark->getName()];
        }

        return $watermarks;
    }

    /**
     * Every group of the platform (the groups port): on Joomla the user groups, the Super Users
     * included, with the `- ` of their level; on WordPress the roles.
     *
     * @return array<int, array{value: string, text: string}>
     */
    public static function groups(): array
    {
        $groups = [];
        foreach (Container::groups()->all() as $group) {
            $groups[] = ['value' => (string)$group['id'], 'text' => str_repeat('- ', max(0, (int)$group['level'])) . $group['title']];
        }

        return $groups;
    }

    /**
     * @param array<int, array<string, mixed>> $options options of ListFilterOptions with a text
     * @return array<int, array{value: string, text: string}>
     */
    private static function plain(array $options): array
    {
        return array_map(static fn(array $option): array => ['value' => (string)$option['value'], 'text' => (string)($option['text'] ?? '')], $options);
    }
}
