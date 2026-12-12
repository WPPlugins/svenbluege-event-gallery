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
 * The page of one order: an overview, the status form, the items with the totals, the customer,
 * the addresses and the technical details. On a wide screen the items are on the left and the
 * status, customer and addresses on the right; on a small one everything is one column in the
 * order of the markup, the status first. See documentation_internal/concepts/order-screens.md,
 * "The order page".
 *
 * On the view context of the backend, on Joomla and in the WordPress plugin: every value through
 * its context, the fields printed by the platform, the token as a snippet
 * (concepts/output-contract.md). The view hands over the form and the page of the order ($page,
 * Order\OrderPageData::of()); the parts are the snippets order/overview, items, totals, customer,
 * postal, lablist and methoddata.
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 */
$eventgallery_page = $this->page;
$eventgallery_form = $this->form;

$eventgallery_statusFieldOptions = ['hiddenDescription' => true];

?>

<form action="<?php echo esc_url($this->url('index.php?option=com_eventgallery&layout=edit&id=' . urlencode($eventgallery_page['id']))); ?>" method="POST" name="adminForm" id="adminForm" class="eg-order-page">

    <?php if ($eventgallery_page['versionConflict']): ?>
        <div class="alert alert-warning" role="alert">
            <span class="icon-warning" aria-hidden="true"></span>
            <?php echo esc_html($this->t('COM_EVENTGALLERY_ORDER_VERSION_CONFLICT_HINT')); ?>
        </div>
    <?php endif; ?>

    <?php $this->show('order/overview', ['page' => $eventgallery_page]); ?>

    <div class="eg-order-layout">

        <section class="card eg-order-layout__status" aria-labelledby="eg-order-status-heading">
            <h2 class="card-header" id="eg-order-status-heading"><?php echo esc_html($this->t('COM_EVENTGALLERY_ORDER_STATUS_HEADING')); ?></h2>
            <div class="card-body">
                <?php $this->showField($eventgallery_form, 'orderstatusid', $eventgallery_statusFieldOptions); ?>
                <?php $this->showField($eventgallery_form, 'paymentstatusid', $eventgallery_statusFieldOptions); ?>
                <?php $this->showField($eventgallery_form, 'shippingstatusid', $eventgallery_statusFieldOptions); ?>
                <p class="eg-order-mail-hint">
                    <span class="icon-info-circle" aria-hidden="true"></span>
                    <?php echo esc_html($this->t('COM_EVENTGALLERY_ORDER_STATUS_MAIL_HINT')); ?>
                </p>
                <?php $this->showField($eventgallery_form, 'backoffice_notes'); ?>
                <?php $this->showField($eventgallery_form, 'language'); ?>
                <?php $this->showControl($eventgallery_form->getField('id')); ?>
                <?php $this->showControl($eventgallery_form->getField('version')); ?>
            </div>
        </section>

        <div class="eg-order-layout__main">
            <section class="card" aria-labelledby="eg-order-items-heading">
                <div class="card-header eg-order-card-header">
                    <h2 id="eg-order-items-heading"><?php echo esc_html($this->t('COM_EVENTGALLERY_ORDER_ITEMS')); ?></h2>
                    <span><?php echo esc_html($this->plural('COM_EVENTGALLERY_ORDER_ITEMS_POSITIONS', $eventgallery_page['positions'])); ?></span>
                </div>
                <div class="card-body">
                    <?php $this->show('order/items', ['items' => $eventgallery_page['items']]); ?>
                    <?php $this->show('order/totals', ['totals' => $eventgallery_page['totals']]); ?>
                </div>
            </section>

            <details class="card eg-disclosure eg-order-technical" data-eg-remember-open="eventgallery.order.technical">
                <summary class="card-header eg-order-card-header">
                    <h2><?php echo esc_html($this->t('COM_EVENTGALLERY_ORDER_TECHNICAL')); ?></h2>
                    <span><?php echo esc_html($this->t('COM_EVENTGALLERY_ORDER_TECHNICAL_DESC')); ?></span>
                </summary>
                <div class="card-body">
                    <?php $this->show('order/lablist', ['lablist' => $eventgallery_page['lablist']]); ?>
                    <?php $this->show('order/methoddata', ['methods' => $eventgallery_page['methods']]); ?>
                </div>
            </details>
        </div>

        <section class="card eg-order-layout__customer" aria-labelledby="eg-order-customer-heading">
            <h2 class="card-header" id="eg-order-customer-heading"><?php echo esc_html($this->t('COM_EVENTGALLERY_ORDER_CUSTOMER')); ?></h2>
            <div class="card-body">
                <?php $this->show('order/customer', ['customer' => $eventgallery_page['customer']]); ?>
            </div>
        </section>

        <section class="card eg-order-layout__addresses" aria-labelledby="eg-order-addresses-heading">
            <h2 class="card-header" id="eg-order-addresses-heading"><?php echo esc_html($this->t('COM_EVENTGALLERY_ORDER_ADDRESSES')); ?></h2>
            <div class="card-body eg-order-addresses">
                <?php $eventgallery_billing = $eventgallery_page['billing']; $eventgallery_shipping = $eventgallery_page['shipping']; ?>
                <?php if ($eventgallery_billing === null && $eventgallery_shipping === null): ?>
                    <p class="mb-0"><?php echo esc_html($this->t('COM_EVENTGALLERY_ORDER_ADDRESS_NONE')); ?></p>
                <?php endif; ?>
                <?php if ($eventgallery_billing !== null): ?>
                    <div class="billingaddress">
                        <h3><?php echo esc_html($this->t('COM_EVENTGALLERY_ORDER_ADDRESS_BILLING')); ?></h3>
                        <?php $this->show('order/postal', ['address' => $eventgallery_billing]); ?>
                    </div>
                <?php endif; ?>
                <?php if ($eventgallery_shipping !== null): ?>
                    <div class="shippingaddress">
                        <h3><?php echo esc_html($this->t('COM_EVENTGALLERY_ORDER_ADDRESS_SHIPPING')); ?></h3>
                        <?php if ($eventgallery_page['sameAddress']): ?>
                            <p class="mb-0"><?php echo esc_html($this->t('COM_EVENTGALLERY_ORDER_ADDRESS_SAME')); ?></p>
                        <?php else: ?>
                            <?php $this->show('order/postal', ['address' => $eventgallery_shipping]); ?>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </div>

    <?php if ($this->offers('formtoken')) { $this->show('form/token'); } ?>
    <input type="hidden" name="option" value="com_eventgallery" />
    <input type="hidden" name="id" value="<?php echo esc_attr($eventgallery_page['id']); ?>" />
    <input type="hidden" name="task" value="" />
</form>
