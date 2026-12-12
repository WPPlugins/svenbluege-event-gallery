<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Form;

use Svenbluege\Component\Eventgallery\Site\Library\Common\GeoObjects;
use Svenbluege\Component\Eventgallery\Site\Library\Container;

defined('ABSPATH') || exit;

/**
 * The state of an address (type states): the published states of every country as an optgroup
 * `<id>_<country code>`, after the group "N/A" - what site/src/Field/states.php prints. The
 * script of the change page keeps the group of the chosen country.
 */
final class StatesField extends Field
{
    protected $type = 'states';

    protected function control(): string
    {
        $attributes = ['class' => trim('eg-select ' . $this->class)];
        if ((string) $this->element['autocomplete'] !== '') {
            $attributes['autocomplete'] = (string) $this->element['autocomplete'];
        }
        if ($this->required) {
            $attributes['required'] = 'required';
        }
        if ($this->description && Container::translator()->t($this->description) !== '') {
            $attributes['aria-describedby'] = $this->id . '-desc';
        }

        $groups = ['N/A' => ['id' => $this->id . '_nocountry', 'label' => 'N/A', 'options' => [['', 'N/A']]]];
        foreach (GeoObjects::getStates(true) as $countryCode => $states) {
            $countryName = GeoObjects::getCountryName($countryCode);
            $groups[$countryName] = ['id' => $this->id . '_' . $countryCode, 'label' => $countryName, 'options' => []];
            foreach ($states as $state) {
                $text = (string) $state->statename;
                $groups[$countryName]['options'][] = [(string) $state->statecode, trim($text) !== '' ? $text : (string) $state->statecode];
            }
        }

        return SelectMarkup::groupedList($this->name, $this->id, SelectMarkup::attributes($attributes), array_values($groups), $this->value);
    }
}
