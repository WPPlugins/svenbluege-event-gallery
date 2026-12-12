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
 * The page of one format. Main column: Basics, Price (with the quantity prices; Price Type and
 * Price Scope only while quantity prices exist) and Delivery. Right column (from lg, below lg under
 * the main column): Publishing, "Used in sets" and "How buyers see it", whose two lines
 * media/backend/js/FormatPage.js keeps in step with the fields. See
 * documentation_internal/concepts/format-screens.md, "The format page".
 *
 * On the view context of the backend: the cards as snippets, the parts of a card which are no
 * fieldset as snippets of their own (imagetype/price, imagetype/delivery, imagetype/sets,
 * imagetype/preview), the fields printed by the platform, the token behind its control
 * (concepts/output-contract.md).
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\View\Imagetype\HtmlView $this
 */

$eventgallery_id = (int)($this->item->id ?? 0);

?>

<form class="form-validate eg-format-page" data-eg-format-page action="<?php echo esc_url($this->url('index.php?option=com_eventgallery&layout=edit&id=' . $eventgallery_id)); ?>" method="POST" name="adminForm" id="adminForm">

    <div class="eg-form-layout">
        <div class="eg-form-layout__main">

            <?php $this->show('form/card', [
                'id' => 'eg-format-basics',
                'form' => $this->form,
                'fields' => ['id', 'name', 'displayname', 'description', 'imagetypegroupid'],
                'title' => $this->t('COM_EVENTGALLERY_IMAGETYPE_CARD_BASICS'),
            ]); ?>

            <?php // Price: the price, the quantity prices and the price rules (imagetype/price) ?>
            <?php $this->show('form/card', [
                'id' => 'eg-format-price',
                'title' => $this->t('COM_EVENTGALLERY_IMAGETYPE_CARD_PRICE'),
                'before' => ['imagetype/price'],
            ]); ?>

            <?php // Delivery: digital, the watermark, what the format is offered for, size (imagetype/delivery) ?>
            <?php $this->show('form/card', [
                'id' => 'eg-format-delivery',
                'title' => $this->t('COM_EVENTGALLERY_IMAGETYPE_CARD_DELIVERY'),
                'before' => ['imagetype/delivery'],
            ]); ?>
        </div>

        <div class="eg-form-layout__side">
            <?php $this->show('form/card', [
                'id' => 'eg-format-publishing',
                'form' => $this->form,
                'fieldset' => 'publishing',
            ]); ?>

            <?php // the sets of the format (imagetype/sets) ?>
            <?php $this->show('form/card', [
                'id' => 'eg-format-sets',
                'title' => $this->t('COM_EVENTGALLERY_IMAGETYPE_CARD_USED_IN_SETS'),
                'after' => ['imagetype/sets'],
            ]); ?>

            <?php // how buyers see the format (imagetype/preview) ?>
            <?php $this->show('form/card', [
                'id' => 'eg-format-preview',
                'title' => $this->t('COM_EVENTGALLERY_IMAGETYPE_CARD_PREVIEW'),
                'after' => ['imagetype/preview'],
            ]); ?>
        </div>
    </div>

    <?php IF ($this->offers('formtoken')) { $this->show('form/token'); } ?>
    <input type="hidden" name="option" value="com_eventgallery" />
    <input type="hidden" name="id" value="<?php echo esc_attr($eventgallery_id); ?>" />
    <input type="hidden" name="task" value="" />
</form>
