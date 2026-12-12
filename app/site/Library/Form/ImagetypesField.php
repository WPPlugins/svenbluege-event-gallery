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
use Svenbluege\Component\Eventgallery\Site\Library\Factory\ImageTypeSetFactory;
use Svenbluege\Component\Eventgallery\Site\Library\ImageTypeSet;

defined('ABSPATH') || exit;

/**
 * The formats of a format set (type imagetypes, admin/forms/imagetypeset.xml): a list of several
 * values with every format, the formats of the set of the form's id selected first in the order
 * of the set, then the rest. It is the page without JavaScript only: the editor of the set
 * (media/backend/js/FormatSetEditor.js) replaces it and posts the same values. The Joomla field
 * of the component is a shell over markup().
 */
final class ImagetypesField extends Field
{
    protected $type = 'imagetypes';

    protected function control(): string
    {
        return self::markup($this->name, $this->id, self::idOfTheForm($this->form));
    }

    /**
     * @param mixed $setId the id of the format set of the form; 0 for a new one
     */
    public static function markup(string $name, string $id, $setId): string
    {
        $formats = ImageTypeFactory::getInstance()->getImageTypes(false);
        $set = self::setOf($setId);

        $html = '<select size="' . count($formats) . '" class="form-select" multiple name="' . $name . '" id="' . $id . '">';
        if ($set !== null) {
            foreach ($set->getImageTypes() as $format) {
                $html .= '<option selected="selected" value="' . (int) $format->getId() . '">' . self::escape((string) $format->getName(), ENT_QUOTES) . '</option>';
            }
        }
        foreach ($formats as $format) {
            if ($set !== null && $set->getImageType($format->getId()) != null) {
                continue;
            }
            $html .= '<option value="' . (int) $format->getId() . '">' . self::escape((string) $format->getName(), ENT_QUOTES) . '</option>';
        }

        return $html . '</select>';
    }

    /**
     * The format set of an id as the field reads it: none for the id 0 of a new set, and none for
     * an id no set has (the factory throws for a missing row; the old Joomla field let that end
     * the page).
     *
     * @param mixed $setId
     */
    public static function setOf($setId): ?ImageTypeSet
    {
        // loosely, as the Joomla field compared it: "0" and 0 are a new set
        if ($setId === null || is_array($setId) || is_object($setId) || $setId == 0) {
            return null;
        }

        try {
            return ImageTypeSetFactory::getInstance()->getImagetypesetById($setId);
        } catch (\InvalidArgumentException $missing) {
            return null;
        }
    }

    /**
     * The value of the field id of the form a field belongs to; null without a form or without
     * such a field.
     *
     * @return mixed
     */
    public static function idOfTheForm(?Form $form)
    {
        $field = $form !== null ? $form->getField('id') : false;

        return $field === false ? null : $field->value;
    }
}
