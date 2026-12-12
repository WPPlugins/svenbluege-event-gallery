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
 * The form of a promotion on the form frame (form/card), one card per fieldset of
 * forms/promotion.xml. Main column: Basics, the discount rules, the condition rules, the codes -
 * each rule card with the sentence of its fieldset as the intro. Right column: for a saved
 * promotion what the list says about it (PromotionListData, as saved), Publishing with the
 * validity, "With other promotions" (exclusive, priority) and the limits of the whole promotion
 * with the ID. See documentation_internal/concepts/promotions.md, "The form".
 *
 * On the view context of the backend: the cards and the Summary as snippets (form/card,
 * promotion/summary), the fields printed by the platform, the token behind its control
 * (concepts/output-contract.md). The view names saved, the promotion as saved, or null.
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\View\Promotion\HtmlView $this
 */

$eventgallery_id = (int)($this->item->id ?? 0);

?>

<form class="form-validate eg-promotion-page" action="<?php echo esc_url($this->url('index.php?option=com_eventgallery&layout=edit&id=' . $eventgallery_id)); ?>" method="POST" name="adminForm" id="adminForm">

    <div class="eg-form-layout">
        <div class="eg-form-layout__main">
            <?php $this->show('form/card', [
                'id' => 'eg-promotion-basics',
                'form' => $this->form,
                'fieldset' => 'basics',
            ]); ?>

            <?php $this->show('form/card', [
                'id' => 'eg-promotion-discounts',
                'form' => $this->form,
                'fieldset' => 'discounts',
            ]); ?>

            <?php $this->show('form/card', [
                'id' => 'eg-promotion-conditions',
                'form' => $this->form,
                'fieldset' => 'conditions',
            ]); ?>

            <?php $this->show('form/card', [
                'id' => 'eg-promotion-codes',
                'form' => $this->form,
                'fieldset' => 'codes',
            ]); ?>
        </div>

        <div class="eg-form-layout__side">
            <?php if ($this->saved !== null): ?>
                <?php $this->show('form/card', [
                    'id' => 'eg-promotion-summary',
                    'title' => $this->t('COM_EVENTGALLERY_PROMOTION_CARD_SUMMARY'),
                    'intro' => 'COM_EVENTGALLERY_PROMOTION_CARD_SUMMARY_INTRO',
                    'after' => ['promotion/summary', ['promotion' => $this->saved]],
                ]); ?>
            <?php endif; ?>

            <?php $this->show('form/card', [
                'id' => 'eg-promotion-publishing',
                'form' => $this->form,
                'fieldset' => 'publishing',
            ]); ?>

            <?php $this->show('form/card', [
                'id' => 'eg-promotion-combining',
                'form' => $this->form,
                'fieldset' => 'combining',
            ]); ?>

            <?php $this->show('form/card', [
                'id' => 'eg-promotion-limits',
                'form' => $this->form,
                'fieldset' => 'limits',
                'after' => ['form/record', ['id' => $eventgallery_id]],
            ]); ?>
        </div>
    </div>

    <?php IF ($this->offers('formtoken')) { $this->show('form/token'); } ?>
    <input type="hidden" name="option" value="com_eventgallery" />
    <input type="hidden" name="id" value="<?php echo esc_attr($eventgallery_id); ?>" />
    <input type="hidden" name="task" value="" />
</form>
