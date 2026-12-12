<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Site\Library\Helper\LightboxCaption;
use Svenbluege\Component\Eventgallery\Site\Library\View\Attributes;

defined('ABSPATH') || exit;

/**
 * The items of the order page (order/default.php) as a table: image, file with the event and the
 * image type, quantity and amount. The unit price is the one the buyer paid, stored with the line
 * item - not the current price of the image type.
 *
 * The thumbnail is the anchor of the lightbox of the cart, written out here as the cart page
 * writes it (snippets/cart/lineitem.php of the site). The event is a link where the platform has
 * the form of an event. The note of the buyer is printed as it was typed (Attributes::typed()).
 *
 *   $this->show('order/items', ['items' => $page['items']]);   // Order\OrderPageData::of()
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 * @var array $values
 */
?>

<table class="table eg-order-items-table cart-items">
    <caption class="visually-hidden"><?php echo esc_html($this->t('COM_EVENTGALLERY_ORDER_ITEMS_CAPTION')); ?></caption>
    <thead>
        <tr>
            <th scope="col" class="w-1"><?php echo esc_html($this->t('COM_EVENTGALLERY_ORDER_ITEMS_IMAGE')); ?></th>
            <th scope="col"><?php echo esc_html($this->t('COM_EVENTGALLERY_ORDER_ITEMS_ITEM')); ?></th>
            <th scope="col" class="text-end d-none d-sm-table-cell"><?php echo esc_html($this->t('COM_EVENTGALLERY_ORDER_QUANTITY')); ?></th>
            <th scope="col" class="text-end"><?php echo esc_html($this->t('COM_EVENTGALLERY_ORDER_ITEMS_AMOUNT')); ?></th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($values['items'] as $eventgallery_item) :
        $eventgallery_entry = $eventgallery_item['file'];
        $eventgallery_imageType = $eventgallery_item['imageType'];
        ?>
        <tr>
            <td class="eg-order-item__image"><?php if ($eventgallery_entry !== null): ?><a class="eg-tile__link item-image" href="<?php echo esc_url($eventgallery_entry->getImageUrl(null, null, true)); ?>"
                title="<?php echo esc_attr($eventgallery_item['format']); ?>"
                data-title="<?php echo esc_attr(LightboxCaption::text($eventgallery_item['format'])); ?>"
                data-pid="<?php echo esc_attr($eventgallery_entry->getId()); ?>" data-width="<?php echo esc_attr($eventgallery_entry->getLightboxImageWidth()); ?>" data-height="<?php echo esc_attr($eventgallery_entry->getLightboxImageHeight()); ?>"
                data-gid="cart"
                data-lineitem-id="<?php echo esc_attr($eventgallery_item['lineitemId']); ?>"
                data-eg-lightbox="cart"> <?php $this->showThumbnail($eventgallery_entry, ['box' => (int) COM_EVENTGALLERY_IMAGE_THUMBNAIL_IN_CART_WIDTH, 'crop' => true]); ?></a><?php endif; ?></td>
            <td class="eg-order-item">
                <span class="eg-order-item__file file"><?php echo esc_html($eventgallery_item['fileName']); ?></span>
                <?php if ($eventgallery_item['originalFileName'] !== ''): ?>
                    <span class="eg-order-item__detail"><?php echo esc_html($this->t('COM_EVENTGALLERY_ORDER_ITEMS_ORIGINAL_FILE', $eventgallery_item['originalFileName'])); ?></span>
                <?php endif; ?>
                <span class="eg-order-item__detail folder">
                    <?php echo esc_html($this->t('COM_EVENTGALLERY_ORDER_ITEMS_EVENT')); ?>
                    <?php if ($eventgallery_item['folderId'] !== null && $this->offers('events')): ?>
                        <a href="<?php echo esc_url($this->url('index.php?option=com_eventgallery&task=event.edit&id=' . (int)$eventgallery_item['folderId'])); ?>"><?php echo esc_html($eventgallery_item['folderName']); ?></a>
                    <?php else: ?>
                        <?php echo esc_html($eventgallery_item['folderName']); ?>
                    <?php endif; ?>
                </span>
                <?php if ($eventgallery_imageType !== null): ?>
                    <span class="eg-order-item__type displayname"><?php echo esc_html($eventgallery_imageType['name']); ?></span>
                    <?php if ($eventgallery_imageType['description'] !== ''): ?>
                        <span class="eg-order-item__detail description"><?php echo esc_html($this->withoutTags($eventgallery_imageType['description'])); ?></span>
                    <?php endif; ?>
                <?php endif; ?>
                <?php // the price per item which applied; none for packages, free items or a capped price ?>
                <?php $eventgallery_pricePerItem = $eventgallery_item['pricePerItem']; ?>
                <?php if ($eventgallery_pricePerItem !== null): ?>
                    <span class="eg-order-item__detail singleprice d-none d-sm-block"><?php echo esc_html($this->t('COM_EVENTGALLERY_ORDER_ITEMS_UNIT_PRICE', $eventgallery_pricePerItem)); ?></span>
                <?php endif; ?>
                <?php // on a phone the quantity column is hidden: quantity and unit price here ?>
                <span class="eg-order-item__detail d-sm-none"><?php echo esc_html($eventgallery_item['quantity']); ?>&nbsp;×<?php echo esc_html($eventgallery_pricePerItem !== null ? ' ' . $eventgallery_pricePerItem : ''); ?></span>
                <?php if ($eventgallery_item['buyerNote'] !== ''): ?>
                    <blockquote class="eg-order-item__note buyernote"><?php foreach (preg_split('/\r\n|\r|\n/', $eventgallery_item['buyerNote']) as $eventgallery_line => $eventgallery_text): ?><?php if ($eventgallery_line > 0): ?><br />
<?php endif; ?><?php echo esc_html(Attributes::typed($eventgallery_text)); ?><?php endforeach; ?></blockquote>
                <?php endif; ?>
            </td>
            <td class="text-end quantity d-none d-sm-table-cell"><?php echo esc_html($eventgallery_item['quantity']); ?></td>
            <td class="text-end text-nowrap price"><strong><?php echo esc_html($eventgallery_item['price']); ?></strong></td>
        </tr>
    <?php endforeach ?>
    </tbody>
</table>
