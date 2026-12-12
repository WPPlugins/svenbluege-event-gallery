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
 * A price list with one format: the format with its quantity, like a list of several
 * (imageset/imageselection/details). The dialog is fetched with a GET and changes nothing;
 * + puts the image into the cart by POST with the form token, as in every format dialog.
 * Until the review of #1894 this snippet put the image into the cart while it was rendered.
 *
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration $this
 */

$this->show('imageset/imageselection/details');
