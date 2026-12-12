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
 * The sales statistics, a dashboard for one period: the period in the search tools and in words,
 * the key metrics, the trend next to the formats, the orders by status, the events with sales
 * next to the best sellers, and the recent orders - each card a snippet salesstatistics/<card>.
 * One form carries the period, the order of the event list and its page. The dialog "Sold images"
 * of an event loads its images by fetch from the address of the platform
 * (media/backend/js/SalesStatistics.js). Styles: media/backend/css/salesstatistics.css. See
 * documentation_internal/concepts/sales-statistics.md.
 *
 * On the view context of the backend, on Joomla and in the WordPress plugin: every value through
 * its context, the search tools, the sort headings and the footer printed by the platform, the
 * token as a snippet (concepts/output-contract.md). The view hands over what
 * Salesstatistics\SalesStatistics counts - items (the events of the page), summary, trend,
 * formats, statusCards, topFiles, recentOrders, periodText - and fullOrdering (the sort of the
 * event list) and periodWords (the period as the address of the dialog names it; none on Joomla,
 * which keeps it in the user state).
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 */

?>
<form action="<?php echo esc_url($this->url('index.php?option=com_eventgallery&view=salesstatistics')); ?>"
      method="post" name="adminForm" id="adminForm">

    <div id="j-main-container" class="j-main-container eg-stats"
         data-eg-stats data-eg-stats-url="<?php echo esc_url($this->toolAddress('salesstatistics', 'files', $this->periodWords)); ?>">
        <p class="eg-list-intro"><?php echo esc_html($this->t('COM_EVENTGALLERY_SALESSTATISTICS_INTRO')); ?></p>

        <?php $this->showSearchTools(); ?>

        <p class="eg-stats__period" data-eg-stats-period><?php echo esc_html($this->periodText); ?></p>

        <?php $this->show('salesstatistics/metrics', ['summary' => $this->summary]); ?>

        <div class="eg-stats__pair">
            <?php $this->show('salesstatistics/trend', ['trend' => $this->trend, 'summary' => $this->summary]); ?>
            <?php $this->show('salesstatistics/formats', ['formats' => $this->formats]); ?>
        </div>

        <?php $this->show('salesstatistics/statuses', ['cards' => $this->statusCards, 'summary' => $this->summary]); ?>

        <div class="eg-stats__pair eg-stats__pair--wide">
            <?php $this->show('salesstatistics/events', ['items' => $this->items]); ?>
            <?php $this->show('salesstatistics/topfiles', ['files' => $this->topFiles]); ?>
        </div>

        <?php $this->show('salesstatistics/recentorders', ['orders' => $this->recentOrders]); ?>
    </div>

    <input type="hidden" name="task" value="">
    <input type="hidden" name="list[fullordering]" id="list_fullordering" value="<?php echo esc_attr($this->fullOrdering); ?>">
    <?php if ($this->offers('formtoken')) { $this->show('form/token'); } ?>
</form>

<?php $this->show('salesstatistics/dialog'); ?>
