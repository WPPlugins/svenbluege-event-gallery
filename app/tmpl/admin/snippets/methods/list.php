<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Administrator\Library\Method\MethodListData;
use Svenbluege\Component\Eventgallery\Site\Library\Methods\AbstractMethod;
use Svenbluege\Component\Eventgallery\Site\Library\Methods\ShippingMethod;

defined('ABSPATH') || exit;

/**
 * The list of payment methods, shipping methods or surcharges (admin/tmpl/paymentmethods,
 * shippingmethods and surcharges/default.php): an intro line, the collapsed "How ... work", the
 * empty state, and a row per method in the order of checkout - the name with its badges, the
 * provider or the rule, the price, published, the default star (not for surcharges: the order of
 * the list decides) and the arrows from md. For a user without core.edit.state (the view's
 * canChange) Published shows the state without changing it, and the star buttons and the arrows
 * are left out. The name links the form where the platform has it. The building blocks are those
 * of every small list (lists.css). See documentation_internal/concepts/method-screens.md.
 *
 * On the view context of the backend: every value through its context, the check boxes and the
 * state toggle printed by the platform, the arrows and the token as snippets
 * (concepts/output-contract.md). The view names kind, listName, itemName, items,
 * effectiveDefault, canChange, showExtendedOffer and compareUrl.
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 */

$eventgallery_kind = (string)$this->kind;
$eventgallery_listName = (string)$this->listName;
$eventgallery_itemName = (string)$this->itemName;
$eventgallery_items = array_values((array)$this->items);
$eventgallery_upper = strtoupper($eventgallery_listName);
$eventgallery_hasDefault = $eventgallery_kind !== 'surcharge';
$eventgallery_count = count($eventgallery_items);
// the form of a method, where the platform has it (each word written out, as TagContextTest reads them)
$eventgallery_withForm = match ($eventgallery_kind) {
    'payment' => $this->offers('paymentmethod'),
    'shipping' => $this->offers('shippingmethod'),
    default => $this->offers('surcharge'),
};
// The methods of Extended are plugins the free package does not ship, so the list names none of
// them; one line says what they add (decisions/backend-design.md)
$eventgallery_extendedBenefits = ['payment' => 'COM_EVENTGALLERY_EXTENDED_BENEFIT_PAYMENT', 'shipping' => 'COM_EVENTGALLERY_EXTENDED_BENEFIT_DOWNLOADS'];

?>
<form action="<?php echo esc_url($this->url('index.php?option=com_eventgallery&view=' . $eventgallery_listName)); ?>"
      method="post" name="adminForm" id="adminForm">

    <div id="j-main-container" class="j-main-container">
        <p class="eg-list-intro"><?php echo esc_html($this->t('COM_EVENTGALLERY_' . $eventgallery_upper . '_INTRO')); ?></p>

        <details class="card eg-disclosure eg-list-help" data-eg-remember-open="eventgallery.<?php echo esc_attr($eventgallery_listName); ?>.help">
            <summary class="card-header"><?php echo esc_html($this->t('COM_EVENTGALLERY_' . $eventgallery_upper . '_HELP_TITLE')); ?></summary>
            <div class="card-body">
                <?php foreach ([1, 2, 3] as $eventgallery_paragraph): ?>
                    <p><?php echo esc_html($this->t('COM_EVENTGALLERY_' . $eventgallery_upper . '_HELP_' . $eventgallery_paragraph)); ?></p>
                <?php endforeach; ?>
                <p class="mb-0">
                    <a href="<?php echo esc_url($this->t('COM_EVENTGALLERY_HELP_URL') . '/' . $eventgallery_kind); ?>" target="_blank" rel="noopener"><?php echo esc_html($this->t('COM_EVENTGALLERY_' . $eventgallery_upper . '_HELP_MANUAL')); ?>
                        <span class="visually-hidden"><?php echo esc_html($this->t('JBROWSERTARGET_NEW')); ?></span></a>
                </p>
            </div>
        </details>

        <?php if ($eventgallery_count === 0) : ?>
            <div class="alert alert-info eg-list-empty" data-eg-empty>
                <span class="icon-info-circle" aria-hidden="true"></span><span class="visually-hidden"><?php echo esc_html($this->t('INFO')); ?></span>
<?php // the tags at the start of the line print nothing, so the markup keeps its bytes ?>
<?php if ($eventgallery_withForm): ?>
                <?php echo esc_html($this->t('COM_EVENTGALLERY_' . $eventgallery_upper . '_EMPTY')); ?>
                <a href="<?php echo esc_url($this->url('index.php?option=com_eventgallery&task=' . $eventgallery_itemName . '.add')); ?>"><?php echo esc_html($this->t('COM_EVENTGALLERY_' . $eventgallery_upper . '_EMPTY_CREATE')); ?></a>
<?php else: ?>
<?php // no form, so no sentence which leads to one: only the neutral hint ?>
                <span data-eg-empty-hint><?php echo esc_html($this->t('COM_EVENTGALLERY_METHODS_EMPTY_NO_FORM')); ?></span>
<?php endif; ?>
            </div>
        <?php else : ?>

        <table class="table eg-list-table eg-methods" id="methodList">
            <caption class="visually-hidden"><?php echo esc_html($this->t('COM_EVENTGALLERY_' . $eventgallery_upper . '_TABLE_CAPTION')); ?></caption>
            <thead>
                <tr>
                    <td class="w-1 text-center">
                        <?php $this->showCheckAll(); ?>
                    </td>
                    <th scope="col"><?php echo esc_html($this->t('COM_EVENTGALLERY_' . strtoupper($eventgallery_itemName))); ?></th>
                    <th scope="col" class="d-none d-md-table-cell"><?php echo esc_html($this->t($eventgallery_kind === 'surcharge' ? 'COM_EVENTGALLERY_SURCHARGES_HEADING_RULE' : 'COM_EVENTGALLERY_METHODS_HEADING_PROVIDER')); ?></th>
                    <th scope="col" class="d-none d-md-table-cell text-end"><?php echo esc_html($this->t('COM_EVENTGALLERY_METHODS_HEADING_PRICE')); ?></th>
                    <th scope="col" class="w-1 text-center"><span class="eg-list-heading"><?php echo esc_html($this->t('JPUBLISHED')); ?></span><span class="icon-publish eg-list-heading-icon" aria-hidden="true"></span></th>
                    <?php if ($eventgallery_hasDefault): ?>
                        <th scope="col" class="w-1 text-center"><span class="eg-list-heading"><?php echo esc_html($this->t('JDEFAULT')); ?></span><span class="icon-star eg-list-heading-icon" aria-hidden="true"></span></th>
                    <?php endif; ?>
                    <th scope="col" class="w-1 text-center d-none d-md-table-cell"><?php echo esc_html($this->t('JGRID_HEADING_ORDERING')); ?></th>
                    <th scope="col" class="w-1 d-none d-lg-table-cell"><?php echo esc_html($this->t('JGRID_HEADING_ID')); ?></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($eventgallery_items as $eventgallery_i => $eventgallery_method) :
                /** @var AbstractMethod $method */
                $eventgallery_id = (int)$eventgallery_method->getId();
                $eventgallery_name = (string)$eventgallery_method->getName();
                $eventgallery_missing = MethodListData::isPluginMissing($eventgallery_method);
                $eventgallery_price = MethodListData::price($eventgallery_method);
                $eventgallery_fits = MethodListData::cartTypeWords(MethodListData::cartTypes($eventgallery_method));
                $eventgallery_isDefault = $eventgallery_hasDefault && $eventgallery_method->isDefault();
                $eventgallery_preselected = $eventgallery_hasDefault && !$eventgallery_isDefault && $this->effectiveDefault === $eventgallery_id;
                $eventgallery_second = $eventgallery_kind === 'surcharge' ? MethodListData::rule($eventgallery_method) : ($eventgallery_missing ? $this->t('COM_EVENTGALLERY_METHODS_PLUGIN_MISSING') : MethodListData::providerName($eventgallery_method));
                $eventgallery_description = trim((string)$eventgallery_method->getDescription());
                ?>
                <tr class="row<?php echo esc_attr($eventgallery_i % 2); ?>"
                    data-eg-default="<?php echo esc_attr($eventgallery_isDefault ? 1 : 0); ?>" data-eg-published="<?php echo esc_attr($eventgallery_method->isPublished() ? 1 : 0); ?>">
                    <td class="text-center">
                        <?php $this->showCheckbox($eventgallery_i, $eventgallery_id, $eventgallery_name); ?>
                    </td>
                    <th scope="row" class="eg-list-name">
<?php if ($eventgallery_withForm): ?>
                        <a class="eg-list-name__link" href="<?php echo esc_url($this->url('index.php?option=com_eventgallery&task=' . $eventgallery_itemName . '.edit&id=' . $eventgallery_id)); ?>"><?php echo esc_html($eventgallery_name); ?></a>
<?php else: ?>
                        <span class="eg-list-name__link"><?php echo esc_html($eventgallery_name); ?></span>
<?php endif; ?>
                        <?php if ($eventgallery_isDefault || $eventgallery_preselected || !$eventgallery_method->isPublished() || $eventgallery_missing): ?>
                            <span class="eg-list-badges">
                                <?php if ($eventgallery_isDefault): ?>
                                    <span class="badge bg-secondary" data-eg-badge="default"><?php echo esc_html($this->t('JDEFAULT')); ?></span>
                                <?php endif; ?>
                                <?php if ($eventgallery_preselected): ?>
                                    <span class="badge eg-badge-neutral" data-eg-badge="preselected"><?php echo esc_html($this->t('COM_EVENTGALLERY_METHODS_PRESELECTED')); ?></span>
                                <?php endif; ?>
                                <?php if (!$eventgallery_method->isPublished()): ?>
                                    <span class="badge eg-badge-warning" data-eg-badge="unpublished"><?php echo esc_html($this->t('JUNPUBLISHED')); ?></span>
                                <?php endif; ?>
                                <?php if ($eventgallery_missing): ?>
                                    <span class="badge eg-badge-warning" data-eg-badge="plugin-missing"><?php echo esc_html($this->t('COM_EVENTGALLERY_METHODS_PLUGIN_MISSING')); ?></span>
                                <?php endif; ?>
                            </span>
                        <?php endif; ?>
                        <?php if ($eventgallery_fits !== [] || $eventgallery_method instanceof ShippingMethod): ?>
                            <span class="eg-list-badges" data-eg-fits>
                                <?php if ($eventgallery_fits !== []): ?>
                                    <span class="visually-hidden"><?php echo esc_html($this->t('COM_EVENTGALLERY_METHODS_FITS_LABEL')); ?></span>
                                    <?php foreach ($eventgallery_fits as $eventgallery_word): ?>
                                        <span class="badge eg-badge-neutral"><?php echo esc_html($eventgallery_word); ?></span>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                                <?php if ($eventgallery_method instanceof ShippingMethod): ?>
                                    <span class="badge eg-badge-neutral" data-eg-address><?php echo esc_html($this->t($eventgallery_method->needsAddressData() ? 'COM_EVENTGALLERY_SHIPPINGMETHODS_ASKS_ADDRESS' : 'COM_EVENTGALLERY_SHIPPINGMETHODS_NO_ADDRESS')); ?></span>
                                <?php endif; ?>
                            </span>
                        <?php endif; ?>
                        <?php if ($eventgallery_description !== ''): ?>
                            <span class="eg-list-muted d-none d-md-block"><?php echo esc_html($eventgallery_description); ?></span>
                        <?php endif; ?>
                        <?php // the provider or rule and the price come from md; below, the name cell carries them ?>
                        <span class="eg-list-muted d-md-none"><?php echo esc_html($eventgallery_second); ?> · <?php echo esc_html($eventgallery_price['price']); ?></span>
                    </th>
<?php if ($eventgallery_kind === 'surcharge'): ?>
                    <td class="d-none d-md-table-cell" data-eg-rule>
<?php else: ?>
                    <td class="d-none d-md-table-cell" data-eg-provider>
<?php endif; ?>
                        <?php if ($eventgallery_missing && $eventgallery_kind !== 'surcharge'): ?>
                            <span class="eg-list-warning"><?php echo esc_html($this->t('COM_EVENTGALLERY_METHODS_PLUGIN_MISSING')); ?></span>
                            <span class="eg-list-code"><?php echo esc_html($eventgallery_method->getStoredClassName()); ?></span>
                        <?php else: ?>
                            <?php echo esc_html($eventgallery_second); ?>
                        <?php endif; ?>
                    </td>
                    <td class="d-none d-md-table-cell text-end eg-list-price" data-eg-price>
                        <span class="eg-list-price__amount"><?php echo esc_html($eventgallery_price['price']); ?></span>
                        <?php if ($eventgallery_price['vat'] !== ''): ?>
                            <span class="eg-list-muted"><?php echo esc_html($eventgallery_price['vat']); ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="text-center">
                        <?php $this->showPublished($eventgallery_method->isPublished(), $eventgallery_i, $eventgallery_listName . '.', $this->canChange, $eventgallery_name); ?>
                    </td>
                    <?php if ($eventgallery_hasDefault): ?>
                        <td class="text-center">
                            <?php if ($eventgallery_isDefault): ?>
                                <span class="icon-star eg-list-default" aria-hidden="true" title="<?php echo esc_attr($this->t('COM_EVENTGALLERY_' . $eventgallery_upper . '_IS_DEFAULT')); ?>"></span>
                                <span class="visually-hidden"><?php echo esc_html($this->t('COM_EVENTGALLERY_' . $eventgallery_upper . '_IS_DEFAULT')); ?></span>
                            <?php elseif (!$eventgallery_missing && $this->canChange):
                                $eventgallery_makeDefault = $this->t('COM_EVENTGALLERY_METHODS_MAKE_DEFAULT', $eventgallery_name); ?>
                                <button type="button" class="btn btn-sm eg-list-action js-grid-item-action"
                                        data-item-id="cb<?php echo esc_attr($eventgallery_i); ?>" data-item-task="<?php echo esc_attr($eventgallery_listName); ?>.default" data-eg-make-default
                                        title="<?php echo esc_attr($eventgallery_makeDefault); ?>"><span class="icon-star" aria-hidden="true"></span><span class="visually-hidden"><?php echo esc_html($eventgallery_makeDefault); ?></span></button>
                            <?php endif; ?>
                        </td>
                    <?php endif; ?>
                    <td class="text-center text-nowrap d-none d-md-table-cell">
                        <?php if ($this->canChange):
                            $this->show('list/arrows', [
                                'i' => $eventgallery_i,
                                'name' => $eventgallery_name,
                                'up' => $eventgallery_i > 0 ? $eventgallery_listName . '.orderup' : '',
                                'down' => $eventgallery_i < $eventgallery_count - 1 ? $eventgallery_listName . '.orderdown' : '',
                            ]);
                        endif; ?>
                    </td>
                    <td class="d-none d-lg-table-cell eg-list-id"><?php echo esc_html($eventgallery_id); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>

        <?php // the free version: what Event Gallery Extended adds, in the words of the banner of the overview ?>
        <?php if ($this->showExtendedOffer && $this->offers('extended offer') && isset($eventgallery_extendedBenefits[$eventgallery_kind])): ?>
            <div class="alert alert-info eg-list-alert" data-eg-extended-hint>
                <span class="icon-info-circle" aria-hidden="true"></span>
                <span>
                    <?php echo wp_kses_post($this->t('COM_EVENTGALLERY_METHODS_EXTENDED_HINT', $this->t($eventgallery_extendedBenefits[$eventgallery_kind]))); ?>
                    <a href="<?php echo esc_url($this->compareUrl); ?>" target="_blank" rel="noopener"><?php echo esc_html($this->t('COM_EVENTGALLERY_EXTENDED_COMPARE')); ?>
                        <span class="visually-hidden"><?php echo esc_html($this->t('JBROWSERTARGET_NEW')); ?></span></a>
                </span>
            </div>
        <?php endif; ?>
    </div>

    <?php IF ($this->offers('formtoken')) { $this->show('form/token'); } ?>
    <input type="hidden" name="task" value="" />
    <input type="hidden" name="boxchecked" value="0" />

</form>
