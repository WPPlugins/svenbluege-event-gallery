<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Port;

defined('ABSPATH') || exit;

/**
 * The search index of the platform: what it holds of the events and the images, so that a
 * visitor finds them with the search of the site. On Joomla it is Smart Search, whose plugins of
 * Event Gallery build the entries of an event and of its images
 * (Platform\Joomla\JoomlaSearchIndex); WordPress has nothing to index.
 *
 * The index is a side matter of a change: an error of the index never fails the change which
 * caused it. It is written to the log and counted, and the caller tells the user that the index
 * may have to be built again by hand (documentation_internal/concepts/smart-search.md).
 */
interface SearchIndexInterface
{
    /**
     * Tells the index that events or images changed, so that it builds their entries again.
     *
     * @param string $context `com_eventgallery.event` or `com_eventgallery.file`
     * @param int[]  $ids     the ids of the changed rows
     * @param int    $value   the state of the rows: 1 published, 0 not
     *
     * @return bool false when the index could not be updated; the reason is in the log
     */
    public function changeState(string $context, array $ids, int $value): bool;

    /**
     * An update of the index failed: the error is written to the general log and counted. The
     * plugins of the platform which keep the index report an error of theirs here instead of
     * throwing it, so that it fails no change of state.
     *
     * @param string $context as for changeState()
     * @param array  $ids     the ids of the changed rows
     */
    public function failed(string $context, array $ids, \Throwable $error): void;

    /**
     * How many updates of the index failed in this request so far: a caller which cannot hear
     * the answer of the plugins - Publish and Unpublish of the lists, which Joomla's AdminModel
     * hands to the plugins itself - compares it before and after its change.
     */
    public function failures(): int;
}
