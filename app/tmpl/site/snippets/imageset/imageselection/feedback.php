<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Site\Library\Manager\CartManager;

defined('ABSPATH') || exit;

/**
 * The feedback line (an eg-notice) shows what is in the cart right now. It is
 * rendered with the current values so it is correct before the first change;
 * afterwards the script fills in the numbers from every cart response using
 * the templates in the data attributes. The key with _1 is the text for one
 * item. The blanks of the subtotal are no-break spaces, as the script writes
 * them (minicart/cartSummary.ts), so the amount keeps its currency on its line.
 */
// the cart the visitor has, or none: opening the dialog makes no cart (CartManager::cartOfTheVisitor())
$eventgallery_cart = CartManager::getInstance()->cartOfTheVisitor();
$eventgallery_itemCount = $eventgallery_cart != null ? (int) $eventgallery_cart->getLineItemsTotalCount() : 0;
$eventgallery_feedbackTemplate = $this->t('COM_EVENTGALLERY_PRODUCT_BUY_IMAGES_CART_FEEDBACK');
$eventgallery_feedbackTemplateOne = $this->t('COM_EVENTGALLERY_PRODUCT_BUY_IMAGES_CART_FEEDBACK_1');
$eventgallery_feedbackEmpty = $this->t('COM_EVENTGALLERY_PRODUCT_BUY_IMAGES_CART_FEEDBACK_EMPTY');
$eventgallery_subtotal = $eventgallery_cart != null ? str_replace(' ', "\u{00A0}", (string) $eventgallery_cart->getSubTotal()) : '';
$eventgallery_feedbackText = $eventgallery_itemCount > 0
    ? str_replace(['{count}', '{subtotal}'], [$eventgallery_itemCount, $eventgallery_subtotal], $eventgallery_itemCount === 1 ? $eventgallery_feedbackTemplateOne : $eventgallery_feedbackTemplate)
    : $eventgallery_feedbackEmpty;
?>

<div class="eg-notice eventgallery-cart-feedback" role="status"
     data-template="<?php echo esc_attr($eventgallery_feedbackTemplate) ?>"
     data-template-one="<?php echo esc_attr($eventgallery_feedbackTemplateOne) ?>"
     data-empty="<?php echo esc_attr($eventgallery_feedbackEmpty) ?>">
    <?php $this->showIcon('cart', 'eg-notice__icon'); ?>
    <div class="eg-notice__body cart-feedback-text"><?php echo esc_html($eventgallery_feedbackText) ?></div>
</div>
