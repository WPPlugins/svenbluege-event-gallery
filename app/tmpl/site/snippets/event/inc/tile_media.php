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
 * The picture of an eg-tile: the thumbnail in its media box and, for a video, the play mark.
 * It is what stands inside the lightbox anchor of a thumbnail (event/inc/lightbox_anchor shows
 * the snippet $this->anchorContentSnippet names) - of the simple thumbnails and the image of a
 * content tag, of the ajax layout -, and the picture of a thumbnail which links another
 * address.
 *
 * @var \Svenbluege\Component\Eventgallery\Site\Library\View\ViewContextInterface $this
 * @var \Svenbluege\Component\Eventgallery\Site\Library\File\File $entry the file ($this->entry)
 * @var array $this->thumbnail the options of the thumbnail (Helper\ThumbnailOptions)
 */
$eventgallery_entry = $this->entry;
?><span class="eg-tile__media"><?php $this->showThumbnail($eventgallery_entry, $this->thumbnail ?? []); ?></span><?php
if ($eventgallery_entry->isVideo()) {
    $this->show('event/inc/video_badge');
}
