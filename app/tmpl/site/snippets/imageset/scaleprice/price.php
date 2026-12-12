<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Site\Library\Pricing\ScalePriceState;

defined('ABSPATH') || exit;

/**
 * The price in the head of a format with scale prices in the format dialog
 * (imageset/imageselection/details): for a price per item which drops the price of the tier
 * the cart is in, "per item"; for packages the price of a single item, "single". The answer of
 * the cart task add2cart carries it rendered anew, so the dialog swaps it with the scale prices
 * when the quantity changes (minicart/ScalePriceView.ts).
 *
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration $this
 * @var ScalePriceState $this->scalestate
 */
$eventgallery_state = $this->scalestate;
?>
<span class="eg-format__price"><?php echo esc_html($eventgallery_state->isPackage() ? $eventgallery_state->getSinglePrice() : $eventgallery_state->getUnitPrice()) ?><small class="eg-format__price-note"><?php echo esc_html($this->t($eventgallery_state->isPackage() ? 'COM_EVENTGALLERY_SCALEPRICE_SINGLE' : 'COM_EVENTGALLERY_SCALEPRICE_PER_ITEM')) ?></small></span>
