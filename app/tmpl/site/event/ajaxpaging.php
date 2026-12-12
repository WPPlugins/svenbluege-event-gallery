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
 * The layout "ajaxpaging" of an event, as a menu item chooses it: the event page (event/page)
 * with the body event/ajaxpaging.
 *
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration $this
 */
$this->bodySnippet = 'event/ajaxpaging';

$this->show('event/page');
