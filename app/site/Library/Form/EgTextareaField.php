<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Form;

use Svenbluege\Component\Eventgallery\Site\Library\Container;

defined('ABSPATH') || exit;

/**
 * The text area of the forms of the frontend (type egtextarea): the classes of the XML and
 * nothing else - what site/src/Field/egtextarea.php prints.
 */
final class EgTextareaField extends Field
{
    protected $type = 'egtextarea';

    protected function control(): string
    {
        $element = $this->element;
        $placeholder = $element['placeholder'] ? (string) $element['placeholder'] : '';
        $placeholder = $this->translateLabel ? Container::translator()->t($placeholder) : $placeholder;

        $rows = $element['rows'] ? ' rows="' . (int) (string) $element['rows'] . '"' : '';
        $cols = $element['cols'] ? ' cols="' . (int) (string) $element['cols'] . '"' : '';
        $maxLength = $element['maxlength'] ? ' maxlength="' . (int) (string) $element['maxlength'] . '"' : '';
        $class = $element['class'] ? ' class="' . (string) $element['class'] . '"' : '';
        $readonly = ((string) $element['readonly'] == 'true') ? ' readonly="readonly"' : '';
        $disabled = ((string) $element['disabled'] == 'true') ? ' disabled="disabled"' : '';
        $required = $this->required ? ' required="required" aria-required="true"' : '';
        $id = $element['id'] ? (string) $element['id'] : $this->id;
        $dataAttributes = $this->renderDataAttributes();
        $dataAttributes = $dataAttributes !== '' ? ' ' . $dataAttributes : '';
        $describedBy = $this->description && Container::translator()->t($this->description) !== '' ? ' aria-describedby="' . $id . '-desc"' : '';

        return '<textarea name="' . $this->name . '" id="' . $id . '"'
            . ' placeholder="' . self::escape($placeholder) . '"'
            . $class . $rows . $cols . $maxLength . $readonly . $disabled . $required . $describedBy . $dataAttributes . '>'
            . self::escape($this->value)
            . '</textarea>';
    }
}
