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
 * The paging below a list of events: the paging of event/inc/paging_bottom, printed whenever
 * the page has a pagination. The name of this snippet stays for overrides.
 *
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration $this
 */
$this->pagingAlways = true;

$this->show('event/inc/paging_bottom');

$this->pagingAlways = false;
