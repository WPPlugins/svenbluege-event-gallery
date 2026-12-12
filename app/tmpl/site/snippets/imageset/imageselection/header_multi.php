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
 * Head of the format dialog for several images (eg-dialog__header): a strip
 * with the first thumbnails, the number of images in the title which names
 * the dialog, the description of the price list and the close button. The
 * description of the price list is a text of the site owner (richText()).
 *
 * @var \Svenbluege\Component\Eventgallery\Site\View\Cart\RawView $this
 * @var \Svenbluege\Component\Eventgallery\Site\Library\File\File[] $this->files
 */

$eventgallery_entries = $this->files;
$eventgallery_maxThumbs = 6;
$eventgallery_description = $this->imageset != null ? (string) $this->imageset->getDescription() : '';
?>

<div class="eg-dialog__header">
    <div class="eg-dialog__heading">
        <div class="eg-dialog__strip">
            <?php foreach (array_slice($eventgallery_entries, 0, $eventgallery_maxThumbs) as $eventgallery_entry): ?>
                <img class="eg-dialog__strip-image" src="<?php echo esc_url($eventgallery_entry->getThumbUrl(96, 96, true)) ?>" alt="">
            <?php endforeach; ?>
            <?php IF (count($eventgallery_entries) > $eventgallery_maxThumbs): ?>
                <span class="eg-dialog__strip-more">+<?php echo esc_html(count($eventgallery_entries) - $eventgallery_maxThumbs) ?></span>
            <?php ENDIF; ?>
        </div>
        <h2 class="eg-title" id="eg-format-dialog-title"><?php echo esc_html($this->plural('COM_EVENTGALLERY_IMAGESET_MULTI_HEADLINE', count($eventgallery_entries))) ?></h2>
        <p class="eg-dialog__note">
            <?php IF (!empty($eventgallery_description)): ?>
                <?php echo wp_kses_post($eventgallery_description); ?>
            <?php ELSE: ?>
                <?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGESET_MULTI_TEXT')) ?>
            <?php ENDIF; ?>
        </p>
    </div>
    <button type="button" class="eg-btn eg-btn--quiet eg-btn--icon eg-dialog__close eventgallery-close-overlay"
            aria-label="<?php echo esc_attr($this->t('COM_EVENTGALLERY_PRODUCT_BUY_IMAGES_CLOSE_DESCRIPTION')) ?>"
    ><?php $this->showIcon('close'); ?></button>
</div>
