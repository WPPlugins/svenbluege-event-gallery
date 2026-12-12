<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Site\Library\Manager\PromotionManager;
use Svenbluege\Component\Eventgallery\Site\Library\View\Attributes;

defined('ABSPATH') || exit;
/**
 * The field to enter a promotion code plus the codes already entered, as an eg-card: an
 * eg-field with the input and the button, and the codes as eg-chips (an applied code in
 * green, a refused one struck through, each with its remove button).
 *
 * This snippet belongs between the order summary and the buttons of the page,
 * which is inside the cart or checkout form. It therefore carries no form
 * element of its own - the fields and the remove buttons are associated with the forms
 * of the order/promotioncodeform snippet, which has to be rendered outside of the
 * surrounding form. Both snippets always go together.
 *
 * A code is removed by a POST: the remove button of a chip belongs to the form
 * eventgallery-promotioncode-remove-form, which carries the form token, and sends the code as the
 * field promotioncode. Until 7.0.0 the chip was a link which carried the token in its address.
 * The code is a value somebody typed (Attributes::typed()), so the button sends it back as it
 * was entered.
 *
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration $this
 */

$eventgallery_lineitemcontainer = $this->lineitemcontainer;

/**
 * @var PromotionManager $promotionMgr
 */
$eventgallery_promotionMgr = PromotionManager::getInstance();
$eventgallery_inactiveCodes = $eventgallery_promotionMgr->getInactiveCodes($eventgallery_lineitemcontainer);

// The codes the customer entered which actually produce a discount. A promotion
// can have many codes, so the code is resolved from the container rather than
// from the promotion.
$eventgallery_appliedCodes = array();
foreach ($eventgallery_lineitemcontainer->getPromotions() as $eventgallery_promotion) {
    $eventgallery_code = $eventgallery_lineitemcontainer->getRedeemedPromotionCode($eventgallery_promotion);

    if ($eventgallery_code !== null) {
        $eventgallery_appliedCodes[$eventgallery_code] = $eventgallery_promotion;
    }
}
?>
<div class="eg-card eventgallery-promotioncode">
    <div class="eg-card__body">
        <div class="eg-field promotioncode-form">
            <label class="eg-field__label promotioncode-label" for="eventgallery-promotioncode">
                <?php echo esc_html($this->t('COM_EVENTGALLERY_PROMOTION_CODE_LABEL')) ?>
            </label>
            <div class="eg-field__control promotioncode-input-group">
                <input type="text"
                       id="eventgallery-promotioncode"
                       class="eg-input"
                       name="promotioncode"
                       form="eventgallery-promotioncode-form"
                       autocomplete="off"
                       placeholder="<?php echo esc_attr($this->t('COM_EVENTGALLERY_PROMOTION_CODE_PLACEHOLDER')) ?>"
                       value=""/>
                <button type="submit"
                        form="eventgallery-promotioncode-form"
                        class="eg-btn eg-btn--secondary">
                    <?php echo esc_html($this->t('COM_EVENTGALLERY_PROMOTION_CODE_APPLY')) ?>
                </button>
            </div>
        </div>

        <?php IF (count($eventgallery_appliedCodes) > 0 || count($eventgallery_inactiveCodes) > 0): ?>
            <ul class="promotioncode-list">
                <?php foreach ($eventgallery_appliedCodes as $eventgallery_code => $eventgallery_promotion): ?>
                    <li class="eg-chip eg-chip--success promotioncode-item applied">
                        <?php $this->showIcon('check', 'eg-icon--sm'); ?>
                        <span class="eg-chip__code code"><?php echo esc_html($eventgallery_code) ?></span>
                        <span class="name"><?php echo esc_html($eventgallery_promotion->getDisplayName()) ?></span>
                        <button type="submit" class="eg-chip__remove" form="eventgallery-promotioncode-remove-form"
                                name="promotioncode" value="<?php echo esc_attr(Attributes::typed($eventgallery_code)) ?>"
                                title="<?php echo esc_attr($this->t('COM_EVENTGALLERY_PROMOTION_CODE_REMOVE')) ?>"
                                aria-label="<?php echo esc_attr($this->t('COM_EVENTGALLERY_PROMOTION_CODE_REMOVE') . ' ' . $eventgallery_code) ?>"><?php $this->showIcon('close', 'eg-icon--sm'); ?></button>
                    </li>
                <?php endforeach ?>

                <?php foreach ($eventgallery_inactiveCodes as $eventgallery_code => $eventgallery_reason): ?>
                    <li class="eg-chip is-inactive promotioncode-item inactive">
                        <span class="eg-chip__code code"><?php echo esc_html($eventgallery_code) ?></span>
                        <span class="reason"><?php echo esc_html($eventgallery_promotionMgr->getRejectionMessage($eventgallery_reason)) ?></span>
                        <button type="submit" class="eg-chip__remove" form="eventgallery-promotioncode-remove-form"
                                name="promotioncode" value="<?php echo esc_attr(Attributes::typed($eventgallery_code)) ?>"
                                title="<?php echo esc_attr($this->t('COM_EVENTGALLERY_PROMOTION_CODE_REMOVE')) ?>"
                                aria-label="<?php echo esc_attr($this->t('COM_EVENTGALLERY_PROMOTION_CODE_REMOVE') . ' ' . $eventgallery_code) ?>"><?php $this->showIcon('close', 'eg-icon--sm'); ?></button>
                    </li>
                <?php endforeach ?>
            </ul>
        <?php ENDIF ?>
    </div>
</div>
