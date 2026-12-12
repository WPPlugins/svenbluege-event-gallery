<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Form;

use Svenbluege\Component\Eventgallery\Administrator\Library\Backend\ListFilterOptions;
use Svenbluege\Component\Eventgallery\Site\Library\Container;

defined('ABSPATH') || exit;

/**
 * A filter of the event list and of the image list (type eventsfilter, forms/filter_events.xml,
 * forms/filter_files.xml): a list whose options are the ones of the XML followed by the ones of
 * its `kind` (Backend\ListFilterOptions) - the sources, the format sets, the accounts, the tags of
 * the taxonomy store. The Joomla field of the component asks the same class, so both platforms
 * print the same options; for the kind `tag` it keeps Joomla's own list. See
 * documentation_internal/architecture/form-engine.md, "The controls".
 */
final class EventsfilterField extends ListField
{
    protected $type = 'eventsfilter';

    protected function options(): array
    {
        $options = parent::options();
        $kind = (string) $this->element['kind'];
        if (!\in_array($kind, ListFilterOptions::KINDS, true)) {
            return $options;
        }

        $translator = Container::translator();
        foreach (ListFilterOptions::current()->options($kind) as $option) {
            $text = isset($option['key']) ? $translator->t($option['key'], ...$option['args']) : (string) $option['text'];
            $options[] = [$option['value'], $text, 'disable' => false, 'class' => '', 'onclick' => ''];
        }

        return $options;
    }
}
