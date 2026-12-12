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
 * The title, the caption and the file name of an image: as the caption of an eg-tile on the
 * scrim over the photo (inside the link of the tile), or, when the layout says so
 * ($this->captionOverlay = false, the tiles layout and the tiles of the plugin), as the calm body
 * of the card below the tile - a small title of two lines at most, the caption muted below it in
 * three. Below a tile a caption which only repeats the title is printed once
 * (File::getCaptionBesideTitle(); the lightbox keeps both). On the scrim the texts lie inside the
 * link of the image, whose alt is the title (else the caption): a text which only repeats the alt
 * is aria-hidden (File::repeatsAltText()), so the name of the link says it once and not twice
 * (axe image-redundant-alt; until the maintainer's answer 34 an image with a title and no caption
 * gave the link the title twice), and the lightbox reads its alt there.
 * The title of an image is no heading of the page (a paragraph; until 7.0.0 an h2 of the
 * template's size in every tile), see concepts/frontend-lists.md, "Headings".
 *
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration $this
 */
$eventgallery_entry = $this->entry;
$eventgallery_overlay = $this->captionOverlay ?? true;
$eventgallery_title = (string) $eventgallery_entry->getFileTitle();
// below a tile the caption which repeats the title goes, on the scrim it stays (see above)
$eventgallery_caption = $eventgallery_overlay ? (string) $eventgallery_entry->getFileCaption() : $eventgallery_entry->getCaptionBesideTitle();
IF ($this->showContent==true && ($eventgallery_title !== '' || $eventgallery_caption !== '' || $this->config->getEvent()->doShowImageFilename())):?>
<?php IF ($eventgallery_overlay):
    // a text which only repeats the alt of the image (the title, or the caption of an image without
    // a title) is hidden from a screen reader, so the name of the link says it once
    $eventgallery_position = $this->thumbnail['position'] ?? null;
    $eventgallery_count = $this->thumbnail['count'] ?? null;
    $eventgallery_hidden = static fn (string $eventgallery_text): bool => $eventgallery_entry->repeatsAltText($eventgallery_text, $eventgallery_position, $eventgallery_count);
?>
<span class="eg-tile__caption">
    <?php IF ($eventgallery_title !== ''): ?><span class="eg-tile__caption-title"<?php IF ($eventgallery_hidden($eventgallery_title)): ?> aria-hidden="true"<?php ENDIF ?>><?php echo wp_kses_post($eventgallery_title) ?></span><?php ENDIF ?>
    <?php IF ($eventgallery_caption !== ''): ?><span class="eg-tile__caption-text"<?php IF ($eventgallery_hidden($eventgallery_caption)): ?> aria-hidden="true"<?php ENDIF ?>><?php echo wp_kses_post($eventgallery_caption) ?></span><?php ENDIF ?>
    <?php IF ($this->config->getEvent()->doShowImageFilename()): ?><span class="eg-tile__caption-text"><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGE_ID')); ?> <?php echo esc_html($eventgallery_entry->getFileName()) ?></span><?php ENDIF ?>
</span>
<?php ELSE: ?>
<div class="eg-tile-text">
    <?php IF ($eventgallery_title !== ''): ?><p class="eg-tile-text__title"><?php echo wp_kses_post($eventgallery_title) ?></p><?php ENDIF ?>
    <?php IF ($eventgallery_caption !== ''): ?><p class="eg-tile-text__text"><?php echo wp_kses_post($eventgallery_caption) ?></p><?php ENDIF ?>
    <?php IF ($this->config->getEvent()->doShowImageFilename()): ?><p class="eg-tile-text__note"><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGE_ID')); ?> <?php echo esc_html($eventgallery_entry->getFileName()) ?></p><?php ENDIF ?>
</div>
<?php ENDIF ?>
<?php ENDIF ?>
