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
 * A thumbnail which opens the lightbox: an eg-tile (components/tile.less) with the anchor
 * of event/inc/lightbox_anchor around the image, the play glyph of a video and the
 * caption, and beside the anchor the tick control and the corner controls, which are
 * buttons. A file with an address of its own links that address instead, without controls.
 * The image is the server rendered <img> of the thumbnail ($this->showThumbnail()) with the options the
 * list set in $this->thumbnail (the sizes of the layout, lazy or eager, the position of
 * the image for its alt text; Helper\ThumbnailOptions). The hooks of the scripts stay:
 * .event-thumbnail on the anchor, .eventgallery-icon-container on the controls.
 *
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration $this
 * @var \Svenbluege\Component\Eventgallery\Site\Library\File\File $entry
 */
$eventgallery_entry = $this->entry;
$eventgallery_event = $this->config->getEvent();
$eventgallery_cssClass = 'eg-tile__link event-thumbnail ' . ($this->cssClass ?? '');
?><div class="eg-tile<?php echo esc_attr($eventgallery_entry->isVideo() ? ' eg-tile--video' : '') ?>">
<?php IF (!$eventgallery_entry->hasUrl()):
    $this->anchorGid = null;
    $this->anchorClass = $eventgallery_cssClass;
    $this->anchorAttributes = ['name' => $eventgallery_entry->getId()];
    $this->anchorContentSnippet = 'event/inc/thumb_lightbox_content';
    $this->show('event/inc/lightbox_anchor');
    // the tick belongs to the cart: a platform without a cart has no tick ($this->offers())
    if ($this->offers('cart')) {
        $this->show('event/inc/icon_select');
    }
    ?>
<div class="eg-tile__controls eventgallery-icon-container"><?php $this->show('event/inc/icons'); ?></div>
<?php ELSE: ?>
<a class="<?php echo esc_attr($eventgallery_cssClass); ?>" href="<?php echo esc_url($eventgallery_entry->getUrl()); ?>"
   title="<?php echo esc_attr($eventgallery_entry->getPlainTextTitle($eventgallery_event->doShowImageTitle(), $eventgallery_event->doShowImageCaption())) ?>">
   <?php $this->show('event/inc/tile_media'); ?>
   <?php $this->show('event/inc/thumbs_content'); ?>
</a>
<?php ENDIF; ?>
</div>
