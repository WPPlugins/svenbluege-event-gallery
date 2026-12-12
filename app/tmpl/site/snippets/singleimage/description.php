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
 * The card with the words about an image: the title, the caption, the EXIF data and the
 * file name as the options of the event show them, and the hits of the image when the caller
 * hands them over. The single image page prints it as the caption of its figure, the page a
 * shared link opens (singleimage/minipage.php) above its image; both print nothing when there
 * is nothing to say. Until 7.0.0 the two pages carried a copy each
 * (singleimage/default_image_description.php).
 *
 * The words stand here as markup, each value through its context (concepts/output-contract.md):
 * the title and the caption are texts of an editor, the name of an EXIF value, the value and
 * the file name are texts. It is the markup File::getLightBoxTitle() returns as a string for
 * the lightbox, which takes its title as the value of an attribute (File::getTitle() is the
 * same string; OutputContractPagesTest holds the two equal).
 *
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration $this
 * @var \Svenbluege\Component\Eventgallery\Site\Library\File\File $this->file
 * @var string|null $this->descriptionTag the element of the card: "figcaption" inside a figure, "div" (the default) elsewhere
 * @var int|null $this->descriptionHits the hits of the image, or null to leave them out
 */
$eventgallery_image = $this->file;
$eventgallery_event = $this->config->getEvent();
$eventgallery_title = $eventgallery_event->doShowImageTitle() && !empty($eventgallery_image->getFileTitle()) ? $eventgallery_image->getFileTitle() : '';
$eventgallery_caption = $eventgallery_event->doShowImageCaption() && !empty($eventgallery_image->getFileCaption()) ? $eventgallery_image->getFileCaption() : '';
$eventgallery_exif = $eventgallery_event->doShowExif() ? $eventgallery_image->getExifItems() : [];
$eventgallery_showName = $eventgallery_event->doShowImageFilename();
$eventgallery_hits = $this->descriptionHits ?? null;
$eventgallery_tag = ($this->descriptionTag ?? 'div') === 'figcaption' ? 'figcaption' : 'div';

if ($eventgallery_title === '' && $eventgallery_caption === '' && $eventgallery_exif === [] && !$eventgallery_showName && $eventgallery_hits === null) {
    return;
}
?>
<?php IF ($eventgallery_tag === 'figcaption'): ?><figcaption class="eg-card eg-singleimage__description">
<?php ELSE: ?><div class="eg-card eg-singleimage__description">
<?php ENDIF ?>
    <div class="eg-card__body">
        <?php IF ($eventgallery_title !== ''): ?><div class="img-caption img-caption-part1"><?php echo wp_kses_post($eventgallery_title); ?></div><?php ENDIF;
        IF ($eventgallery_caption !== ''): ?><div class="img-caption img-caption-part2"><?php echo wp_kses_post($eventgallery_caption); ?></div><?php ENDIF;
        IF ($eventgallery_exif !== []): ?><dl class="img-exif"><?php FOREACH ($eventgallery_exif as $eventgallery_key => $eventgallery_value): ?><div class="img-exif__item"><dt class="eg-sr-only"><?php echo esc_html($this->t($eventgallery_key)); ?></dt><dd><?php echo esc_html($eventgallery_value); ?></dd></div><?php ENDFOREACH ?></dl><?php ENDIF;
        IF ($eventgallery_showName): ?><div class="img-id"><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGE_ID') . ' ' . $eventgallery_image->getFileName()); ?></div><?php ENDIF ?>
        <?php IF ($eventgallery_hits !== null): ?>
            <p class="eg-singleimage__hits singleimage-hits"><?php echo esc_html($this->t('COM_EVENTGALLERY_SINGLEIMAGE_HITS')); ?> <?php echo esc_html((int) $eventgallery_hits); ?></p>
        <?php ENDIF ?>
    </div>
<?php IF ($eventgallery_tag === 'figcaption'): ?></figcaption>
<?php ELSE: ?></div>
<?php ENDIF ?>
