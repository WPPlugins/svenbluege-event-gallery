<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Site\Library\Helper\CartConnector;

defined('ABSPATH') || exit;
/**
 * The cart control of a thumbnail, a corner button of the eg-tile: shown when the access
 * policy lets the visitor buy the image on this page (the cart is on, the event is in the
 * shop) and the option "Cart Button" is on. The badge carries the quantity in the cart.
 * The cart connector is a link to another shop and needs no cart.
 *
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration $this
 * @var \Svenbluege\Component\Eventgallery\Site\Library\File\File $entry
 */
$eventgallery_entry = $this->entry;
// one verb for the action: "Buy image", "Buy video" for a video (the single image page says the same)
$eventgallery_buyName = $this->t($eventgallery_entry->isVideo() ? 'COM_EVENTGALLERY_PRODUCT_BUY_VIDEO' : 'COM_EVENTGALLERY_CART_ITEM_ADD2CART');
?>
<?php IF ($this->access()->canBuy($eventgallery_entry)->allowed && $this->config->getCart()->doUseSingleImageCartButton()): ?><button type="button" data-id="<?php echo esc_attr($eventgallery_entry->getCartItemId()); ?>"
        class="eg-tile__control eg-tile__control--cart eventgallery-add2cart eventgallery-openAdd2cart"
        title="<?php echo esc_attr($eventgallery_buyName) ?>"
        aria-label="<?php echo esc_attr($eventgallery_buyName) ?>"><?php $this->showIcon('cart-plus'); ?><span class="eg-badge eventgallery-add2cart-badge" hidden></span></button><?php ENDIF
?><?php IF ($eventgallery_entry->isCartable() && $this->config->getCart()->doShowCartConnector()):?><button type="button"
        data-href="<?php echo esc_url(CartConnector::getLink($eventgallery_entry)); ?>"
        class="eg-tile__control eg-tile__control--cart eventgallery-cart-connector button-cart-connector"
        title="<?php echo esc_attr($this->t('COM_EVENTGALLERY_CART_CONNECTOR')) ?>"
        aria-label="<?php echo esc_attr($this->t('COM_EVENTGALLERY_CART_CONNECTOR')) ?>"
        data-folder="<?php echo esc_attr($eventgallery_entry->getFolderName()) ?>" data-file="<?php echo esc_attr($eventgallery_entry->getFileName()); ?>"><?php $this->showIcon('cart'); ?></button><?php ENDIF
?>
