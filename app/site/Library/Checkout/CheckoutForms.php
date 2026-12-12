<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Checkout;

use Svenbluege\Component\Eventgallery\Site\Library\Common\GeoObjects;
use Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main;
use Svenbluege\Component\Eventgallery\Site\Library\Form\SiteForms;
use Svenbluege\Component\Eventgallery\Site\Library\Form\SiteFormsInterface;

defined('ABSPATH') || exit;

/**
 * The four forms of the change page of the checkout, as the options of the checkout shape them: a
 * field the site does not ask for is not in the form (not shown, not checked, not stored), a field
 * the site makes mandatory is required.
 */
final class CheckoutForms
{
    /** @var SiteFormsInterface */
    private $forms;

    public function __construct(?SiteFormsInterface $forms = null)
    {
        $this->forms = $forms ?? new SiteForms();
    }

    /** The data of the buyer next to an address: email, phone, message. */
    public function userData(): object
    {
        return $this->configureUserForm($this->forms->form('userdata'));
    }

    /** The data of the buyer without an address (a shipping which needs none): with the name. */
    public function userDataWithName(): object
    {
        return $this->configureUserForm($this->forms->form('userdata_withname'));
    }

    /**
     * @param string $country the country the request sent for the address; '' for none (the page
     *                        is rendered)
     */
    public function billingAddress(string $country = ''): object
    {
        $form = $this->addressForm('billing', $country);
        if (!self::checkout()->doEnableBusinessCustomerData()) {
            $form->removeField('billing_taxid');
        }

        return $form;
    }

    public function shippingAddress(string $country = ''): object
    {
        return $this->addressForm('shipping', $country);
    }

    private function configureUserForm(object $form): object
    {
        $checkout = self::checkout();
        if (!$checkout->doUseAddressFieldPhone()) {
            $form->removeField('phone');
        }
        if (!$checkout->doUseAddressFieldMessage()) {
            $form->removeField('message');
        }
        if ($checkout->isAddressFieldPhonenumberMandatory()) {
            $form->setFieldAttribute('phone', 'required', 'true');
        }
        if ($checkout->isAddressFieldMessageMandatory()) {
            $form->setFieldAttribute('message', 'required', 'true');
        }

        return $form;
    }

    private function addressForm(string $type, string $country): object
    {
        $checkout = self::checkout();
        $form = $this->forms->form($type . 'address');

        if (!$checkout->doEnableBusinessCustomerData()) {
            $form->removeField($type . '_companyname');
        }
        if ($checkout->isAddressFieldCountryMandatory()) {
            $form->setFieldAttribute($type . '_country', 'required', 'true');
        }
        if ($checkout->isAddressFieldStateMandatory() && $this->countryHasStates($country)) {
            $form->setFieldAttribute($type . '_state', 'required', 'true');
        }
        if (!$checkout->doUseAddressFieldState()) {
            $form->removeField($type . '_state');
        }
        if (!$checkout->doUseAddressFieldCountry()) {
            $form->removeField($type . '_country');
        }

        return $form;
    }

    /**
     * Whether the country of the address has states to choose from. The change page hides the
     * state of a country without states (checkout/change_country.js), so the state is only asked
     * for where there is one to choose; until 7.0.0 a site which made the state mandatory left a
     * buyer from such a country with "N/A" and an error. Without a country - the page is
     * rendered, or the country field is switched off - the state stays as the option says.
     */
    private function countryHasStates(string $country): bool
    {
        if ($country === '' || !self::checkout()->doUseAddressFieldCountry()) {
            return true;
        }
        $states = GeoObjects::getStates(true);

        return !empty($states[$country]);
    }

    private static function checkout(): \Svenbluege\Component\Eventgallery\Site\Library\Configuration\Checkout
    {
        return Main::getInstance()->getCheckout();
    }
}
