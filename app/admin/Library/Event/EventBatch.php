<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Administrator\Library\Event;

use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Exception\TranslatedException;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FolderFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\ImageTypeSetFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\WatermarkFactory;

defined('ABSPATH') || exit;

/**
 * The batch dialog of the event list, on every platform: what the fields `batch[...]` mean, and
 * the write of what they chose to the checked events. Only what the site owner chooses is
 * written; everything else keeps its value.
 *
 * - **category_id**: a move into that category (a copy of an event would need a folder of its
 *   own), only a category of the platform (the taxonomy store);
 * - **tags** with **tags_action** `add` (the default) or `remove`: one tag of the platform, added
 *   to the events or taken from them; their other tags stay;
 * - **imagetypeset**: `''` keeps the sets, `0` is "Default set (X)" - the events have no set of
 *   their own, as the event form stores it -, a whole number is that set;
 * - **watermark**: `''` keeps, `-1` is the default watermark - the events have no watermark of
 *   their own -, a whole number is that watermark;
 * - **usergroup_action** `keep` (the default) or `replace` with **usergroup[]**: the groups are
 *   written only with replace, and only keys of groups the platform has (the groups port);
 * - **password** and **password_remove**: the box wins and removes the passwords, then a typed
 *   password, else nothing; a typed "-" is a password like any other.
 *
 * A value which is no such value is no choice. Nothing chosen is "insufficient information",
 * and nothing is written. A format set or a watermark which no record has - a form from before
 * its delete - makes the whole batch "insufficient information": an event must not point to a
 * record which is not there. The events are named by whole numbers, each once, without 0
 * (ids()); an id no event has is skipped. Each event is stored through the records port - with
 * the rules and hooks of its record, the protection files of its folder among them - and the
 * tag through the taxonomy store. The caller checks who may run the batch and says it to the
 * search of the platform when changesTheSearchIndex() says so. See
 * documentation_internal/concepts/event-screens.md, "The batch dialog".
 */
final class EventBatch
{
    /**
     * @param array<string, mixed> $commands     the fields batch[...] of the dialog
     * @param int[]|null           $formatSetIds the ids of the format sets; null asks the factory
     * @param int[]|null           $watermarkIds the ids of the watermarks; null asks the factory
     */
    public function __construct(
        private readonly array $commands,
        private ?array $formatSetIds = null,
        private ?array $watermarkIds = null
    ) {
    }

    /**
     * The checked events as whole numbers above 0, each once, in their order: an id which is no
     * whole number ("12abc", "1.5", an array) names no event.
     *
     * @param array<int|string, mixed> $ids
     * @return int[]
     */
    public static function ids(array $ids): array
    {
        $whole = [];
        foreach ($ids as $id) {
            if (\is_int($id)) {
                $id = (string)$id;
            }
            if (\is_string($id) && preg_match('/^[0-9]{1,10}$/', $id) && (int)$id > 0) {
                $whole[] = (int)$id;
            }
        }

        return array_values(array_unique($whole));
    }

    /** The category the events move into; null for none, or for a number which is no category of the platform. */
    public function category(): ?int
    {
        $id = self::wholeNumber($this->commands['category_id'] ?? null);
        if ($id === null || $id < 1) {
            return null;
        }

        return \in_array($id, array_column(Container::taxonomyStore()->categories(), 'id'), true) ? $id : null;
    }

    /** The tag which is added or taken; null for none, or for a number which is no tag of the platform. */
    public function tag(): ?int
    {
        $id = self::wholeNumber($this->commands['tags'] ?? null);
        if ($id === null || $id < 1) {
            return null;
        }

        return \in_array($id, array_column(Container::taxonomyStore()->tags(), 'id'), true) ? $id : null;
    }

    /** Whether the tag is taken from the events instead of added to them. */
    public function removesTheTag(): bool
    {
        return ($this->commands['tags_action'] ?? 'add') === 'remove';
    }

    /** The format set: 0 for the default set, a set which exists, or null to keep the sets. */
    public function formatSet(): ?int
    {
        $id = $this->chosenFormatSet();

        return $id === null || $id === 0 || \in_array($id, $this->formatSetIds(), true) ? $id : null;
    }

    /** The watermark: 0 for the default watermark (no watermark of its own), a watermark which exists, or null to keep them. */
    public function watermark(): ?int
    {
        $id = $this->chosenWatermark();

        return $id === null || $id === 0 || \in_array($id, $this->watermarkIds(), true) ? $id : null;
    }

    /**
     * Whether the dialog names a format set or a watermark which no record has. The batch then
     * writes nothing, and the list shows the note of "insufficient information".
     */
    public function namesAMissingRecord(): bool
    {
        return ($this->chosenFormatSet() !== null && $this->formatSet() === null)
            || ($this->chosenWatermark() !== null && $this->watermark() === null);
    }

    /**
     * The user groups which replace the groups of the events: none while usergroup_action says
     * keep (or is missing), else the chosen keys of groups the platform has, each once.
     *
     * @return string[]
     */
    public function userGroups(): array
    {
        if (($this->commands['usergroup_action'] ?? 'keep') !== 'replace') {
            return [];
        }

        $chosen = isset($this->commands['usergroup']) && \is_array($this->commands['usergroup']) ? $this->commands['usergroup'] : [];
        $chosen = array_filter($chosen, static fn ($key): bool => \is_string($key) || \is_int($key));
        $known = array_map('strval', array_column(Container::groups()->all(), 'id'));

        return array_values(array_unique(array_filter(array_map('strval', $chosen), static fn (string $key): bool => \in_array($key, $known, true))));
    }

    /**
     * The password: '' when "Remove the password" is ticked, the typed password, or null when the
     * passwords stay as they are.
     */
    public function password(): ?string
    {
        if (!empty($this->commands['password_remove'])) {
            return '';
        }

        $password = isset($this->commands['password']) && \is_string($this->commands['password']) ? $this->commands['password'] : '';

        return $password === '' ? null : $password;
    }

    /**
     * The columns of an event the batch writes, by what was chosen.
     *
     * @return array<string, int|string>
     */
    public function columns(): array
    {
        $columns = [];
        if (($category = $this->category()) !== null) {
            $columns['catid'] = $category;
        }
        if (($groups = $this->userGroups()) !== []) {
            $columns['usergroupids'] = implode(',', $groups);
        }
        if (($password = $this->password()) !== null) {
            $columns['password'] = $password;
        }
        if (($watermark = $this->watermark()) !== null) {
            $columns['watermarkid'] = $watermark;
        }
        if (($set = $this->formatSet()) !== null) {
            $columns['imagetypesetid'] = $set;
        }

        return $columns;
    }

    /**
     * Whether the dialog chose anything at all, and nothing which is not there; else it is
     * "insufficient information".
     */
    public function choosesSomething(): bool
    {
        return !$this->namesAMissingRecord() && ($this->columns() !== [] || $this->tag() !== null);
    }

    /**
     * Whether the search of the platform has to hear of the events afterwards: the category,
     * the user groups and the password decide what it lists, and the batch stores the events
     * without a save of a form.
     */
    public function changesTheSearchIndex(): bool
    {
        return $this->category() !== null || $this->userGroups() !== [] || $this->password() !== null;
    }

    /**
     * Writes what was chosen to the events of the ids which exist.
     *
     * @param array<int|string, mixed> $ids the checked events, as the form posted them
     * @return int[] the events which were written
     *
     * @throws \RuntimeException with a sentence for the site owner when the platform refused to
     *         store an event or the tag; the events before it keep the change
     */
    public function run(array $ids): array
    {
        if (!$this->choosesSomething()) {
            return [];
        }
        $events = EventStates::existing(self::ids($ids));
        if ($events === []) {
            return [];
        }
        $columns = $this->columns();

        if ($columns !== []) {
            $records = Container::records();
            foreach ($events as $id) {
                if ($records->save('Folder', ['id' => $id] + $columns) === false) {
                    throw new TranslatedException('JERROR_AN_ERROR_HAS_OCCURRED');
                }
            }
        }

        if (($tag = $this->tag()) !== null) {
            Container::taxonomyStore()->tagEvents($tag, $events, $this->removesTheTag());
        }
        FolderFactory::clear();

        return $events;
    }

    /** The format set as the dialog posted it: 0 for the default, a whole number, or null to keep. */
    private function chosenFormatSet(): ?int
    {
        return self::wholeNumber($this->commands['imagetypeset'] ?? null);
    }

    /** The watermark as the dialog posted it: 0 for the default (-1 in the form), a number above 0, or null to keep. */
    private function chosenWatermark(): ?int
    {
        $value = $this->commands['watermark'] ?? null;
        if ($value === '-1' || $value === -1) {
            return 0;
        }
        $id = self::wholeNumber($value);

        return $id !== null && $id > 0 ? $id : null;
    }

    /** @return int[] the ids of every format set, published or not */
    private function formatSetIds(): array
    {
        return $this->formatSetIds ??= array_map('intval', array_keys(ImageTypeSetFactory::getInstance()->getImageTypeSets(false)));
    }

    /** @return int[] the ids of every watermark, published or not */
    private function watermarkIds(): array
    {
        return $this->watermarkIds ??= array_map('intval', array_keys(WatermarkFactory::getInstance()->getWatermarks(false)));
    }

    /** A whole number of 0 or more, as a form posts it; null for anything else ('' included). */
    private static function wholeNumber(mixed $value): ?int
    {
        if (\is_int($value)) {
            return $value >= 0 ? $value : null;
        }

        return \is_string($value) && preg_match('/^[0-9]{1,10}$/', $value) ? (int)$value : null;
    }
}
