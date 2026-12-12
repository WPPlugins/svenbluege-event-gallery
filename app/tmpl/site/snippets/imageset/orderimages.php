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
 * The buy bar of an event page, pinned to the bottom of the viewport (eg-bar): the one bar at
 * the bottom of the page (the maintainer's answer 63). Its start (eg-bar__cart) is the place of the
 * cart button: minicart/CartBar.ts moves the toggle of the mini cart of the page there, so the cart
 * and the buy controls share this bar and the bar of the mini cart (snippets/cart.php) does not
 * stand on top of it. The place stays empty where the page has no mini cart of the component (the
 * option "Show component's cart" off, an override of snippets/cart.php from before).
 *
 * Two panels follow it, one at a time. While the buy mode is off, the idle panel carries the
 * "Select images" button (the step it starts: the selection, then "Choose format"; the
 * maintainer's answer 64) and, while the cart is empty, the sentence that the images are for sale
 * (eg-bar__pitch) where the cart button stands otherwise. While it is on, the bar shows the
 * selection count with its actions (on a phone "Select all" and "Clear" in the menu of "More"), or a short help text if only the cart button per image is in
 * use, and the "Done" button. The script moves the bar to the end of the body and switches between
 * the two panels.
 *
 * A gallery whose files are all videos says so in every text of the bar: "The videos of this
 * gallery are for sale.", "Select videos", the tooltips of the two buttons, the help line and the
 * selection count of the buy mode ("2 videos selected"); a gallery with images, or with images
 * and videos, speaks of images. The keys are named in full, one list per kind.
 *
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration $this
 */
$eventgallery_cartConfig = $this->config->getCart();
?>
<?php IF ($this->folder->isCartable() && $eventgallery_cartConfig->doUseCart()): ?>
    <?php
    $eventgallery_words = $this->folder->hasOnlyVideos() ? [
        'pitch' => 'COM_EVENTGALLERY_PRODUCT_BUY_VIDEOS_PITCH',
        'show' => 'COM_EVENTGALLERY_PRODUCT_BUY_VIDEOS_SHOW_BUTTONS',
        'showTitle' => 'COM_EVENTGALLERY_PRODUCT_BUY_VIDEOS_SHOW_BUTTONS_DESCRIPTION',
        'hideTitle' => 'COM_EVENTGALLERY_PRODUCT_BUY_VIDEOS_HIDE_BUTTONS_DESCRIPTION',
        'help' => 'COM_EVENTGALLERY_PRODUCT_BUY_VIDEOS_HELP',
        'count' => 'COM_EVENTGALLERY_CART_SELECTION_VIDEOS_COUNT',
        'countOne' => 'COM_EVENTGALLERY_CART_SELECTION_VIDEOS_COUNT_1',
        'countNone' => 'COM_EVENTGALLERY_CART_SELECTION_VIDEOS_NONE',
    ] : [
        'pitch' => 'COM_EVENTGALLERY_PRODUCT_BUY_IMAGES_PITCH',
        'show' => 'COM_EVENTGALLERY_PRODUCT_BUY_IMAGES_SHOW_BUTTONS',
        'showTitle' => 'COM_EVENTGALLERY_PRODUCT_BUY_IMAGES_SHOW_BUTTONS_DESCRIPTION',
        'hideTitle' => 'COM_EVENTGALLERY_PRODUCT_BUY_IMAGES_HIDE_BUTTONS_DESCRIPTION',
        'help' => 'COM_EVENTGALLERY_PRODUCT_BUY_IMAGES_HELP',
        'count' => 'COM_EVENTGALLERY_CART_SELECTION_COUNT',
        'countOne' => 'COM_EVENTGALLERY_CART_SELECTION_COUNT_1',
        'countNone' => 'COM_EVENTGALLERY_CART_SELECTION_NONE',
    ];
    // the help line names the cart button of an image by its glyph: the icon is shown where the
    // translation has its placeholder (%s) and is not printed into the text as markup
    $eventgallery_help = preg_split('~%(?:1\$)?s~', $this->t($eventgallery_words['help']), 2);
    ?>
    <?php // a region named by its button: the script moves the bar to the end of the body, out of the main landmark of the page ?>
    <div class="eg-bar orderimages-container eventgallery-buy-bar" role="region" aria-label="<?php echo esc_attr($this->t($eventgallery_words['show'])) ?>"
         data-buy-controls="<?php echo esc_attr($eventgallery_cartConfig->getBuyControls()) ?>">

        <div class="eg-bar__inner">
            <?php // the place of the cart button (minicart/CartBar.ts); printed empty, so nothing of the cart comes from the server ?>
            <div class="eg-bar__cart eventgallery-buy-bar-cart"></div>

            <div class="eg-bar__panel buy-bar-idle">
                <span class="eg-bar__text eg-bar__pitch"><?php echo esc_html($this->t($eventgallery_words['pitch'])) ?></span>
                <div class="eg-bar__actions">
                    <button type="button" class="eg-btn eg-btn--primary orderimages-show"
                            title="<?php echo esc_attr($this->t($eventgallery_words['showTitle'])) ?>"
                    ><?php $this->showIcon('cart-plus'); ?> <?php echo esc_html($this->t($eventgallery_words['show'])) ?></button>
                </div>
            </div>

            <div class="eg-bar__panel buy-bar-active eventgallery-selection-bar" hidden
                 data-count-template="<?php echo esc_attr($this->t($eventgallery_words['count'])) ?>"
                 data-count-template-one="<?php echo esc_attr($this->t($eventgallery_words['countOne'])) ?>"
                 data-count-none="<?php echo esc_attr($this->t($eventgallery_words['countNone'])) ?>">
                <?php IF ($eventgallery_cartConfig->doUseImageSelection()): ?>
                    <?php // a live region: a screen reader hears the count after every tick ?>
                    <span class="eg-bar__text" role="status"><span class="eg-bar__count selection-count"></span></span>
                <?php ELSE: ?>
                    <span class="eg-bar__text"><?php echo esc_html($eventgallery_help[0]) ?><?php IF (isset($eventgallery_help[1])) { $this->showIcon('cart-plus'); } ?><?php echo esc_html($eventgallery_help[1] ?? '') ?></span>
                <?php ENDIF; ?>
                <div class="eg-bar__actions">
                    <button type="button" class="eg-btn eg-btn--quiet orderimages-hide"
                            title="<?php echo esc_attr($this->t($eventgallery_words['hideTitle'])) ?>"
                    ><?php echo esc_html($this->t('COM_EVENTGALLERY_PRODUCT_BUY_IMAGES_HIDE_BUTTONS')) ?></button>
                    <?php IF ($eventgallery_cartConfig->doUseImageSelection()): ?>
                        <?php
                        /*
                         * "Select all" and "Clear" stand in the line of the bar; on a phone (a bar narrower
                         * than 36rem) they go into the small menu of "More" (eg-bar__more, the maintainer's
                         * answer 78), so the buy mode is one row: the count, "Done", "More" and "Choose
                         * format". The menu is a disclosure (minicart/BuyBarMenu.ts), the two buttons keep
                         * their hooks.
                         */
                        $eventgallery_moreLabel = $this->t('COM_EVENTGALLERY_CART_SELECTION_MORE');
                        ?>
                        <div class="eg-bar__more eventgallery-buy-bar-more">
                            <button type="button" class="eg-btn eg-btn--secondary eg-btn--icon eg-bar__more-toggle eventgallery-buy-bar-more-toggle"
                                    aria-expanded="false" aria-controls="eventgallery-buy-bar-menu"
                                    aria-label="<?php echo esc_attr($eventgallery_moreLabel) ?>" title="<?php echo esc_attr($eventgallery_moreLabel) ?>"
                            ><?php $this->showIcon('more'); ?></button>
                            <div class="eg-bar__menu" id="eventgallery-buy-bar-menu">
                                <button type="button" class="eg-btn eg-btn--secondary selection-select-all"><?php echo esc_html($this->t('COM_EVENTGALLERY_CART_SELECTION_SELECT_ALL')) ?></button>
                                <button type="button" class="eg-btn eg-btn--secondary selection-clear"><?php echo esc_html($this->t('COM_EVENTGALLERY_CART_SELECTION_CLEAR')) ?></button>
                            </div>
                        </div>
                        <button type="button" class="eg-btn eg-btn--primary selection-choose-format" disabled><?php $this->showIcon('cart-plus'); ?> <?php echo esc_html($this->t('COM_EVENTGALLERY_CART_SELECTION_CHOOSE_FORMAT')) ?></button>
                    <?php ENDIF; ?>
                </div>
            </div>
        </div>
    </div>
<?php ENDIF ?>
