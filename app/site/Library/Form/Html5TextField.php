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
 * The input of the forms of the frontend (type html5text): the input type of the XML
 * (`inputtype`: text, email, tel), the classes of the XML and nothing else, what the browser may
 * fill in and the help linked by aria-describedby - what site/src/Field/html5text.php prints.
 */
final class Html5TextField extends Field
{
    protected $type = 'html5text';

    protected function control(): string
    {
        $element = $this->element;
        $placeholder = $element['placeholder'] ? (string) $element['placeholder'] : '';
        $placeholder = self::escape($this->translateLabel ? Container::translator()->t($placeholder) : $placeholder);

        $inputtype = $element['inputtype'] ? (string) $element['inputtype'] : 'text';
        $size = $element['size'] ? ' size="' . (int) (string) $element['size'] . '"' : '';
        $maxLength = $element['maxlength'] ? ' maxlength="' . (int) (string) $element['maxlength'] . '"' : '';
        $class = $element['class'] ? ' class="' . (string) $element['class'] . '"' : '';
        $readonly = ((string) $element['readonly'] == 'true') ? ' readonly="readonly"' : '';
        $disabled = ((string) $element['disabled'] == 'true') ? ' disabled="disabled"' : '';
        $required = $this->required ? ' required="required" aria-required="true"' : '';
        $onchange = $element['onchange'] ? ' onchange="' . (string) $element['onchange'] . '"' : '';
        $id = $element['id'] ? (string) $element['id'] : $this->id;
        $autocomplete = $element['autocomplete'] ? ' autocomplete="' . self::escape((string) $element['autocomplete']) . '"' : '';
        $describedBy = $this->description && Container::translator()->t($this->description) !== '' ? ' aria-describedby="' . $id . '-desc"' : '';
        // the field class puts a space in front of what already starts with one
        $dataAttributes = $this->renderDataAttributes();
        $dataAttributes = $dataAttributes !== '' ? ' ' . $dataAttributes : '';

        return '<input placeholder="' . $placeholder . '" type="' . $inputtype . '" name="' . $this->name . '" id="'
            . $id . '"' . ' value="'
            . self::escape($this->value) . '"' . $class . $size . $disabled . $readonly . $required
            . $onchange . $maxLength . $autocomplete . $describedBy . $dataAttributes . '/>';
    }
}
