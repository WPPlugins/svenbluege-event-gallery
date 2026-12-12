<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Site\Library\ImageType;
use Svenbluege\Component\Eventgallery\Site\Library\ImageTypeGroup;
use Svenbluege\Component\Eventgallery\Site\Library\ImageTypeSet;
use Svenbluege\Component\Eventgallery\Site\Library\Manager\CartManager;
use Svenbluege\Component\Eventgallery\Site\Library\Pricing\ScalePriceState;

defined('ABSPATH') || exit;
/**
 * The list of formats with a quantity control each.
 *
 * The groups of the price list are the tabs (eg-tabs, one tab per group when
 * there is more than one) and their panels (eg-formats); utils/TabStrip.ts
 * switches them, only the panel of the chosen tab is shown. Every format is
 * an eg-format with the quantity in an eg-qty.
 *
 * Two dialogs share this snippet. The single-image dialog sets $this->file
 * and the inputs carry the reference of that image plus its quantity in the
 * cart. The dialog for several images sets $this->file to null and
 * $this->imagetypegroups to the formats all of its images have in common;
 * the inputs then only carry the image type id and start at zero.
 *
 * A format with scale prices shows them as the tiers and where the cart stands
 * (imageset/scaleprice/default with the Library\Pricing\ScalePriceState of the format in
 * the cart and the image; without an image all items of the format count), and in its head
 * the price per item of the tier the cart is in (imageset/scaleprice/price). The answer of a
 * changed quantity carries both rendered anew (CartController::add2cart(), scaleprice), and
 * the live region at the end says a new price (minicart/ScalePriceView.ts).
 *
 * The names of the groups and of the formats are texts, their descriptions texts of the site
 * owner (richText(), concepts/output-contract.md).
 *
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration $this
 */
// the cart the visitor has, or none: opening the dialog makes no cart (CartManager::cartOfTheVisitor())
$eventgallery_cart = CartManager::getInstance()->cartOfTheVisitor();
/**
 * @var \Svenbluege\Component\Eventgallery\Site\Library\File\File|null $entry
 */
$eventgallery_entry = $this->file;
/**
 * @var ImageTypeSet $imagetypeset
 */
$eventgallery_imagetypeset = $this->imageset;
if ($this->imageset == null) {
    return;
}

if (isset($this->imagetypegroups)) {
    $eventgallery_imagetypegroups = $this->imagetypegroups;
} else {
    $eventgallery_imagetypegroups = $eventgallery_imagetypeset->getImageTypeGroups(true, $eventgallery_entry->getType());
}

/*
 * The dialog for several images marks the formats which not every image
 * offers: they stay visible, but disabled, and list the images they cannot be
 * applied to.
 */
$eventgallery_unavailableImageTypes = isset($this->unavailableImageTypes) ? $this->unavailableImageTypes : [];
$eventgallery_maxUnavailableThumbs = 6;

$eventgallery_firstGroupKey = count($eventgallery_imagetypegroups) > 0 ? array_keys($eventgallery_imagetypegroups)[0] : null;
$eventgallery_showTabs = count($eventgallery_imagetypegroups) > 1;
?>

<?php IF (count($eventgallery_imagetypegroups) == 0):?>
    <div class="eg-empty noimagetypes"><p class="eg-empty__text"><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGESET_NO_IMAGETYPES'))?></p></div>
<?php ELSE:?>

<?php IF ($eventgallery_showTabs): ?>
    <div class="eg-tabs eg-tabs--sticky tabs" role="tablist">
        <?php FOREACH($eventgallery_imagetypegroups as $eventgallery_i => $eventgallery_imagetypes): ?>
            <?php /**
             * @var ImageTypeGroup $imagetypegroup
             */
            $eventgallery_imagetypegroup = $eventgallery_imagetypes[0]->getImageTypeGroup();
            $eventgallery_isActive = $eventgallery_firstGroupKey == $eventgallery_i;
            IF ($eventgallery_imagetypegroup != null):?>
                <button type="button"
                        class="eg-tabs__tab tab-btn<?php echo esc_attr($eventgallery_isActive ? ' active' : '') ?>"
                        role="tab"
                        id="tab_<?php echo esc_attr((int) $eventgallery_imagetypegroup->getId())?>"
                        aria-selected="<?php echo esc_attr($eventgallery_isActive ? 'true' : 'false') ?>"
                        aria-controls="imagegroup_<?php echo esc_attr((int) $eventgallery_imagetypegroup->getId())?>"
                        tabindex="<?php echo esc_attr($eventgallery_isActive ? '0' : '-1') ?>"><?php echo esc_html($eventgallery_imagetypegroup->getDisplayName());?></button>
            <?php ENDIF ?>
        <?php ENDFOREACH?>
    </div>
<?php ENDIF; ?>

<?php FOREACH($eventgallery_imagetypegroups as $eventgallery_i => $eventgallery_imagetypes): ?>
    <?php
    /**
     * @var ImageTypeGroup $imagetypegroup
     */
    $eventgallery_imagetypegroup = $eventgallery_imagetypes[0]->getImageTypeGroup();
    $eventgallery_groupId = $eventgallery_imagetypegroup != null ? (int) $eventgallery_imagetypegroup->getId() : '';
    $eventgallery_isActive = $eventgallery_firstGroupKey == $eventgallery_i;
    ?>
    <div id="imagegroup_<?php echo esc_attr($eventgallery_groupId) ?>"
         class="eg-formats product-group<?php echo esc_attr($eventgallery_isActive ? ' active' : '') ?>"
         <?php IF ($eventgallery_showTabs): ?>role="tabpanel" aria-labelledby="tab_<?php echo esc_attr($eventgallery_groupId) ?>"<?php ENDIF; ?>
         <?php IF (!$eventgallery_isActive): ?>hidden<?php ENDIF; ?>>
        <?php IF ($eventgallery_imagetypegroup != null && trim((string) $eventgallery_imagetypegroup->getDescription()) !== ''):?>
            <p class="eg-formats__desc"><?php echo wp_kses_post($eventgallery_imagetypegroup->getDescription())?></p>
        <?php ENDIF ?>

        <?php FOREACH($eventgallery_imagetypes as $eventgallery_imageType): /** @var ImageType $imageType */
            $eventgallery_missingFiles = isset($eventgallery_unavailableImageTypes[$eventgallery_imageType->getId()]) ? $eventgallery_unavailableImageTypes[$eventgallery_imageType->getId()] : [];
            $eventgallery_isUnavailable = count($eventgallery_missingFiles) > 0;
            $eventgallery_currentQuantity = 0;
            if ($eventgallery_entry != null && $eventgallery_cart != null) {
                $eventgallery_lineitem = $eventgallery_cart->getLineItemByFileAndType($eventgallery_entry->getFolderName(), $eventgallery_entry->getFileName(), $eventgallery_imageType->getId());
                if ($eventgallery_lineitem != null) {
                    $eventgallery_currentQuantity = $eventgallery_lineitem->getQuantity();
                }
            }
            $eventgallery_scaleState = count($eventgallery_imageType->getScalePrices()) == 0 ? null
                : ScalePriceState::inCart($eventgallery_imageType, $eventgallery_cart, $eventgallery_entry != null ? $eventgallery_entry->getFolderName() : null, $eventgallery_entry != null ? $eventgallery_entry->getFileName() : null);
        ?>
        <div class="eg-format<?php echo esc_attr($eventgallery_isUnavailable ? ' is-unavailable' : '') ?>">
            <div class="eg-format__head">
                <span class="eg-format__title"><?php echo esc_html($eventgallery_imageType->getDisplayName()); ?></span>
                <?php IF ($eventgallery_scaleState != null): ?>
                    <?php $this->scalestate = $eventgallery_scaleState; $this->show('imageset/scaleprice/price'); ?>
                <?php ELSE: ?>
                    <span class="eg-format__price"><?php echo esc_html($eventgallery_imageType->getPrice()); ?></span>
                <?php ENDIF; ?>
            </div>
            <?php IF (trim((string) $eventgallery_imageType->getDescription()) !== ''): ?>
                <div class="eg-format__desc"><?php echo wp_kses_post($eventgallery_imageType->getDescription()); ?></div>
            <?php ENDIF; ?>
            <?php IF ($eventgallery_isUnavailable): ?>
                <div class="eg-format__unavailable">
                    <span><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGESET_MULTI_UNAVAILABLE_FOR', count($eventgallery_missingFiles))) ?></span>
                    <?php foreach (array_slice($eventgallery_missingFiles, 0, $eventgallery_maxUnavailableThumbs) as $eventgallery_missingFile): ?>
                        <img class="eg-format__unavailable-thumb" src="<?php echo esc_url($eventgallery_missingFile->getThumbUrl(64, 64, true)) ?>" alt="">

                    <?php endforeach; ?>
                    <?php IF (count($eventgallery_missingFiles) > $eventgallery_maxUnavailableThumbs): ?>
                        <span class="eg-format__unavailable-more">+<?php echo esc_html(count($eventgallery_missingFiles) - $eventgallery_maxUnavailableThumbs) ?></span>
                    <?php ENDIF; ?>
                </div>
            <?php ENDIF; ?>

            <?php IF ($eventgallery_scaleState != null): ?>
                <?php $this->showstar = false; $this->imagetype = $eventgallery_imageType; $this->scalestate = $eventgallery_scaleState; $this->show('imageset/scaleprice/default'); ?>
            <?php ENDIF; ?>

            <?php IF ($eventgallery_imageType->getFreeQuantity() > 0 ):?>
                <div class="eg-format__hint"><?php echo esc_html($this->plural('COM_EVENTGALLERY_IMAGETYPE_FREEQUANTITY_LABEL', (int) $eventgallery_imageType->getFreeQuantity()))?></div>
            <?php ENDIF;?>

            <div class="eg-format__foot">
                <div class="eg-qty qty-control">
                    <button type="button" class="eg-btn eg-btn--secondary eg-btn--sm eg-btn--icon eventgallery-qtyminus"
                            id="quantityminus_<?php echo esc_attr($eventgallery_imageType->getId()); ?>"
                            field="quantity_<?php echo esc_attr($eventgallery_imageType->getId()); ?>"
                            aria-label="<?php echo esc_attr($this->t('COM_EVENTGALLERY_PRODUCT_QUANTITY_DECREASE')) ?>"<?php IF ($eventgallery_isUnavailable): ?> disabled<?php ENDIF; ?>
                    ><?php $this->showIcon('minus', 'eg-icon--sm'); ?></button>
                    <input type="text"
                           inputmode="numeric"
                           pattern="[0-9]*"
                           aria-label="<?php echo esc_attr($eventgallery_imageType->getDisplayName()) ?>"
                           <?php IF ($eventgallery_entry != null): ?>
                           data-id="<?php echo esc_attr("folder=" . urlencode($eventgallery_entry->getFolderName()) . "&file=" . urlencode($eventgallery_entry->getFileName()) . "&imagetypeid=" . $eventgallery_imageType->getId()) ?>"
                           <?php ENDIF; ?>
                           data-imagetypeid="<?php echo esc_attr((int) $eventgallery_imageType->getId()) ?>"
                           data-maxorderquantity="<?php echo esc_attr($eventgallery_imageType->getMaxOrderQuantity()); ?>"
                           data-max-hint="<?php echo esc_attr($this->t('COM_EVENTGALLERY_PRODUCT_QUANTITY_MAX_REACHED')) ?>"
                           name="quantity_<?php echo esc_attr($eventgallery_imageType->getId()); ?>"
                           value="<?php echo esc_attr($eventgallery_currentQuantity)?>"
                           class="eg-input eg-input--sm eg-input--center qty-input eventgallery-cartquantity"<?php IF ($eventgallery_isUnavailable): ?> disabled<?php ENDIF; ?> />
                    <button type="button" class="eg-btn eg-btn--secondary eg-btn--sm eg-btn--icon eventgallery-qtyplus"
                            id="quantityplus_<?php echo esc_attr($eventgallery_imageType->getId()); ?>"
                            field="quantity_<?php echo esc_attr($eventgallery_imageType->getId()); ?>"
                            aria-label="<?php echo esc_attr($this->t('COM_EVENTGALLERY_PRODUCT_QUANTITY_INCREASE')) ?>"<?php IF ($eventgallery_isUnavailable): ?> disabled<?php ENDIF; ?>
                    ><?php $this->showIcon('plus', 'eg-icon--sm'); ?></button>
                </div>
            </div>
        </div>
        <?php ENDFOREACH ?>

        <?php // no price of the list carries a star, so the note has none either (until 7.0.0 it had one) ?>
        <?php IF ($this->config->getCheckout()->doShowVat()):?>
            <p class="eg-formats__note"><?php echo esc_html($this->t('COM_EVENTGALLERY_PRODUCT_VAT_HINT')) ?></p>
        <?php ENDIF; ?>
    </div>
<?php ENDFOREACH ?>

<?php // a new price of the scale prices, said once when it changes (minicart/ScalePriceView.ts) ?>
<p class="eg-sr-only eventgallery-scale-status" role="status"></p>

<?php ENDIF; ?>
