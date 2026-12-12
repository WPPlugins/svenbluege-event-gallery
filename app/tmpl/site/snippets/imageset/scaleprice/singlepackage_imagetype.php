<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('ABSPATH') || exit;

/**
 * The scale prices of a format with one package of the items of the format in the cart and a price for every further item.
 * imageset/scaleprice/default picks this snippet by the type and the scope of the format; the
 * scale prices themselves are imageset/scaleprice/block, the same for all six. The name stays
 * for the overrides of sites (until 7.0.0 each of the six printed a table of its own).
 *
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration $this
 */
$this->show('imageset/scaleprice/block');
