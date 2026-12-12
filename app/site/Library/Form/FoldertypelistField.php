<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Form;

defined('ABSPATH') || exit;

/**
 * The default kind of storage of a new event in the options (type foldertypelist): a select of
 * the kinds this installation offers (FoldertypeField::installed(): on WordPress Local only), the
 * one of the value selected. The Joomla field of the component is a shell over markup().
 */
final class FoldertypelistField extends Field
{
    protected $type = 'foldertypelist';

    protected function control(): string
    {
        return self::markup($this->name, $this->id, $this->value);
    }

    /**
     * @param mixed $value the id of the kind of storage
     */
    public static function markup(string $name, string $id, $value): string
    {
        $html = '<select class="form-select custom-select" name="' . $name . '" id="' . $id . '">';
        foreach (FoldertypeField::installed() as $foldertype) {
            $selected = $value == $foldertype->getId() ? 'selected="selected"' : '';
            $html .= '<option ' . $selected . ' value="' . (int) $foldertype->getId() . '">'
                . htmlspecialchars((string) $foldertype->getDisplayName(), ENT_COMPAT, 'UTF-8') . '</option>';
        }

        return $html . '</select>';
    }
}
