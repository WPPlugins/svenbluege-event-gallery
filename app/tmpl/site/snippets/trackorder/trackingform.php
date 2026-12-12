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
 * The form which finds an order by its number and the email of the buyer: an eg-card with
 * the fields of forms/trackorder.xml as eg-fields. It is posted, so the email address stays out
 * of the address of the page, the history of the browser and the logs; until 7.0.0 it was sent
 * with GET. The tracking link of the pay content of PayPal and Stripe keeps its GET parameters, the
 * task reads both; "View your order" of the order mails carries the order number only, which the
 * form shows (TrackorderModel::loadFormData()).
 *
 * A snippet and no sub-layout of trackorder/default.php: a layout cannot show another layout
 * without Joomla's loadTemplate().
 *
 * @var \Svenbluege\Component\Eventgallery\Site\View\Trackorder\HtmlView $this
 */
?>

<div class="eg-card eg-trackorder-card">
    <div class="eg-card__header">
        <h2 class="eg-heading"><?php echo esc_html($this->t('COM_EVENTGALLERY_TRACKORDER_FORM_LABEL')); ?></h2>
    </div>
    <div class="eg-card__body">
        <form action="<?php echo esc_url($this->url('index.php?option=com_eventgallery&view=trackorder&task=order')); ?>" method="post" class="eg-form">
            <input type="hidden" name="task" value="order">
            <p class="eg-muted eg-trackorder__desc"><?php echo esc_html($this->t('COM_EVENTGALLERY_TRACKORDER_FORM_DESC')); ?></p>

            <?php $this->inline = false; ?>
            <?php foreach ($this->form->getFieldset('credentials') as $eventgallery_field) : ?>
                <?php $this->field = $eventgallery_field; $this->show('form/field'); ?>
            <?php endforeach; ?>

            <div class="eg-form__actions">
                <input class="eg-btn eg-btn--primary" type="submit"
                       value="<?php echo esc_attr($this->t('COM_EVENTGALLERY_TRACKORDER_FORM_SUBMIT_LABEL')) ?>">
            </div>
        </form>
    </div>
</div>
