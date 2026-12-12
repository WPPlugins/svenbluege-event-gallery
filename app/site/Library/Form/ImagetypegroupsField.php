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
use Svenbluege\Component\Eventgallery\Site\Library\Factory\ImageTypeGroupFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\FormatNames;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\Route;

defined('ABSPATH') || exit;

/**
 * The group of a format (type imagetypegroups, admin/forms/imagetype.xml): the format groups by
 * their internal name, the one site owners gave them, sorted by it. A format without a group - a
 * new one, or one whose group is gone - starts with "- Select a group -" instead of an empty first
 * option, so the required field is refused until a group is chosen; a format with a group offers
 * only the groups. Each option carries the display name of its group for "How buyers see it" of
 * the format page (media/backend/js/FormatPage.js). With manage="true" a link "Manage groups" to
 * the group list stands next to the select. The Joomla field of the component is a shell over
 * markup() (concepts/format-screens.md, "The format page").
 */
final class ImagetypegroupsField extends Field
{
    protected $type = 'imagetypegroups';

    protected function control(): string
    {
        return self::markup($this->name, $this->id, $this->value, [
            'describedBy' => !empty($this->description),
            'required' => $this->required,
            'manage' => (string) $this->element['manage'] === 'true',
        ]);
    }

    /**
     * @param mixed $value the id of the group of the format
     * @param array{describedBy?: bool, required?: bool, manage?: bool} $flags whether a help names
     *        the control (`<id>-desc`), whether a group is required, and the link to the group list
     */
    public static function markup(string $name, string $id, $value, array $flags): string
    {
        $translator = Container::translator();
        $current = is_scalar($value) ? (string) $value : '';

        // by the internal name, which is what the options show
        $groups = array_values(ImageTypeGroupFactory::getInstance()->getImageTypeGroups(false));
        usort($groups, static fn ($a, $b) => strnatcasecmp((string) $a->getName(), (string) $b->getName()) ?: ((int) $a->getId() <=> (int) $b->getId()));

        $hasGroup = false;
        foreach ($groups as $group) {
            $hasGroup = $hasGroup || (string) $group->getId() === $current;
        }

        $required = !empty($flags['required']);
        $attributes = ' name="' . self::escape($name, ENT_QUOTES) . '" id="' . self::escape($id, ENT_QUOTES) . '"';
        if (!empty($flags['describedBy'])) {
            $attributes .= ' aria-describedby="' . self::escape($id, ENT_QUOTES) . '-desc"';
        }
        $attributes .= $required ? ' required' : '';

        $html = '<select class="form-select' . ($required ? ' required' : '') . '"' . $attributes . '>';
        if (!$hasGroup) {
            $html .= '<option value="" selected="selected">' . self::escape($translator->t('COM_EVENTGALLERY_IMAGETYPE_GROUP_SELECT'), ENT_QUOTES) . '</option>';
        }
        foreach ($groups as $group) {
            $selected = (string) $group->getId() === $current ? ' selected="selected"' : '';
            $html .= '<option value="' . (int) $group->getId() . '"' . $selected
                . ' data-eg-display-name="' . self::escape(FormatNames::groupName($group), ENT_QUOTES) . '">'
                . self::escape((string) $group->getName(), ENT_QUOTES) . '</option>';
        }
        $html .= '</select>';

        // the link only where the platform has the group list
        $address = empty($flags['manage']) ? '' : Container::urlBuilder()->url(Route::createBackendRoute('imagetypegroups'), false);
        if ($address === '') {
            return $html;
        }

        return '<div class="eg-form-select-link">' . $html
            . '<a href="' . self::escape($address, ENT_QUOTES) . '" data-eg-manage-groups>'
            . self::escape($translator->t('COM_EVENTGALLERY_IMAGETYPE_GROUP_MANAGE'), ENT_QUOTES) . '</a></div>';
    }
}
