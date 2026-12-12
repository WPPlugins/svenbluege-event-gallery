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
use Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main;
use Svenbluege\Component\Eventgallery\Site\Library\Container;

defined('ABSPATH') || exit;

/**
 * The country of an address (type countries): every country of GeoObjects in the order of its
 * name, the country of the address or else the one the options preselect - what
 * site/src/Field/countries.php prints.
 */
final class CountriesField extends Field
{
    protected $type = 'countries';

    protected function control(): string
    {
        $selected = $this->value;
        if (empty($selected)) {
            $selected = Main::getInstance()->getCheckout()->getCheckoutPreselectedCountry();
        }

        $options = [];
        foreach (GeoObjects::getCountries() as $code => $name) {
            // keyed by the name, as the field class keys them
            $options[$name] = [$code, $name];
        }

        $attributes = !empty($this->class) ? ' class="' . $this->class . '"' : '';
        $attributes .= !empty($this->size) ? ' size="' . $this->size . '"' : '';
        $attributes .= $this->required ? ' required aria-required="true"' : '';
        $attributes .= $this->onchange ? ' onchange="' . $this->onchange . '"' : '';
        $autocomplete = (string) $this->element['autocomplete'];
        $attributes .= $autocomplete !== '' ? ' autocomplete="' . self::escape($autocomplete) . '"' : '';
        $attributes .= $this->description && Container::translator()->t($this->description) !== '' ? ' aria-describedby="' . $this->id . '-desc"' : '';

        return SelectMarkup::list($this->name, $this->id, trim($attributes), array_values($options), $selected);
    }
}
