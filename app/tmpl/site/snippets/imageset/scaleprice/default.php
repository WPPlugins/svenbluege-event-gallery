<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Site\Library\ImageType;
use Svenbluege\Component\Eventgallery\Site\Library\Manager\CartManager;
use Svenbluege\Component\Eventgallery\Site\Library\Pricing\ScalePriceState;

defined('ABSPATH') || exit;

/**
 * The scale prices of a format ($this->imagetype) in the format dialog and behind *All tiers*
 * of a cart row: one snippet per type and scope, each of which prints imageset/scaleprice/block.
 * The six names stay, so an override of one of them keeps working.
 *
 * $this->scalestate is where the format stands (Library\Pricing\ScalePriceState). The format
 * dialog and the cart set it for their image or row; without one - an override of details.php
 * from before 7.0.0 - it is the state of the format in the cart without an image.
 *
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration $this
 * @var ImageType $this->imagetype
 */

$eventgallery_imagetype = $this->imagetype;
$eventgallery_scaleprices = $eventgallery_imagetype->getScalePrices();
if (count($eventgallery_scaleprices) == 0) {
    return;
}

$eventgallery_state = $this->scalestate ?? null;
if (!$eventgallery_state instanceof ScalePriceState || $eventgallery_state->getImageType()->getId() != $eventgallery_imagetype->getId()) {
    $this->scalestate = ScalePriceState::inCart($eventgallery_imagetype, CartManager::getInstance()->cartOfTheVisitor());
}

if ($eventgallery_imagetype->getScalePriceType() == ImageType::SCALEPRICE_TYPE_PACKAGE
    && $eventgallery_imagetype->getScalePriceScope() == ImageType::SCALEPRICE_SCOPE_IMAGETYPE) {
    $this->show('imageset/scaleprice/package_imagetype');
}

if ($eventgallery_imagetype->getScalePriceType() == ImageType::SCALEPRICE_TYPE_PACKAGE
    && $eventgallery_imagetype->getScalePriceScope() == ImageType::SCALEPRICE_SCOPE_LINEITEM) {
    $this->show('imageset/scaleprice/package_lineitem');
}

if ($eventgallery_imagetype->getScalePriceType() == ImageType::SCALEPRICE_TYPE_SINGLEPACKAGE
    && $eventgallery_imagetype->getScalePriceScope() == ImageType::SCALEPRICE_SCOPE_IMAGETYPE) {
    $this->show('imageset/scaleprice/singlepackage_imagetype');
}

if ($eventgallery_imagetype->getScalePriceType() == ImageType::SCALEPRICE_TYPE_SINGLEPACKAGE
    && $eventgallery_imagetype->getScalePriceScope() == ImageType::SCALEPRICE_SCOPE_LINEITEM) {
    $this->show('imageset/scaleprice/singlepackage_lineitem');
}

if ($eventgallery_imagetype->getScalePriceType() == ImageType::SCALEPRICE_TYPE_DISCOUNT
    && $eventgallery_imagetype->getScalePriceScope() == ImageType::SCALEPRICE_SCOPE_IMAGETYPE) {
    $this->show('imageset/scaleprice/discount_imagetype');
}

if ($eventgallery_imagetype->getScalePriceType() == ImageType::SCALEPRICE_TYPE_DISCOUNT
    && $eventgallery_imagetype->getScalePriceScope() == ImageType::SCALEPRICE_SCOPE_LINEITEM) {
    $this->show('imageset/scaleprice/discount_lineitem');
}
