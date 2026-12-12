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
 * The form of a payment method, a shipping method or a surcharge (admin/tmpl/paymentmethod,
 * shippingmethod and surcharge/default.php) on the form frame. Main column: Basics with the provider
 * first; for a surcharge its rule ("When it applies", the fieldset of the provider); Pricing;
 * Availability (payment: the carts, shipping: the postal address and the carts of Mixed); the cards
 * of the provider; the collapsed "Technical details" with the stored settings, secrets as dots.
 * Right column: Publishing (Published, Default and Send Mail where the kind has them, the ID). See
 * documentation_internal/concepts/method-screens.md, "The form".
 *
 * On the view context of the backend: the cards and the record lines as snippets, the fields
 * printed by the platform, the token behind its control (concepts/output-contract.md). The view
 * hands kind, item, form, hasProvider, providerFieldsets, availabilityFields and technical
 * (Method\MethodFormData).
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 */

$eventgallery_form = $this->form;
$eventgallery_kind = (string)$this->kind;
$eventgallery_id = (int)($this->item->id ?? 0);

$eventgallery_providerCards = [];
foreach ($this->providerFieldsets as $eventgallery_fieldset) {
    $eventgallery_providerCards[] = [
        'id' => 'eg-method-provider-' . $eventgallery_fieldset,
        'form' => $eventgallery_form,
        'fieldset' => $eventgallery_fieldset,
        'class' => 'eg-method-provider',
    ];
}

?>

<form class="form-validate eg-method-page" action="<?php echo esc_url($this->url('index.php?option=com_eventgallery&layout=edit&id=' . $eventgallery_id)); ?>" method="POST" name="adminForm" id="adminForm">

    <div class="eg-form-layout">
        <div class="eg-form-layout__main">
            <?php $this->show('form/card', [
                'id' => 'eg-method-basics',
                'form' => $eventgallery_form,
                'fields' => ['classname', 'name', 'displayname', 'description'],
                'title' => $this->t('COM_EVENTGALLERY_METHOD_CARD_BASICS'),
            ]); ?>

            <?php if (!$this->hasProvider): ?>
                <p class="eg-form-status eg-form-status--info" data-eg-method-choose-provider>
                    <span class="icon-info-circle" aria-hidden="true"></span>
                    <span><?php echo esc_html($this->t('COM_EVENTGALLERY_METHOD_CHOOSE_PROVIDER_FIRST')); ?></span>
                </p>
            <?php endif; ?>

            <?php // the rule of a surcharge decides first whether it applies, so it comes before the price ?>
            <?php if ($eventgallery_kind === 'surcharge') { foreach ($eventgallery_providerCards as $eventgallery_card) { $this->show('form/card', $eventgallery_card); } } ?>

            <?php $this->show('form/card', [
                'id' => 'eg-method-pricing',
                'form' => $eventgallery_form,
                'fieldset' => 'pricing',
            ]); ?>

            <?php if ($eventgallery_kind !== 'surcharge'): ?>
                <?php $this->show('form/card', [
                    'id' => 'eg-method-availability',
                    'form' => $eventgallery_form,
                    'fields' => $this->availabilityFields,
                    'title' => $this->t('COM_EVENTGALLERY_METHOD_CARD_AVAILABILITY'),
                ]); ?>
                <?php foreach ($eventgallery_providerCards as $eventgallery_card) { $this->show('form/card', $eventgallery_card); } ?>
            <?php endif; ?>

            <?php if ($this->technical !== ''): ?>
                <details class="card eg-disclosure eg-method-technical" data-eg-remember-open="eventgallery.method.technical" data-eg-method-technical>
                    <summary class="card-header"><?php echo esc_html($this->t('COM_EVENTGALLERY_METHOD_TECHNICAL')); ?></summary>
                    <div class="card-body">
                        <pre class="eg-method-technical__data"><?php echo esc_html($this->technical); ?></pre>
                        <p class="eg-form-hint mb-0"><?php echo esc_html($this->t('COM_EVENTGALLERY_METHOD_TECHNICAL_HINT')); ?></p>
                    </div>
                </details>
            <?php endif; ?>
        </div>

        <div class="eg-form-layout__side">
            <?php $this->show('form/card', [
                'id' => 'eg-method-publishing',
                'form' => $eventgallery_form,
                'fieldset' => 'publishing',
                'after' => ['form/record', ['id' => $eventgallery_id]],
            ]); ?>
        </div>
    </div>

    <?php IF ($this->offers('formtoken')) { $this->show('form/token'); } ?>
    <input type="hidden" name="option" value="com_eventgallery" />
    <input type="hidden" name="id" value="<?php echo esc_attr($eventgallery_id); ?>" />
    <input type="hidden" name="task" value="" />
</form>
