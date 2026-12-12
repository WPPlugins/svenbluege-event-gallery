<?php

namespace Svenbluege\Component\Eventgallery\Site\Library\Configuration;

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('ABSPATH') || exit;

class Checkout extends Configuration
{
    const DEFAULT_MAIL_ACCENT_COLOR = '#2f6fed';

    public function doShowVat() {
        return $this->get('show_vat', 1) == 1;
    }

    public function getCheckoutDisclaimer() {
        return $this->get('checkout_disclaimer', '');
    }

    public function getCurrencySymbol() {
        return $this->get('currency_symbol', 'EUR');
    }

    public function getCurrencyCode() {
        return $this->get('currency_code', 'EUR');
    }

    public function doUseTermsAndConditionsCheckbox() {
        return $this->get('use_terms_conditions_checkbox', 1) == 1;
    }

    public function doUseAddressFieldState() {
        return $this->get('use_address_field_state', 1) == 1;
    }

    public function isAddressFieldStateMandatory() {
        return $this->get('use_address_field_state_mandatory', 0) == 1;
    }

    public function doUseAddressFieldCountry() {
        return $this->get('use_address_field_country', 1) == 1;
    }

    public function isAddressFieldCountryMandatory() {
        return $this->get('use_address_field_country_mandatory', 0) == 1;
    }

    public function getCheckoutPreselectedCountry() {
        return $this->get('checkout_preselected_country', '');
    }

    public function doEnableBusinessCustomerData() {
        return $this->get('enable_business_customer_data', 0) == 1;
    }

    public function doUseLoginForm() {
        return $this->get('use_login_form', 1) == 1;
    }

    public function doUseAddressDataFromUser() {
        return $this->get('use_address_data_from_user', 1) == 1;
    }

    /**
     * Whether the checkout asks for a phone number at all; a site which does not need one switches
     * it off and the form has one personal field less.
     */
    public function doUseAddressFieldPhone() {
        return $this->get('use_address_field_phone', 1) == 1;
    }

    public function isAddressFieldPhonenumberMandatory() {
        return $this->doUseAddressFieldPhone() && $this->get('use_address_field_phone_mandatory', 0) == 1;
    }

    /**
     * Whether the checkout offers the field for a message to the order.
     */
    public function doUseAddressFieldMessage() {
        return $this->get('use_address_field_message', 1) == 1;
    }

    public function isAddressFieldMessageMandatory() {
        return $this->doUseAddressFieldMessage() && $this->get('use_address_field_message_mandatory', 0) == 1;
    }

    public function getProtocolForIncomingRequests() {
        return $this->get('protocol_for_incoming_request', 'keep');
    }

    public function getAddressFormat() {
        return $this->get('checkout_address_format', 'default');
    }

    public function getCheckoutMerchantAddress() {
        return $this->get('checkout_merchantaddress', '');
    }

    /**
     * @return string the logo for the mails as the media field stores it, e.g.
     *                images/logo.png#joomlaImage://local-images/logo.png?width=300&height=80
     */
    public function getMailLogo() {
        return $this->get('mail_logo', '');
    }

    /**
     * The accent colour of the mails. It ends up in style attributes, so anything which is not a
     * hex colour is answered with the default.
     *
     * @return string
     */
    public function getMailAccentColor() {
        $color = trim((string)$this->get('mail_accentcolor', self::DEFAULT_MAIL_ACCENT_COLOR));

        if (preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/i', $color)) {
            return $color;
        }

        return self::DEFAULT_MAIL_ACCENT_COLOR;
    }

    public function getFooterDisclaimer() {
        return $this->get('footer_disclaimer', '');
    }

    public function getPrivacyPolicyLink() {
        return $this->get('pp_article_link', '');
    }

    public function getTermsAndConditionsLink() {
        return $this->get('tac_article_link', '');
    }

    public function getImpressLink() {
        return $this->get('impress_article_link', '');
    }

    public function doShowFileTitle($tile) {
        if (empty($tile)) {
            return false;
        }
        return $this->get('use_checkout_file_title', 0) == 1;
    }

    public function doShowFileCaption($caption) {
        if (empty($caption)) {
            return false;
        }
        return $this->get('use_checkout_file_caption', 0) == 1;
    }

    public function doShowFileDetails($title, $caption) {
        if(empty($title) && empty($caption)) {
            return false;
        }
        return $this->doShowFileTitle($title) || $this->doShowFileCaption($caption);
    }

    public function doShowFileName() {
        return $this->get('use_checkout_file_name', 1) == 1;
    }

    public function doShowNewsletterOptIn() {
        return $this->get('show_newsletter_optin', 1) == 1;}

}
