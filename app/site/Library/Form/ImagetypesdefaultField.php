<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Form;

use Svenbluege\Component\Eventgallery\Site\Library\Factory\ImageTypeFactory;

defined('ABSPATH') || exit;

/**
 * The fallback format of a format set (type imagetypesdefault, admin/forms/imagetypeset.xml): a
 * select of every format, the fallback of the set of the form's id selected. It is the page
 * without JavaScript only, as the list of the formats (ImagetypesField). The Joomla field of the
 * component is a shell over markup().
 */
final class ImagetypesdefaultField extends Field
{
    protected $type = 'imagetypesdefault';

    protected function control(): string
    {
        return self::markup($this->name, $this->id, ImagetypesField::idOfTheForm($this->form));
    }

    /**
     * @param mixed $setId the id of the format set of the form; 0 for a new one
     */
    public static function markup(string $name, string $id, $setId): string
    {
        $set = ImagetypesField::setOf($setId);
        $default = $set !== null && $set->getDefaultImageType() ? $set->getDefaultImageType()->getId() : -1;

        $html = '<select class="form-select" name="' . $name . '" id="' . $id . '">';
        foreach (ImageTypeFactory::getInstance()->getImageTypes(false) as $format) {
            $selected = $format->getId() == $default ? 'selected="selected"' : '';
            $html .= '<option ' . $selected . ' value="' . (int) $format->getId() . '">' . self::escape((string) $format->getName(), ENT_QUOTES) . '</option>';
        }

        return $html . '</select>';
    }
}
