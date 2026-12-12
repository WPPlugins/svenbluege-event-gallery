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
 * The mark of a video on a thumbnail: the play glyph in the middle of the tile
 * (eg-tile__play, components/tile.less) with the words "Play video" for a screen reader, so the
 * name of the link says that the tile plays. Not the word "Video" alone: the alt text of an
 * image without a title is the name of its event, and an event called "Video" made the name
 * of the link say the same word twice (image-redundant-alt of axe). Every thumbnail which plays a video prints it
 * inside its link - the thumbnail snippets, the ajax layout, the simple thumbnails and the
 * image tag of the content plugin; the tile carries eg-tile--video. A cover of an event and
 * a thumbnail which links an event print no mark: they do not play.
 *
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration $this
 */
?><span class="eg-tile__play"><?php $this->showIcon('play'); ?><span class="eg-sr-only"><?php echo esc_html($this->t('COM_EVENTGALLERY_VIDEO_BADGE')); ?></span></span>
