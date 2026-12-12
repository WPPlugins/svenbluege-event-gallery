<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Promotion\Discount;

use Svenbluege\Component\Eventgallery\Site\Library\LineitemContainer;
use Svenbluege\Component\Eventgallery\Site\Library\Promotion\DiscountResult;

defined('ABSPATH') || exit;

/**
 * One rule describing how a promotion reduces the price of a cart.
 */
interface DiscountInterface
{
    /**
     * Calculates the discount for the given cart or order.
     *
     * @param LineitemContainer $lineitemcontainer
     *
     * @return DiscountResult
     */
    public function calculate($lineitemcontainer);
}
