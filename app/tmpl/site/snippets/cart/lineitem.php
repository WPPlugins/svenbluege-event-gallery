<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Site\Library\Helper\LightboxCaption;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\Route;
use Svenbluege\Component\Eventgallery\Site\Library\ImageLineitem;
use Svenbluege\Component\Eventgallery\Site\Library\ImageType;
use Svenbluege\Component\Eventgallery\Site\Library\ImageTypeGroup;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\ScalePriceWords;
use Svenbluege\Component\Eventgallery\Site\Library\Manager\CartManager;
use Svenbluege\Component\Eventgallery\Site\Library\Pricing\ScalePriceState;
use Svenbluege\Component\Eventgallery\Site\Library\View\Attributes;

defined('ABSPATH') || exit;

/**
 * One row of the cart page: an eg-cart-row card with the thumbnail, the details of the
 * image and the format, the quantity and the format select, the price, the actions and
 * the comment.
 *
 * The cart page renders it for every line item, and the cart task which
 * changes a line item renders it again for the answer, so the script can
 * swap the row without reloading the page. Keep everything a row needs
 * inside this snippet. The hooks of cart/cart.js stay: .cart-item with
 * data-lineitemid, .eventgallery-quantity, .imagetype, .clone, .add-comment,
 * .comment-area, .delete-lineitem, .scalepriceinformation and .scaleprices.
 *
 * A format with scale prices (the maintainer's answer 49, variant A) shows below the total the
 * price per item which applies, the price of the format struck through and a chip ("Tier from
 * 10", "in the 25-pack") when a scale price lowered it; and a hint (eg-cart-row__scale) where the
 * cart stands - "12 in your cart · 8 more to 1.49 per item", or how it is packed - with *All
 * tiers* (.scalepriceinformation), which opens the tiles of the format dialog (.scaleprices).
 * A format whose rows count each has the hint in every row, one whose items count together once,
 * in its last row. All of it comes from Library\Pricing\ScalePriceState: every change of a
 * quantity renders every row anew, so every row follows.
 * The two toggles name the part they open (aria-controls) and say whether it is
 * open (aria-expanded); a closed part carries hidden. Until 7.0.0 the class
 * zero-height closed it, which the script still removes from an older markup.
 *
 * The thumbnail is the anchor of the lightbox of the cart, written out here (File::getCartThumb()
 * is the twin which returns the markup as a string: the mini cart uses it; the order page of the
 * backend writes it out as well, snippets/order/items.php of the backend). The note of the buyer is a value somebody typed and stays as it was typed
 * (Attributes::typed()); the description of the format is a text of the site owner (richText()).
 *
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration $this
 * @var ImageLineitem $this->lineitem
 */
$eventgallery_lineitem = $this->lineitem;
$eventgallery_imageType = $eventgallery_lineitem->getImageType();
$eventgallery_entry = $eventgallery_lineitem->getFile();
$eventgallery_imageTypeSet = $eventgallery_entry->getImageTypeSet();
$eventgallery_imageTypes = $eventgallery_imageTypeSet->getImageTypes(true, $eventgallery_entry->getType());

$eventgallery_cart = CartManager::getInstance()->getCart();
$eventgallery_scaleState = count($eventgallery_imageType->getScalePrices()) == 0 ? null : ScalePriceState::forLineitem($eventgallery_lineitem, $eventgallery_cart);
$eventgallery_showScaleHint = false;
if ($eventgallery_scaleState != null) {
    $eventgallery_rowsOfTheFormat = $eventgallery_cart->getLineItemsByImageType($eventgallery_imageType);
    $eventgallery_lastRowOfTheFormat = end($eventgallery_rowsOfTheFormat);
    $eventgallery_showScaleHint = !$eventgallery_scaleState->countsWholeFormat() || ($eventgallery_lastRowOfTheFormat && $eventgallery_lastRowOfTheFormat->getId() == $eventgallery_lineitem->getId());
}
$eventgallery_hasComment = !empty($eventgallery_lineitem->getBuyerNote());
?>
<div class="eg-card eg-cart-row cart-item" id="row_<?php echo esc_attr($eventgallery_lineitem->getId()) ?>" data-lineitemid="<?php echo esc_attr($eventgallery_lineitem->getId()) ?>">
    <div class="eg-cart-row__grid">
        <div class="eg-cart-row__thumb"><div class="eg-tile"><a class="eg-tile__link item-image" href="<?php echo esc_url($eventgallery_entry->getImageUrl(null, null, true)) ?>"
            title="<?php echo esc_attr($eventgallery_imageType->getDisplayName()) ?>"
            data-title="<?php echo esc_attr(LightboxCaption::text($eventgallery_imageType->getDisplayName())) ?>"
            data-pid="<?php echo esc_attr($eventgallery_entry->getId()) ?>" data-width="<?php echo esc_attr($eventgallery_entry->getLightboxImageWidth()) ?>" data-height="<?php echo esc_attr($eventgallery_entry->getLightboxImageHeight()) ?>"
            data-gid="cart"
            data-lineitem-id="<?php echo esc_attr($eventgallery_lineitem->getId()) ?>"
            data-eg-lightbox="cart"> <?php $this->showThumbnail($eventgallery_entry, ['box' => (int) COM_EVENTGALLERY_IMAGE_THUMBNAIL_IN_CART_WIDTH, 'crop' => true]); ?></a></div></div>
        <div class="eg-cart-row__content">
            <div class="eg-cart-row__desc item-desc">
                <?php $this->show('checkout/image_details'); ?>
            </div>

            <div class="eg-cart-row__desc imagetype-details">
                <span class="description"><?php echo wp_kses_post($eventgallery_imageType->getDescription()) ?></span>
                <?php IF ($eventgallery_scaleState == null): ?>
                    <span class="singleprice"><?php echo esc_html($this->t('COM_EVENTGALLERY_LINEITEM_PRICE_PER_ITEM_WITH_PLACEHOLDER', $eventgallery_imageType->getPrice())) ?></span>
                <?php ENDIF; ?>

                <?php IF($eventgallery_imageType->getFlatPrice()->getAmount()>0): ?>
                    <p><?php echo esc_html($this->t('COM_EVENTGALLERY_LINEITEM_FLATPRICE_WITH_PLACEHOLDER', $eventgallery_imageType->getFlatPrice())) ?></p>
                <?php ENDIF; ?>
            </div>

        </div>

        <div class="eg-cart-row__price item-price-col">
            <span class="eg-cart-row__total price-total"><?php echo esc_html($eventgallery_lineitem->isPriceIncluded() ? $this->t("COM_EVENTGALLERY_LINEITEM_PRICE_INCLUDED") : $eventgallery_lineitem->getPrice()); ?></span>
            <?php IF ($eventgallery_scaleState != null): $eventgallery_chip = ScalePriceWords::chip($eventgallery_scaleState); ?>
                <span class="eg-cart-row__each eg-cart-row__unit singleprice"><?php echo esc_html(ScalePriceWords::perItem($eventgallery_scaleState->getUnitPrice())) ?>
                    <?php IF ($eventgallery_scaleState->isBelowBasePrice()): ?><s class="eg-cart-row__was"><span class="eg-sr-only"><?php echo esc_html($this->t('COM_EVENTGALLERY_SCALEPRICE_INSTEAD_OF')) ?> </span><?php echo esc_html($eventgallery_scaleState->getBasePrice()) ?></s><?php ENDIF; ?>
                    <?php IF ($eventgallery_chip !== ''): ?><span class="eg-badge eg-badge--success"><?php echo esc_html($eventgallery_chip) ?></span><?php ENDIF; ?>
                </span>
            <?php ENDIF; ?>
        </div>

        <?php // the quantity and the format: beside the thumbnail below the details, across the row in a narrow container ?>
        <div class="eg-cart-row__controls qty-group">
            <input class="eg-input eg-input--sm eg-input--center validate-numeric required eventgallery-quantity qty-input" type="number"
                   title="<?php echo esc_attr($this->t('COM_EVENTGALLERY_LINEITEM_QUANTITY'))?>"
                   aria-label="<?php echo esc_attr($this->t('COM_EVENTGALLERY_LINEITEM_QUANTITY'))?>" min="0"
                    <?php IF ($eventgallery_imageType->getMaxOrderQuantity() != 0): ?>max="<?php echo esc_attr($eventgallery_imageType->getMaxOrderQuantity()); ?>"<?php ENDIF; ?>
                   name="quantity_<?php echo esc_attr($eventgallery_lineitem->getId()) ?>"
                   value="<?php echo esc_attr($eventgallery_lineitem->getQuantity()) ?>"/>
            <?php IF (count($eventgallery_imageTypes) > 1):
                // the same groups as the tabs of the format dialog
                $eventgallery_imageTypeGroups = $eventgallery_imageTypeSet->getImageTypeGroups(true, $eventgallery_entry->getType());
                ?>
                <span class="eg-select-wrap format-select-wrapper">
                    <select title="<?php echo esc_attr($this->t('COM_EVENTGALLERY_LINEITEM_IMAGETYPE'))?>"
                            aria-label="<?php echo esc_attr($this->t('COM_EVENTGALLERY_LINEITEM_IMAGETYPE'))?>"
                            class="eg-select eg-select--sm required imagetype"
                            name="type_<?php echo esc_attr($eventgallery_lineitem->getId()) ?>">
                        <?php foreach ($eventgallery_imageTypeGroups as $eventgallery_groupTypes): ?>
                            <?php
                            /** @var ImageTypeGroup|null $group */
                            $eventgallery_group = $eventgallery_groupTypes[0]->getImageTypeGroup();
                            ?>
                            <?php IF ($eventgallery_group != null): ?><optgroup label="<?php echo esc_attr($eventgallery_group->getDisplayName()) ?>"><?php ENDIF; ?>
                            <?php foreach ($eventgallery_groupTypes as $eventgallery_option): /** @var ImageType $option */ ?>
                                <option<?php IF ($eventgallery_imageType->getId() == $eventgallery_option->getId()): ?> selected="selected"<?php ENDIF; ?> value="<?php echo esc_attr($eventgallery_option->getId()) ?>"><?php echo esc_html($this->t('COM_EVENTGALLERY_LINEITEM_PRICE_PER_ITEM_DROPDOWM', $eventgallery_option->getDisplayName(), $eventgallery_option->getPrice())) ?></option>
                            <?php endforeach; ?>
                            <?php IF ($eventgallery_group != null): ?></optgroup><?php ENDIF; ?>
                        <?php endforeach; ?>
                    </select>
                </span>
            <?php ELSE: ?>
                <?php $eventgallery_single = array_values($eventgallery_imageTypes)[0]; ?>
                <span class="format-select-wrapper"><?php echo esc_html($this->t('COM_EVENTGALLERY_LINEITEM_PRICE_PER_ITEM_DROPDOWM', $eventgallery_single->getDisplayName(), $eventgallery_single->getPrice())); ?></span>
            <?php ENDIF; ?>
        </div>

        <div class="eg-cart-row__actions action-bar">
            <a class="eg-btn eg-btn--quiet eg-btn--sm open-event" href="<?php echo esc_url($this->url(Route::createEventRoute($eventgallery_entry->getFolder()->getFolderName(), $eventgallery_entry->getFolder()->getTags(), $eventgallery_entry->getFolder()->getCategoryId()))) ?>"><?php $this->showIcon('list', 'eg-icon--sm'); ?> <?php echo esc_html($this->t('COM_EVENTGALLERY_LINEITEM_OPEN_EVENT'))?></a>
            <?php // the script posts the copy itself; without it the button posts the cart form, token included, to the task ?>
            <button type="submit" class="eg-btn eg-btn--quiet eg-btn--sm clone" name="lineitemid" value="<?php echo esc_attr($eventgallery_lineitem->getId()) ?>"
                    formmethod="post" formaction="<?php echo esc_url($this->url("index.php?option=com_eventgallery&view=cart&task=cloneLineItem")); ?>"
            ><?php $this->showIcon('copy', 'eg-icon--sm'); ?> <?php echo esc_html($this->t('COM_EVENTGALLERY_LINEITEM_CLONE')) ?></button>
            <button type="button" class="eg-btn eg-btn--quiet eg-btn--sm add-comment" aria-expanded="<?php echo esc_attr($eventgallery_hasComment ? 'true' : 'false') ?>" aria-controls="comment_area_<?php echo esc_attr($eventgallery_lineitem->getId()) ?>"><?php $this->showIcon('comment', 'eg-icon--sm'); ?> <?php echo esc_html($this->t('COM_EVENTGALLERY_LINEITEM_ADD_COMMENT'))?></button>
            <button type="button" class="eg-btn eg-btn--quiet eg-btn--sm eg-btn--danger delete delete-lineitem" data-lineitemid="<?php echo esc_attr($eventgallery_lineitem->getId()) ?>"
            ><?php $this->showIcon('trash', 'eg-icon--sm'); ?> <?php echo esc_html($this->t('COM_EVENTGALLERY_LINEITEM_DELETE')) ?></button>
        </div>

        <div class="eg-cart-row__comment comment-area lineitem-comment" id="comment_area_<?php echo esc_attr($eventgallery_lineitem->getId()) ?>"<?php IF (!$eventgallery_hasComment): ?> hidden<?php ENDIF; ?>>
            <textarea class="eg-textarea" name="comment_<?php echo esc_attr($eventgallery_lineitem->getId()) ?>"
                      rows="2"
                      aria-label="<?php echo esc_attr($this->t('COM_EVENTGALLERY_LINEITEM_ADD_COMMENT'))?>"
                      placeholder="<?php echo esc_attr($this->t('COM_EVENTGALLERY_CART_COMMENT_PLACEHOLDER')) ?>"><?php echo esc_html(Attributes::typed($eventgallery_lineitem->getBuyerNote())); ?></textarea>
        </div>

        <?php IF ($eventgallery_showScaleHint): ?>
            <div class="eg-cart-row__scale">
                <?php $this->scalestate = $eventgallery_scaleState; $this->scalecontext = 'cart'; $this->show('imageset/scaleprice/progress'); ?>
                <button type="button" class="eg-link eg-cart-row__tiers scalepriceinformation" aria-expanded="false" aria-controls="scaleprices_<?php echo esc_attr($eventgallery_lineitem->getId()) ?>"><?php echo esc_html($this->t('COM_EVENTGALLERY_SCALEPRICE_ALL_TIERS')); ?></button>
                <div class="scaleprices" id="scaleprices_<?php echo esc_attr($eventgallery_lineitem->getId()) ?>" hidden>
                    <?php $this->showstar = false; $this->imagetype = $eventgallery_imageType; $this->show('imageset/scaleprice/default'); ?>
                </div>
                <?php $this->scalecontext = 'dialog'; ?>
            </div>
        <?php ENDIF; ?>
    </div>
</div>
