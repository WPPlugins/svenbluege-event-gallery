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
 * Joomla's note (type note): a heading and a text between the fields, no control. As Joomla's
 * NoteField does, the label closes the element of the label and opens one of its own with the
 * classes of the field: the heading (`heading`, h4 by default) of the label - or of `title` -,
 * then the description; both translated and printed as they are, since they come from the files
 * of the package. The label is for a screen reader only and the help is not repeated under it,
 * unless the XML says otherwise. The button which closes a note (`close`) is left out: no form of
 * ours names it.
 */
final class NoteField extends Field
{
    protected $type = 'Note';

    protected function setup(): void
    {
        $this->hiddenLabel = true;
        $this->hiddenDescription = true;
    }

    protected function control(): string
    {
        return '';
    }

    protected function labelMarkup(): string
    {
        $label = (string) $this->element['label'];
        $description = (string) $this->element['description'];
        if ($label === '' && $description === '') {
            return '';
        }

        $translator = Container::translator();
        $class = !empty($this->class) ? ' class="' . $this->class . '"' : '';
        $title = $label !== '' ? $label : (string) $this->element['title'];
        $heading = (string) $this->element['heading'] !== '' ? (string) $this->element['heading'] : 'h4';

        return '</div><div ' . $class . '>'
            . ($title !== '' ? '<' . $heading . '>' . $translator->t($title) . '</' . $heading . '>' : '')
            . ($description !== '' ? $translator->t($description) : '');
    }
}
