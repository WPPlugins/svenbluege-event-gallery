<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Site\Library\Helper\LightboxCaption;
use Svenbluege\Component\Eventgallery\Site\Library\ImageLineitem;
use Svenbluege\Component\Eventgallery\Site\Library\View\Attributes;

defined('ABSPATH') || exit;
/**
 * The line items of a cart or an order as a list which cannot be changed: the review of the
 * checkout, the confirmation, the order page and the order mails. Every item is an
 * eg-cart-row card with the thumbnail, the details of the image and the format, the
 * quantity and the format, and the price. The thumbnail is the cart thumbnail of the site,
 * or the thumbnail of the order mails (the mailthumb route with the token of the order)
 * when $this->lineitemThumb is "order" - order/lineitems sets that. Until 7.0.0 the two
 * were copies. The price per item is the one which applied (ImageLineitem::getPricePerItem());
 * until 7.0.0 it was the price of the format, also where the scale prices had lowered the total.
 *
 * The thumbnails are written out here, the anchor of the lightbox of the cart as in cart/lineitem
 * and the <img> of the order from the list of File::getOrderThumbAttributes() (File::getCartThumb()
 * and getOrderThumb() are the twins which return the markup as a string). The names of the
 * formats are texts, the descriptions of a format and the title and caption of an image are texts of
 * the site owner (richText()); the note of the buyer is a text with its line breaks, as it was typed (Attributes::typed()).
 *
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration $this
 */
$eventgallery_orderThumb = ($this->lineitemThumb ?? 'cart') === 'order';
?>

<div class="cart-items">
    <?php foreach ($this->lineitemcontainer->getLineItems() as $eventgallery_lineitem) :
        /** @var ImageLineitem $lineitem */
        $eventgallery_imageType = $eventgallery_lineitem->getImageType();
        $eventgallery_entry = $eventgallery_lineitem->getFile();
        $eventgallery_formatName = $eventgallery_imageType != null ? $eventgallery_imageType->getDisplayName() : 'n/a';
        ?>
        <div class="eg-card eg-cart-row cart-item">
            <div class="eg-cart-row__grid">
                <div class="eg-cart-row__thumb"><div class="eg-tile"><?php IF ($eventgallery_entry != null && $eventgallery_orderThumb): ?><img<?php $this->showAttributes($eventgallery_entry->getOrderThumbAttributes($eventgallery_lineitem)); ?>><?php ELSEIF ($eventgallery_entry != null): ?><a class="eg-tile__link item-image" href="<?php echo esc_url($eventgallery_entry->getImageUrl(null, null, true)) ?>"
                    title="<?php echo esc_attr($eventgallery_formatName) ?>"
                    data-title="<?php echo esc_attr(LightboxCaption::text($eventgallery_formatName)) ?>"
                    data-pid="<?php echo esc_attr($eventgallery_entry->getId()) ?>" data-width="<?php echo esc_attr($eventgallery_entry->getLightboxImageWidth()) ?>" data-height="<?php echo esc_attr($eventgallery_entry->getLightboxImageHeight()) ?>"
                    data-gid="cart"
                    data-lineitem-id="<?php echo esc_attr($eventgallery_lineitem->getId()) ?>"
                    data-eg-lightbox="cart"> <?php $this->showThumbnail($eventgallery_entry, ['box' => (int) COM_EVENTGALLERY_IMAGE_THUMBNAIL_IN_CART_WIDTH, 'crop' => true]); ?></a><?php ENDIF; ?></div></div>
                <div class="eg-cart-row__content">
                    <div class="eg-cart-row__desc item-desc">
                        <?php $this->lineitem = $eventgallery_lineitem; $this->show('checkout/image_details'); ?>
                    </div>
                    <?php IF (!empty($eventgallery_lineitem->getBuyerNote())): ?>
                        <blockquote class="eg-cart-row__note buyernote"><?php foreach (preg_split('/\r\n|\r|\n/', (string) $eventgallery_lineitem->getBuyerNote()) as $eventgallery_line => $eventgallery_text): ?><?php IF ($eventgallery_line > 0): ?><br />
<?php ENDIF; ?><?php echo esc_html(Attributes::typed($eventgallery_text)); ?><?php ENDFOREACH; ?></blockquote>
                    <?php ENDIF; ?>
                    <?php IF($eventgallery_imageType != null): ?>
                        <p class="eg-cart-row__desc imagetype-details">
                            <span class="description"><?php echo wp_kses_post($eventgallery_imageType->getDescription()) ?></span>
                            <?php IF($this->config->getCheckout()->doShowFileName()):?>
                                <?php // the label and the value apart; until 7.0.0 they ran together ("Image ID:test/...") ?>
                                <span class="filename"><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGE_ID')) ?> <?php echo esc_html($eventgallery_lineitem->getFolderName() . '/' . $eventgallery_lineitem->getFileName()) ?></span>
                            <?php ENDIF?>
                        </p>
                    <?php ENDIF; ?>
                    <div class="eg-cart-row__controls">
                        <span class="eg-cart-row__qty quantity-information"><?php echo esc_html($eventgallery_lineitem->getQuantity()) ?> &times;</span>
                        <?php IF($eventgallery_imageType != null): ?>
                            <span class="displayname"><?php echo esc_html($eventgallery_imageType->getDisplayName()) ?></span>
                        <?php ENDIF; ?>
                    </div>
                </div>
                <div class="eg-cart-row__price item-price-col">
                    <span class="eg-cart-row__total price-total"><?php echo esc_html($eventgallery_lineitem->isPriceIncluded() ? $this->t("COM_EVENTGALLERY_LINEITEM_PRICE_INCLUDED") : $eventgallery_lineitem->getPrice()); ?></span>
                    <?php // the price per item which applied - nothing for packages, free items or a capped price ?>
                    <?php IF($eventgallery_imageType != null && $eventgallery_lineitem->getPricePerItem() != null): ?>
                        <span class="eg-cart-row__each singleprice"><?php echo esc_html($this->t('COM_EVENTGALLERY_LINEITEM_PRICE_PER_ITEM_WITH_PLACEHOLDER', $eventgallery_lineitem->getPricePerItem())) ?></span>
                    <?php ENDIF; ?>
                </div>
            </div>
        </div>
    <?php endforeach ?>
</div>
