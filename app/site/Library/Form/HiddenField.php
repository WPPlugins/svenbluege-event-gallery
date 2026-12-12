<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Form;

defined('ABSPATH') || exit;

/**
 * Joomla's hidden field (type hidden): the layout joomla.form.field.hidden. The field is hidden,
 * so a template prints only its control.
 */
final class HiddenField extends Field
{
    protected $type = 'Hidden';

    protected function control(): string
    {
        return "<input\n"
            . "    type=\"hidden\"\n"
            . '    name="' . $this->name . "\"\n"
            . '    id="' . $this->id . "\"\n"
            . '    value="' . self::escape($this->value) . "\"\n"
            . '    ' . (!empty($this->class) ? ' class="' . $this->class . '"' : '')
            . ($this->disabled ? ' disabled' : '')
            . ($this->onchange ? ' onchange="' . $this->onchange . '"' : '')
            . $this->renderDataAttributes() . ">\n";
    }
}
