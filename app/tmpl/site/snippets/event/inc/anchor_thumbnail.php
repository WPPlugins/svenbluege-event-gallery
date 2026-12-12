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
 * The thumbnail alone as the content of a lightbox anchor: the big image of the single image
 * page, which is no tile.
 *
 * @var \Svenbluege\Component\Eventgallery\Site\Library\View\ViewContextInterface $this
 * @var \Svenbluege\Component\Eventgallery\Site\Library\File\File $this->entry the file
 * @var array $this->thumbnail the options of the thumbnail (Helper\ThumbnailOptions)
 */
$this->showThumbnail($this->entry, $this->thumbnail ?? []);
