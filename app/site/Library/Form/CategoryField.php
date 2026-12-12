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
 * A category of Event Gallery (type category, the category filter of the event list): a list
 * whose options are the ones of the XML followed by the categories of the taxonomy store
 * (Backend\ListFilterOptions, kind `category`) - published and unpublished, in the order of the
 * tree, "- " per level. The attributes of Joomla's field which choose the categories
 * (`extension`, `published`, `addfieldprefix`) are not read: the store holds the categories of
 * Event Gallery only.
 *
 * The control is a plain select, the platform's own: Joomla prints its own field there, and the
 * parity test compares every other property (architecture/form-engine.md, "The controls").
 */
class CategoryField extends ListField
{
    protected $type = 'Category';

    protected function options(): array
    {
        $options = parent::options();
        foreach (ListFilterOptions::current()->options('category') as $option) {
            $options[] = [$option['value'], (string) $option['text'], 'disable' => false, 'class' => '', 'onclick' => ''];
        }

        return $options;
    }
}
