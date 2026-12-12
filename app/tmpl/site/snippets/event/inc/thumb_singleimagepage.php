<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */


defined('ABSPATH') || exit;

$this->link = $this->url(\Svenbluege\Component\Eventgallery\Site\Library\Helper\Route::createImageRoute(
    $this->entry->getFolderName(),
    $this->entry->getFileName(),
    $this->currentItemid,
    isset($this->category) ? $this->category->id : null
));

$this->show('event/inc/thumb_link');
