<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Administrator\Library\Backend;

use Svenbluege\Component\Eventgallery\Site\Library\Container;

defined('ABSPATH') || exit;

/**
 * The texts a screen built from the batch run panel needs in the browser, as one JSON value for
 * its `data-i18n` attribute: the texts of the panel itself and the ones the screen adds, each
 * translated through the translator port. So no screen can forget a text of the panel, and the
 * three maintenance screens give the same texts on Joomla and in the WordPress plugin. The
 * template prints the value through attr(). See documentation_internal/concepts/
 * maintenance-screens.md, "The parts".
 */
final class BatchTexts
{
    /**
     * The strings BatchRun.vue, BatchItemList.vue and BatchItem.vue look up.
     *
     * A text with a count comes with its _1 text for one, which plural() of
     * Sprintf.js picks in the browser the way Text::plural() does on the server.
     */
    public const PANEL_KEYS = [
        'COM_EVENTGALLERY_BATCHRUN_START',
        'COM_EVENTGALLERY_BATCHRUN_STOP',
        'COM_EVENTGALLERY_BATCHRUN_CHECK_ALL',
        'COM_EVENTGALLERY_BATCHRUN_CHECK_NONE',
        'COM_EVENTGALLERY_BATCHRUN_PROGRESS_LABEL',
        'COM_EVENTGALLERY_BATCHRUN_NOTHING_TO_DO',
        'COM_EVENTGALLERY_BATCHRUN_STOPPED',
        'COM_EVENTGALLERY_BATCHRUN_LOADING',
        'COM_EVENTGALLERY_BATCHRUN_CONFIRM',
        'COM_EVENTGALLERY_BATCHRUN_SUMMARY',
        'COM_EVENTGALLERY_BATCHRUN_SUMMARY_WITH_FAILURES',
        'COM_EVENTGALLERY_BATCHRUN_STATUS_PENDING',
        'COM_EVENTGALLERY_BATCHRUN_STATUS_RUNNING',
        'COM_EVENTGALLERY_BATCHRUN_STATUS_DONE',
        'COM_EVENTGALLERY_BATCHRUN_STATUS_FAILED',
        'COM_EVENTGALLERY_BATCHRUN_STATUS_WARNING',
        'COM_EVENTGALLERY_BATCHRUN_SEARCH',
        'COM_EVENTGALLERY_BATCHRUN_FILTER',
        'COM_EVENTGALLERY_BATCHRUN_FILTER_ALL',
        'COM_EVENTGALLERY_BATCHRUN_SORT',
        'COM_EVENTGALLERY_BATCHRUN_SHOWING',
        'COM_EVENTGALLERY_BATCHRUN_NO_MATCH',
        'COM_EVENTGALLERY_BATCHRUN_ITEM_PROGRESS',
        'COM_EVENTGALLERY_BATCHRUN_ITEM_PROGRESS_1',
        'COM_EVENTGALLERY_BATCHRUN_ITEM_IMAGES',
        'COM_EVENTGALLERY_BATCHRUN_ITEM_IMAGES_1',
        'COM_EVENTGALLERY_BATCHRUN_N_EVENTS',
        'COM_EVENTGALLERY_BATCHRUN_N_EVENTS_1',
        'COM_EVENTGALLERY_BATCHRUN_N_IMAGES',
        'COM_EVENTGALLERY_BATCHRUN_N_IMAGES_1',
    ];

    /**
     * The texts of the panel and of the screen, by their keys, each key once.
     *
     * @param string[] $keys the language keys of the screen
     *
     * @return string the JSON object key => text, not escaped
     */
    public static function json(array $keys = []): string
    {
        $translator = Container::translator();
        $translated = [];
        foreach (array_unique(array_merge(self::PANEL_KEYS, $keys)) as $key) {
            $translated[$key] = $translator->t((string) $key);
        }

        return (string) json_encode($translated);
    }
}
