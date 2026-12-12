<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('ABSPATH') || exit; ?>

<?php
/*
 * The mini cart of a component page: a slim bar at the bottom of the window (an eg-bar--cart)
 * with the cart button at its start - the outlined button with the cart glyph, the number of items
 * and the subtotal, the same as at the start of the buy bar (the maintainer's answer 78) -, and its panel (an eg-dialog--panel): the items, the
 * subtotal and *View cart*, a bottom sheet on a phone and a panel above the cart button from 576 px. On
 * an event page with the buy bar the toggle of the bar becomes the cart button at the start of
 * the buy bar (minicart/CartBar.ts moves it into the place .eventgallery-buy-bar-cart, the
 * maintainer's answer 63), so the page has one bar at the bottom; on every other page the bar
 * stands alone at the bottom. Both are printed hidden and empty: the script
 * (minicart/MiniCart.ts) fills them from the cart and shows them while the cart holds something,
 * so a cached page never shows another visitor's cart and the bar takes no room in the page
 * (minicart/CartBar.ts moves it to the end of the body). The toggle is named by data-label
 * ("Your Cart, items: 3, 21.60 EUR"; data-label-one for one item), the words of its glyph, badge and
 * sum: the count stands right before the subtotal, as the button shows them, and a blank between the
 * badge and the sum keeps them two words ("3 21.60 EUR", not "321.60 EUR"), so the name holds the
 * visible text of the button (WCAG 2.5.3 Label in Name).
 * The hooks: .eventgallery-minicart-container, .eventgallery-minicart (what shows and hides),
 * .cart-items, .item-count, .cart-subtotal, .eventgallery-minicart-status (the live region),
 * .eventgallery-minicart-toggle, .eventgallery-minicart-panel, .eventgallery-minicart-close and
 * .eventgallery-minicart-opencart. The module mod_eventgallery_cart keeps the card in its
 * position.
 */
$eventgallery_use_cart = $this->config->getCart()->doUseCart();
$eventgallery_use_cart_inside_component = $this->config->getCart()->doUseCartInsideComponent();
$eventgallery_headline = $this->t('COM_EVENTGALLERY_MINICART_HEADLINE');
?>

<?php IF ($eventgallery_use_cart && $eventgallery_use_cart_inside_component): ?>
    <div class="eventgallery-minicart-container eventgallery-minicart-dock">
        <div class="eventgallery-minicart" hidden>
            <?php // a region named by its headline; the title of the panel is no heading: the snippet stands before the h1 of the page (A11Y-10) ?>
            <div class="eg-bar eg-bar--cart" role="region" aria-label="<?php echo esc_attr($eventgallery_headline) ?>">
                <div class="eg-bar__inner">
                    <button type="button" class="eg-bar__toggle eventgallery-minicart-toggle"
                            aria-haspopup="dialog" aria-expanded="false" aria-controls="eventgallery-minicart-panel"
                            data-label="<?php echo esc_attr($this->t('COM_EVENTGALLERY_MINICART_TOGGLE_LABEL')) ?>"
                            data-label-one="<?php echo esc_attr($this->t('COM_EVENTGALLERY_MINICART_TOGGLE_LABEL_1')) ?>"
                    ><?php $this->showIcon('cart'); ?><span class="eg-badge item-count"></span> <span class="eg-bar__sum cart-subtotal"></span></button>
                </div>
            </div>

            <dialog class="eg-dialog eg-dialog--panel eventgallery-minicart-panel" id="eventgallery-minicart-panel" aria-labelledby="eventgallery-minicart-title">
                <div class="eg-dialog__header">
                    <div class="eg-dialog__heading">
                        <p class="eg-minicart__title" id="eventgallery-minicart-title"><?php echo esc_html($eventgallery_headline) ?> <span class="eg-badge item-count"></span></p>
                    </div>
                    <button type="button" class="eg-btn eg-btn--quiet eg-btn--icon eg-dialog__close eventgallery-minicart-close"
                            aria-label="<?php echo esc_attr($this->t('COM_EVENTGALLERY_MINICART_CLOSE')) ?>"
                    ><?php $this->showIcon('close'); ?></button>
                </div>
                <div class="eg-dialog__body">
                    <ul class="eg-minicart__items eg-minicart__items--wrap cart-items"></ul>
                </div>
                <div class="eg-dialog__footer">
                    <p class="eg-minicart__total"><?php echo esc_html($this->t('COM_EVENTGALLERY_CART_SUBTOTAL')) ?> <span class="eg-minicart__sum cart-subtotal"></span></p>
                    <a class="eg-btn eg-btn--primary eventgallery-minicart-opencart" href="<?php echo esc_url($this->url("index.php?option=com_eventgallery&view=cart")); ?>"><?php $this->showIcon('cart'); ?> <?php echo esc_html($this->t('COM_EVENTGALLERY_PRODUCT_BUY_IMAGES_OPEN_CART')) ?></a>
                </div>
            </dialog>
        </div>
        <?php // the live region which says a change of the cart, beside the bar, so it speaks while the bar appears or goes ?>
        <p class="eg-sr-only eventgallery-minicart-status" role="status"
           data-template="<?php echo esc_attr($this->t('COM_EVENTGALLERY_PRODUCT_BUY_IMAGES_CART_FEEDBACK')) ?>"
           data-template-one="<?php echo esc_attr($this->t('COM_EVENTGALLERY_PRODUCT_BUY_IMAGES_CART_FEEDBACK_1')) ?>"
           data-empty="<?php echo esc_attr($this->t('COM_EVENTGALLERY_PRODUCT_BUY_IMAGES_CART_FEEDBACK_EMPTY')) ?>"></p>
    </div>
<?php ENDIF; ?>
