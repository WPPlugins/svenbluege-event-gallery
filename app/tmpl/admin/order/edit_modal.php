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
 * The quick status change of the order list: the three statuses and the backoffice notes of an
 * order, loaded into a row below the order by media/backend/js/OrderQuickEdit.js. The email
 * language and everything else stay on the order page. After a failed save the platform answers
 * with this form again, with the reason above it.
 *
 * The row sits inside the form of the list, so the editor carries no field task, no token and no
 * tmpl: they would go along with every task of the list. The script posts them with the fields.
 * The action names view=order, so that an address of this editor is never one of the inline
 * editor of the image list, which posts to the same layout (the URL builder of WordPress tells
 * the two apart by it).
 *
 * On the view context of the backend, on Joomla and in the WordPress plugin: every value through
 * its context, the fields printed by the platform (concepts/output-contract.md). The view hands
 * over the form, the order ($item), the messages of a failed save ($messages: type => sentences,
 * plain text) and the name of the field of the form token the script posts ($tokenName; '' where
 * the platform takes the token in a header of the request, which the wrapper of the page names).
 * "Open the whole order" is a link only where the platform has the page of an order.
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 */
$eventgallery_form = $this->form;
$eventgallery_id = (string)$this->item->getId();
$eventgallery_fieldOptions = ['hiddenDescription' => true];

?>
<?php foreach ($this->messages as $eventgallery_type => $eventgallery_messages): ?>
    <?php foreach ($eventgallery_messages as $eventgallery_message): ?>
        <div class="<?php echo esc_attr('alert alert-' . $eventgallery_type); ?>" role="alert"><?php echo esc_html($eventgallery_message); ?></div>
    <?php endforeach; ?>
<?php endforeach; ?>
<div class="eg-order-quickedit" data-eg-order-quickedit-form
     data-eg-order-token="<?php echo esc_attr($this->tokenName); ?>"
     data-action="<?php echo esc_url($this->url('index.php?option=com_eventgallery&view=order&format=raw&layout=edit&id=' . urlencode($eventgallery_id), false)); ?>"
     data-eg-order-quickedit-save-error="<?php echo esc_attr($this->t('COM_EVENTGALLERY_ORDERS_QUICKEDIT_ERROR_SAVE')); ?>">

    <div class="eg-order-quickedit__fields">
        <?php $this->showField($eventgallery_form, 'orderstatusid', $eventgallery_fieldOptions); ?>
        <?php $this->showField($eventgallery_form, 'paymentstatusid', $eventgallery_fieldOptions); ?>
        <?php $this->showField($eventgallery_form, 'shippingstatusid', $eventgallery_fieldOptions); ?>
        <?php $this->showField($eventgallery_form, 'backoffice_notes', $eventgallery_fieldOptions); ?>
    </div>

    <p class="eg-order-quickedit__hint">
        <span class="icon-info-circle" aria-hidden="true"></span>
        <?php echo esc_html($this->t('COM_EVENTGALLERY_ORDER_STATUS_MAIL_HINT')); ?>
    </p>

    <div class="eg-order-quickedit__actions">
        <button type="button" class="btn btn-success" data-eg-order-quickedit-save>
            <span class="icon-check" aria-hidden="true"></span>
            <?php echo esc_html($this->t('JAPPLY')); ?>
        </button>
        <button type="button" class="btn btn-secondary" data-eg-order-quickedit-cancel>
            <?php echo esc_html($this->t('JCANCEL')); ?>
        </button>
        <?php if ($this->offers('order')): ?><a href="<?php echo esc_url($this->url('index.php?option=com_eventgallery&task=order.edit&id=' . urlencode($eventgallery_id))); ?>"><?php echo esc_html($this->t('COM_EVENTGALLERY_ORDERS_QUICKEDIT_OPEN_ORDER')); ?></a><?php endif; ?>

    </div>

    <?php $this->showControl($eventgallery_form->getField('id')); ?>
    <?php $this->showControl($eventgallery_form->getField('version')); ?>
</div>
