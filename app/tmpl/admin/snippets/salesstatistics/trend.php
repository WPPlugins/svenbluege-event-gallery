<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Administrator\Library\Common\Period;
use Svenbluege\Component\Eventgallery\Administrator\Library\Salesstatistics\SalesStatistics;
use Svenbluege\Component\Eventgallery\Site\Library\Container;

defined('ABSPATH') || exit;

/**
 * The trend: the paid orders of the period per month - per year for all time and for periods of
 * more than two years -, each with a bar of its revenue relative to the best month or year (the
 * width SalesStatistics::trend() counts), the month in the language and the time zone of the user.
 *
 *   $this->show('salesstatistics/trend', ['trend' => $trend, 'summary' => $summary]);
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 * @var array $values
 */

$eventgallery_byYear = $values['trend']['unit'] === 'year';
$eventgallery_rows = $values['trend']['rows'];

?>
<section class="card eg-stats-card" aria-labelledby="eg-stats-trend">
    <div class="card-header eg-form-card__header">
        <h2 id="eg-stats-trend"><?php echo esc_html($this->t('COM_EVENTGALLERY_SALESSTATISTICS_SALES_TRENDS')); ?></h2>
        <span class="eg-stats-card__note"><?php echo esc_html($this->t($eventgallery_byYear ? 'COM_EVENTGALLERY_SALESSTATISTICS_TREND_NOTE_YEAR' : 'COM_EVENTGALLERY_SALESSTATISTICS_TREND_NOTE_MONTH')); ?></span>
    </div>
    <?php if ($values['summary']->paidOrders === 0): ?>
        <p class="eg-stats-card__empty"><?php echo esc_html($this->t('COM_EVENTGALLERY_SALESSTATISTICS_NO_SALES')); ?></p>
    <?php else: ?>
        <table class="table eg-stats-table" id="eg-stats-trend-table">
            <thead>
            <tr>
                <th scope="col"><?php echo esc_html($this->t($eventgallery_byYear ? 'COM_EVENTGALLERY_SALESSTATISTICS_YEAR' : 'COM_EVENTGALLERY_SALESSTATISTICS_MONTH')); ?></th>
                <th scope="col" class="text-end"><?php echo esc_html($this->t('COM_EVENTGALLERY_SALESSTATISTICS_ORDERS')); ?></th>
                <th scope="col" class="eg-stats-table__bar"><span class="visually-hidden"><?php echo esc_html($this->t('COM_EVENTGALLERY_SALESSTATISTICS_REVENUE_BAR')); ?></span></th>
                <th scope="col" class="text-end"><?php echo esc_html($this->t('COM_EVENTGALLERY_SALESSTATISTICS_REVENUE')); ?></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($eventgallery_rows as $eventgallery_row):
                $eventgallery_label = Container::dates()->format((string)Period::utc($eventgallery_row->start), $eventgallery_byYear ? 'Y' : 'M Y');
                ?>
                <tr>
                    <th scope="row" class="text-nowrap"><?php echo esc_html($eventgallery_label); ?></th>
                    <td class="text-end"><?php echo esc_html((int)$eventgallery_row->orders); ?></td>
                    <td class="eg-stats-table__bar">
                        <span class="eg-stats-bar" aria-hidden="true"><span class="eg-stats-bar__fill" style="--eg-stats-bar-width: <?php echo esc_attr($eventgallery_row->width); ?>%"></span></span>
                    </td>
                    <td class="text-end text-nowrap"><?php echo esc_html(SalesStatistics::money($eventgallery_row->revenue)); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
