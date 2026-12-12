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
 * The overview at the top of the order page (order/default.php): number and dates, customer,
 * items, total.
 *
 *   $this->show('order/overview', ['page' => $page]);   // Order\OrderPageData::of()
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 * @var array $values
 */
$eventgallery_page = $values['page'];
$eventgallery_overview = $eventgallery_page['overview'];

?>
<section class="card eg-order-overview" aria-label="<?php echo esc_attr($this->t('COM_EVENTGALLERY_ORDER_OVERVIEW')); ?>">
    <div class="eg-order-overview__tile">
        <span class="eg-order-overview__label"><?php echo esc_html($this->t('COM_EVENTGALLERY_ORDER_OVERVIEW_ORDER')); ?></span>
        <span class="eg-order-overview__value eg-order-overview__value--large"><?php echo esc_html($eventgallery_page['number']); ?></span>
        <?php if ($eventgallery_overview['placed'] !== ''): ?>
            <span class="eg-order-overview__detail"><?php echo esc_html($this->t('COM_EVENTGALLERY_ORDER_OVERVIEW_PLACED', $eventgallery_overview['placed'])); ?></span>
        <?php endif; ?>
        <?php if ($eventgallery_overview['changed'] !== ''): ?>
            <span class="eg-order-overview__detail"><?php echo esc_html($this->t('COM_EVENTGALLERY_ORDER_OVERVIEW_CHANGED', $eventgallery_overview['changed'])); ?></span>
        <?php endif; ?>
    </div>
    <div class="eg-order-overview__tile">
        <span class="eg-order-overview__label"><?php echo esc_html($this->t('COM_EVENTGALLERY_ORDER_OVERVIEW_CUSTOMER')); ?></span>
        <span class="eg-order-overview__value"><?php echo esc_html($eventgallery_overview['name']); ?></span>
        <?php if ($eventgallery_overview['email'] !== ''): ?>
            <a class="eg-order-overview__detail" href="<?php echo esc_url('mailto:' . $eventgallery_overview['email']); ?>"><?php echo esc_html($eventgallery_overview['email']); ?></a>
        <?php endif; ?>
    </div>
    <div class="eg-order-overview__tile">
        <span class="eg-order-overview__label"><?php echo esc_html($this->t('COM_EVENTGALLERY_ORDER_OVERVIEW_ITEMS')); ?></span>
        <span class="eg-order-overview__value"><?php echo esc_html($this->plural('COM_EVENTGALLERY_ORDER_OVERVIEW_PIECES', $eventgallery_overview['pieces'])); ?></span>
        <span class="eg-order-overview__detail"><?php echo esc_html($this->plural('COM_EVENTGALLERY_ORDER_OVERVIEW_POSITIONS', $eventgallery_overview['positions'])); ?></span>
    </div>
    <div class="eg-order-overview__tile">
        <span class="eg-order-overview__label"><?php echo esc_html($this->t('COM_EVENTGALLERY_ORDER_OVERVIEW_TOTAL')); ?></span>
        <span class="eg-order-overview__value eg-order-overview__value--large"><?php echo esc_html($eventgallery_overview['total']); ?></span>
        <span class="eg-order-overview__detail"><?php echo esc_html($this->t('COM_EVENTGALLERY_ORDER_VAT_HINT_WITH_PLACEHOLDER', $eventgallery_overview['tax'])); ?></span>
    </div>
</section>
