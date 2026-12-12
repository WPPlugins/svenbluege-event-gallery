<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Form;

use Svenbluege\Component\Eventgallery\Site\Library\Container;

defined('ABSPATH') || exit;

/**
 * The category of an event in its form (type categoryedit, the field catid of forms/event.xml):
 * the list of CategoryField under the name of Joomla's field of com_categories. Joomla's choice
 * of a new category typed into the field (`allowAdd`) is left out: a category is made on the
 * category screen of the platform.
 *
 * A field which is not required and whose XML has no options of its own starts with the option
 * 0 "No category": Joomla's search select leaves such a field empty with its placeholder, the
 * plain select of the engine sends its first option, so "none" needs an option of its own. 0 is
 * what the row of an event holds for no category.
 */
final class CategoryeditField extends CategoryField
{
    protected $type = 'CategoryEdit';

    protected function options(): array
    {
        $options = parent::options();
        if ($this->required || $this->header !== '' || ($this->element->xpath('option') ?: []) !== []) {
            return $options;
        }

        return array_merge(self::asOptions([['0', Container::translator()->t('COM_EVENTGALLERY_EVENT_CATEGORY_NONE')]]), $options);
    }
}
