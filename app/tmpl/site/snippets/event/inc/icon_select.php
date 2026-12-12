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
 * The tick control which puts a thumbnail into the selection for the
 * format dialog of several images: the eg-tile__select button of the tile,
 * shown while the buy mode is active; the script handles the click.
 *
 * The control sits beside the thumbnail link, not inside it and not in the
 * corner controls, so it stays visible on touch devices where the controls
 * only appear on hover. Thumbnails which link to an event instead of
 * an image (thumb_event) do not get it: they stand for a folder, not a file.
 * The access policy says whether the visitor may buy the image on this page.
 *
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration $this
 * @var \Svenbluege\Component\Eventgallery\Site\Library\File\File $entry
 */
$eventgallery_entry = $this->entry;
?>
<?php IF ($this->access()->canBuy($eventgallery_entry)->allowed && $this->config->getCart()->doUseImageSelection()): ?><button type="button"
        class="eg-tile__select eventgallery-select-toggle"
        data-id="<?php echo esc_attr($eventgallery_entry->getCartItemId()); ?>"
        data-folder="<?php echo esc_attr($eventgallery_entry->getFolderName()); ?>"
        data-file="<?php echo esc_attr($eventgallery_entry->getFileName()); ?>"
        role="checkbox" aria-checked="false"
        title="<?php echo esc_attr($this->t('COM_EVENTGALLERY_CART_SELECT_IMAGE')) ?>"
        aria-label="<?php echo esc_attr($this->t('COM_EVENTGALLERY_CART_SELECT_IMAGE')) ?>"><?php $this->showIcon('check', 'eg-icon--sm'); ?></button><?php ENDIF ?>
