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
 * The event page in the layout "tiles": the body of the page (event/body) with the
 * thumbnails of event/tiles_thumbnails. The name of this snippet stays for overrides.
 *
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration $this
 */
$this->thumbnailsSnippet = 'event/tiles_thumbnails';

$this->show('event/body');
