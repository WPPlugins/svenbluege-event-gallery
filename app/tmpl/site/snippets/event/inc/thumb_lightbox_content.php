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
 * What stands inside the lightbox anchor of a thumbnail of a list: the picture and, on its
 * scrim, the caption (event/inc/thumb_lightbox names this snippet as the content of the anchor).
 *
 * @var \Svenbluege\Component\Eventgallery\Site\Library\View\ViewContextInterface $this
 */
$this->show('event/inc/tile_media');
$this->show('event/inc/thumbs_content');
