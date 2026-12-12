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

class Cart extends Configuration
{
    public function doUseCart() {
        return $this->get('use_cart', 1) == 1;
    }

    public function doUseCartInsideComponent() {
        return $this->get('use_cart_inside_component', 1) == 1;
    }

    const BUY_CONTROLS_SINGLE = 'single';
    const BUY_CONTROLS_SELECTION = 'selection';
    const BUY_CONTROLS_BOTH = 'both';

    /**
     * Which controls the thumbnails carry in buy mode: the cart button for
     * one image, the tick for a selection of several images, or both.
     *
     * @return string one of the BUY_CONTROLS_* constants
     */
    public function getBuyControls(): string {
        $value = (string) $this->get('cart_buy_controls', self::BUY_CONTROLS_BOTH);
        if (!in_array($value, [self::BUY_CONTROLS_SINGLE, self::BUY_CONTROLS_SELECTION, self::BUY_CONTROLS_BOTH])) {
            return self::BUY_CONTROLS_BOTH;
        }
        return $value;
    }

    /**
     * Defines if the thumbnails get a tick control in buy mode, so several
     * images can be put into the cart with one format dialog.
     */
    public function doUseImageSelection() {
        return $this->getBuyControls() != self::BUY_CONTROLS_SINGLE;
    }

    /**
     * Defines if every thumbnail gets the cart button which opens the format
     * dialog for that one image.
     */
    public function doUseSingleImageCartButton() {
        return $this->getBuyControls() != self::BUY_CONTROLS_SELECTION;
    }

    public function doShowCartConnector() {
        return $this->get('show_cart_connector', 0) == 1;
    }

    public function getCartConnectorLink() {
        return $this->get('cart_connector_link', '');
    }

    public function getCartConnectorLinkRel() {
        return $this->get('cart_connector_link_rel', 'nofollow');
    }

    /**
     * Defines if the form to enter a promotion code is shown in the cart and
     * during the checkout. Shops which only use automatic promotions do not need
     * it.
     */
    public function doShowPromotionCodeForm() {
        return $this->get('show_promotioncode_form', 1) == 1;
    }

    /** The highest number of random digits after the sequence of an order number. */
    const ORDER_NUMBER_RANDOM_DIGITS_MAX = 6;

    /**
     * How many random digits follow the sequence in a new order number, 0 (off) to
     * ORDER_NUMBER_RANDOM_DIGITS_MAX. A value outside of that range is clamped.
     */
    public function getOrderNumberRandomDigits(): int {
        return max(0, min(self::ORDER_NUMBER_RANDOM_DIGITS_MAX, (int) $this->get('order_number_random_digits', 0)));
    }

}
