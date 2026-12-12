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
 * A thumbnail which links an address ($this->link: the event or the single image page): an
 * eg-tile (components/tile.less) with the link around the image, the play glyph of a video
 * and the caption, and beside the link the tick control and the corner controls, which are
 * buttons. The image is the server rendered <img> of the thumbnail ($this->showThumbnail()) with the options
 * the list set in $this->thumbnail (Helper\ThumbnailOptions). The hooks of the scripts
 * stay: .event-thumbnail on the link, .eventgallery-icon-container on the controls.
 *
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration $this
 * @var \Svenbluege\Component\Eventgallery\Site\Library\File\File $entry
 */
$eventgallery_entry = $this->entry;
$eventgallery_event = $this->config->getEvent();
?><div class="eg-tile<?php echo esc_attr($eventgallery_entry->isVideo() ? ' eg-tile--video' : '') ?>">
<a class="eg-tile__link event-thumbnail <?php echo esc_attr($this->cssClass ?? '') ?>" href="<?php echo esc_url($this->link); ?>"
   title="<?php echo esc_attr($eventgallery_entry->getPlainTextTitle($eventgallery_event->doShowImageTitle(), $eventgallery_event->doShowImageCaption())) ?>">
    <span class="eg-tile__media"><?php $this->showThumbnail($eventgallery_entry, $this->thumbnail ?? []); ?></span>
    <?php IF ($eventgallery_entry->isVideo()) { $this->show('event/inc/video_badge'); } ?>
    <?php $this->show('event/inc/thumbs_content'); ?>
</a>
<?php IF ($this->offers('cart')) { $this->show('event/inc/icon_select'); } ?>
<div class="eg-tile__controls eventgallery-icon-container"><?php $this->show('event/inc/icons'); ?></div>
</div>
