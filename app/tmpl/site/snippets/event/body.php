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
 * The body of an event page: the head of the event (event/inc/header), the buy bar, the
 * thumbnails in the layout the caller names and the paging below them. The four named
 * snippets of the layouts (event/imagelist, grid, tiles, square) set $this->thumbnailsSnippet
 * and render this; until 7.0.0 each of them was a copy of it which differed in that one name.
 * The buy bar belongs to the cart, a control a platform may not have ($this->offers()).
 *
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration $this
 * @var string $this->thumbnailsSnippet the snippet of the thumbnails, e.g. event/grid_thumbnails
 */
?>

<div id="event" class="event">
    <?php $this->show('event/inc/header'); ?>

    <?php IF ($this->offers('cart')) { $this->show('imageset/orderimages'); } ?>

    <?php $this->show($this->thumbnailsSnippet ?? 'event/imagelist_thumbnails'); ?>

    <?php $this->show('event/inc/paging_bottom'); ?>
</div>
