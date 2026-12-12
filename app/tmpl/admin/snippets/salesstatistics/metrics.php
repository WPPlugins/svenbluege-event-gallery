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
 * The key metrics of the period: paid orders, revenue, average order value and items sold as
 * tiles (the tiles of the order page, `.eg-order-overview`), and one line which says that they
 * count paid orders only and what is not paid yet, with the link to the orders not paid.
 *
 *   $this->show('salesstatistics/metrics', ['summary' => $summary]);   // SalesStatistics::summary()
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 * @var array $values
 */

$eventgallery_summary = $values['summary'];
$eventgallery_tiles = [
    ['paid', 'COM_EVENTGALLERY_SALESSTATISTICS_PAID_ORDERS', (string)$eventgallery_summary->paidOrders, $this->t('COM_EVENTGALLERY_SALESSTATISTICS_PAID_ORDERS_NOTE')],
    ['revenue', 'COM_EVENTGALLERY_SALESSTATISTICS_REVENUE', SalesStatistics::money($eventgallery_summary->revenue), $this->t('COM_EVENTGALLERY_SALESSTATISTICS_REVENUE_NOTE')],
    ['average', 'COM_EVENTGALLERY_SALESSTATISTICS_AVG_ORDER_VALUE', SalesStatistics::money($eventgallery_summary->average), $this->t('COM_EVENTGALLERY_SALESSTATISTICS_AVG_NOTE')],
    ['items', 'COM_EVENTGALLERY_SALESSTATISTICS_ITEMS', (string)$eventgallery_summary->items, $this->t('COM_EVENTGALLERY_SALESSTATISTICS_ITEMS_NOTE')],
];
$eventgallery_unpaidLink = $this->url('index.php?option=com_eventgallery&view=orders&filter[paymentstatus]=' . OrderStatus::TYPE_PAYMENT_NOT_PAID . '&filter[search]=&filter[orderstatus]=&filter[shippingstatus]=');

?>
<section class="eg-stats__metrics" aria-label="<?php echo esc_attr($this->t('COM_EVENTGALLERY_SALESSTATISTICS_GLOBAL_SUMMARY')); ?>">
    <div class="eg-order-overview eg-stats__tiles">
        <?php foreach ($eventgallery_tiles as [$eventgallery_key, $eventgallery_labelKey, $eventgallery_value, $eventgallery_detail]): ?>
            <div class="eg-order-overview__tile" data-eg-stats-metric="<?php echo esc_attr($eventgallery_key); ?>">
                <span class="eg-order-overview__label"><?php echo esc_html($this->t($eventgallery_labelKey)); ?></span>
                <span class="eg-order-overview__value eg-order-overview__value--large" data-eg-stats-value><?php echo esc_html($eventgallery_value); ?></span>
                <span class="eg-order-overview__detail"><?php echo esc_html($eventgallery_detail); ?></span>
            </div>
        <?php endforeach; ?>
    </div>
    <p class="eg-stats__outstanding" data-eg-stats-outstanding>
        <?php if ($eventgallery_summary->unpaidOrders > 0): ?>
            <?php echo esc_html($this->plural('COM_EVENTGALLERY_SALESSTATISTICS_OUTSTANDING', $eventgallery_summary->unpaidOrders, SalesStatistics::money($eventgallery_summary->unpaidValue))); ?>
            <a href="<?php echo esc_url($eventgallery_unpaidLink); ?>"><?php echo esc_html($this->t('COM_EVENTGALLERY_SALESSTATISTICS_SHOW_UNPAID')); ?></a>
        <?php else: ?>
            <?php echo esc_html($this->t('COM_EVENTGALLERY_SALESSTATISTICS_NOTHING_OUTSTANDING')); ?>
        <?php endif; ?>
    </p>
</section>
