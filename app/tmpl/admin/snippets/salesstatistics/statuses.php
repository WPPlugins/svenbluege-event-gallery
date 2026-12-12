<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Administrator\Library\Salesstatistics\SalesStatistics;
use Svenbluege\Component\Eventgallery\Site\Library\OrderStatus;

defined('ABSPATH') || exit;

/**
 * The orders of the period - paid or not - by order, payment and shipping status, each status with
 * the dot of the order screens, the number of orders and their value.
 *
 *   $this->show('salesstatistics/statuses', ['cards' => $cards, 'summary' => $summary]);   // SalesStatistics::statusCards()
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 * @var array $values
 */

$eventgallery_cards = [
    OrderStatus::TYPE_ORDER => 'COM_EVENTGALLERY_SALESSTATISTICS_ORDER_STATUS',
    OrderStatus::TYPE_PAYMENT => 'COM_EVENTGALLERY_SALESSTATISTICS_PAYMENT_STATUS',
    OrderStatus::TYPE_SHIPPING => 'COM_EVENTGALLERY_SALESSTATISTICS_SHIPPING_STATUS',
];
$eventgallery_summary = $values['summary'];
$eventgallery_allOrders = $this->plural('COM_EVENTGALLERY_SALESSTATISTICS_ALL_ORDERS_VALUE', $eventgallery_summary->allOrders, SalesStatistics::money($eventgallery_summary->allValue));

?>
<section class="card eg-stats-card" aria-labelledby="eg-stats-statuses">
    <div class="card-header eg-form-card__header">
        <h2 id="eg-stats-statuses"><?php echo esc_html($this->t('COM_EVENTGALLERY_SALESSTATISTICS_STATUS_MATRIX')); ?></h2>
        <span class="eg-stats-card__note"><?php echo esc_html($this->t('COM_EVENTGALLERY_SALESSTATISTICS_STATUS_NOTE', $eventgallery_allOrders)); ?></span>
    </div>
    <div class="eg-stats__statuses">
        <?php foreach ($eventgallery_cards as $eventgallery_type => $eventgallery_titleKey): ?>
            <table class="table eg-stats-table" data-eg-stats-statuses="<?php echo esc_attr((int)$eventgallery_type); ?>">
                <caption class="eg-stats-table__caption"><?php echo esc_html($this->t($eventgallery_titleKey)); ?></caption>
                <thead>
                <tr>
                    <th scope="col"><?php echo esc_html($this->t('COM_EVENTGALLERY_SALESSTATISTICS_STATUS')); ?></th>
                    <th scope="col" class="text-end"><?php echo esc_html($this->t('COM_EVENTGALLERY_SALESSTATISTICS_ORDERS')); ?></th>
                    <th scope="col" class="text-end"><?php echo esc_html($this->t('COM_EVENTGALLERY_SALESSTATISTICS_ORDER_VALUE')); ?></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($values['cards'][$eventgallery_type] ?? [] as $eventgallery_row):
                    /** @var OrderStatus $status */
                    $eventgallery_status = $eventgallery_row->status;
                    $eventgallery_color = $eventgallery_status->getMarkerColor();
                    ?>
                    <tr data-eg-stats-status="<?php echo esc_attr((int)$eventgallery_status->getId()); ?>">
                        <th scope="row">
                            <span class="eg-order-status__state">
                                <span class="eg-status-dot"<?php if ($eventgallery_color !== ''): ?> style="--eg-order-status-color: <?php echo esc_attr($eventgallery_color); ?>"<?php endif; ?> aria-hidden="true"></span>
                                <?php echo esc_html($eventgallery_status->getDisplayName()); ?>
                            </span>
                        </th>
                        <td class="text-end"><?php echo esc_html($eventgallery_row->orders); ?></td>
                        <td class="text-end text-nowrap"><?php echo esc_html(SalesStatistics::money($eventgallery_row->value)); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endforeach; ?>
    </div>
</section>
