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

defined('ABSPATH') || exit;

/**
 * The tags of an event (type tag, the field tags of forms/event.xml): a list - of several values
 * where the XML says `multiple` - whose options are the ones of the XML followed by the published
 * tags of the taxonomy store (Backend\ListFilterOptions, kind `tag`). A value written as "2,5,4"
 * or as one number is read as the list of those ids, as Joomla's tag field reads it. Joomla's
 * search over the network (`mode="ajax"`) and a new tag typed into the field are left out: a tag
 * is made on the tag screen of the platform.
 *
 * The control is a plain select, the platform's own: Joomla prints its fancy select there, and
 * the parity test compares every other property (architecture/form-engine.md, "The controls").
 */
final class TagField extends ListField
{
    protected $type = 'Tag';

    protected function control(): string
    {
        if (\is_string($this->value) && $this->value !== '') {
            $this->value = explode(',', $this->value);
        } elseif (\is_int($this->value)) {
            $this->value = [$this->value];
        }

        return parent::control();
    }

    protected function options(): array
    {
        $options = parent::options();
        foreach (ListFilterOptions::current()->options('tag') as $option) {
            $options[] = [$option['value'], (string) $option['text'], 'disable' => false, 'class' => '', 'onclick' => ''];
        }

        return $options;
    }
}
