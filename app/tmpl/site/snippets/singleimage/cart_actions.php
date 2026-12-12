<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
use Svenbluege\Component\Eventgallery\Site\Library\Helper\CartConnector;

defined('ABSPATH') || exit;

/**
 * The two cart actions in the toolbar of the single image page: the cart connector - the link
 * to the product page of another shop, when the options name one - and the button which opens
 * the format dialog. They stood in singleimage/default.php until the page kept the output
 * contract; the page shows them where the platform has a cart (the control "cart" of
 * $this->offers()), so a platform without one carries neither this snippet nor the class
 * behind the connector.
 *
 * The white space around the two is the white space the page printed, which is why the first
 * tag follows the closing PHP tag at once and the file ends inside its last line.
 *
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration $this
 * @var \Svenbluege\Component\Eventgallery\Site\Library\File\File $this->file the image
 */
$eventgallery_image = $this->file;
?>
<?php IF ($this->folder->isCartable() && $this->config->getCart()->doShowCartConnector()): ?>
                <a href="<?php echo esc_url(CartConnector::getLink($eventgallery_image)); ?>"
                   class="eg-btn eg-btn--secondary eg-btn--icon button-cart-connector" title="<?php echo esc_attr($this->t('COM_EVENTGALLERY_CART_CONNECTOR')) ?>" aria-label="<?php echo esc_attr($this->t('COM_EVENTGALLERY_CART_CONNECTOR')) ?>"
                   data-folder="<?php echo esc_attr($eventgallery_image->getFolderName()) ?>"
                   data-file="<?php echo esc_attr($eventgallery_image->getFileName()); ?>"><?php $this->showIcon('cart'); ?></a>
            <?php ENDIF ?>

            <?php IF ($this->access()->canBuy($eventgallery_image)->allowed): ?>
                <?php // the glyph of every control which opens the format dialog (concepts/frontend-design.md, "Icons") ?>
                <button type="button" data-id="<?php echo esc_attr($eventgallery_image->getCartItemId()); ?>" class="eg-btn eg-btn--primary eventgallery-openAdd2cart"><?php $this->showIcon('cart-plus'); ?> <?php echo esc_html($this->t($eventgallery_image->isVideo() ? 'COM_EVENTGALLERY_PRODUCT_BUY_VIDEO' : 'COM_EVENTGALLERY_PRODUCT_BUY_IMAGE')) ?></button>
            <?php ENDIF ?>
