<?php 
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
defined('ABSPATH') || exit;

/**
 * The information block of the ajax layout: the head of the event (event/inc/header) without
 * the paging, as the layout loads every image at once.
 *
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration $this
 */
$this->headerPaging = false;

$this->show('event/inc/header');

$this->headerPaging = true;
