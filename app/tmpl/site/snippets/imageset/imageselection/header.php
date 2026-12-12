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
 * Head of the format dialog for one image (eg-dialog__header): the preview,
 * the title which names the dialog, the description of the price list and
 * the close button. The description of the price list is a text of the site owner
 * (richText()).
 *
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration $this
 * @var \Svenbluege\Component\Eventgallery\Site\Library\File\File $this->file
 */

$eventgallery_entry = $this->file;
$eventgallery_description = (string) $this->imageset->getDescription();
?>

<div class="eg-dialog__header">
    <?php /* a plain tag: getThumbImgTag() would size the image inline, the preview takes its size from the dialog */ ?>
    <img class="eg-dialog__preview" src="<?php echo esc_url($eventgallery_entry->getThumbUrl(150, 150, true)) ?>" alt="">

    <div class="eg-dialog__heading">
        <h2 class="eg-title" id="eg-format-dialog-title"><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGESET_HEADLINE')) ?></h2>
        <p class="eg-dialog__note">
            <?PHP IF (!empty($eventgallery_description)):?>
                <?php echo wp_kses_post($eventgallery_description); ?>
            <?PHP ELSE: ?>
                <?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGESET_PRICES')) ?>
            <?PHP ENDIF; ?>
        </p>
    </div>
    <button type="button" class="eg-btn eg-btn--quiet eg-btn--icon eg-dialog__close eventgallery-close-overlay"
            aria-label="<?php echo esc_attr($this->t('COM_EVENTGALLERY_PRODUCT_BUY_IMAGES_CLOSE_DESCRIPTION')) ?>"
    ><?php $this->showIcon('close'); ?></button>
</div>
