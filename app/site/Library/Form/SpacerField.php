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
 * Joomla's spacer (type spacer): a line (`hr="true"`) or a text between the fields, written as
 * Joomla's SpacerField writes its label - the spans around it and, for a text, a label with the
 * id `<id>-lbl` and the help as the content of a popover; the control is a blank. The control
 * group carries the class field-spacer. The texts come from the files of the package and are
 * printed as Joomla prints them; the help is escaped, as there.
 */
final class SpacerField extends Field
{
    protected $type = 'Spacer';

    protected function control(): string
    {
        return ' ';
    }

    public function renderField(array $options = []): string
    {
        $options['class'] = empty($options['class']) ? 'field-spacer' : $options['class'] . ' field-spacer';

        return parent::renderField($options);
    }

    protected function labelMarkup(): string
    {
        $class = !empty($this->class) ? ' class="' . $this->class . '"' : '';
        $html = '<span class="spacer"><span class="before"></span><span' . $class . '>';

        if ((string) $this->element['hr'] === 'true') {
            $html .= '<hr' . $class . '>';
        } else {
            $translator = Container::translator();
            $text = (string) $this->element['label'] !== '' ? (string) $this->element['label'] : (string) $this->element['name'];
            $text = $this->translateLabel ? $translator->t($text) : $text;

            $labelClass = !empty($this->description) ? 'hasPopover' : '';
            $labelClass = $this->required ? $labelClass . ' required' : $labelClass;

            $label = '<label id="' . $this->id . '-lbl" class="' . $labelClass . '"';
            if (!empty($this->description)) {
                $label .= ' title="' . self::escape(trim($text, ':')) . '"';
                $label .= ' data-bs-content="' . self::escape($this->translateDescription ? $translator->t($this->description) : $this->description) . '"';
            }
            $html .= $label . '>' . $text . '</label>';
        }

        return $html . '</span><span class="after"></span></span>';
    }
}
