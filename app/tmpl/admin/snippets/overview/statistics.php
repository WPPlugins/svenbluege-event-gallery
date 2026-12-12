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
 * The counters of the page and the two cleanup actions. The numbers come from
 * Library\Overview\OverviewStatistics; the missing thumbnails arrive later, see
 * media/backend/js/MissingThumbnails.js. The cleanup actions stand only where the platform offers
 * the clean-up: as a link where the view made an address (Joomla: it carries the token), as a
 * small form which posts the task with the token where the view names the task (WordPress).
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 * @var array<string, int> $this->statistics the counters
 * @var array<string, string> $this->cleanupUrls the addresses of the two cleanup tasks, by files and carts
 * @var array<string, string> $this->cleanupTasks the two cleanup tasks a form posts, by files and carts
 * @var string $this->version version and build
 */

$eventgallery_statistics = $this->statistics;

// One click deletes rows, so the link or the button says what it removes and asks before it does
// (media/backend/js/ConfirmLink.js).
$eventgallery_cleanup = function (string $eventgallery_task, string $eventgallery_label, string $eventgallery_title, string $eventgallery_confirm): ?array {
    if (!$this->offers('cleanup')) {
        return null;
    }
    $eventgallery_action = ['label' => $eventgallery_label, 'title' => $eventgallery_title, 'confirm' => $eventgallery_confirm];
    if (isset($this->cleanupUrls[$eventgallery_task])) {
        return ['url' => $this->cleanupUrls[$eventgallery_task]] + $eventgallery_action;
    }

    return isset($this->cleanupTasks[$eventgallery_task]) ? ['task' => $this->cleanupTasks[$eventgallery_task]] + $eventgallery_action : null;
};

// label, value, the link below the label
$eventgallery_rows = [
    ['COM_EVENTGALLERY_OVERVIEW_STATISTICS_EVENTS', $eventgallery_statistics['events'], null],
    [
        'COM_EVENTGALLERY_OVERVIEW_STATISTICS_FILES',
        $eventgallery_statistics['files'],
        // Nothing orphaned, nothing to offer: a site owner should not have to read a link
        // which removes zero rows, and the number is the reason to click it.
        $eventgallery_statistics['filesOrphaned'] === 0 ? null : $eventgallery_cleanup(
            'files',
            $this->plural('COM_EVENTGALLERY_OVERVIEW_STATISTICS_FILES_CLEANUP_N', $eventgallery_statistics['filesOrphaned']),
            'COM_EVENTGALLERY_OVERVIEW_STATISTICS_FILES_CLEANUP_TITLE',
            'COM_EVENTGALLERY_OVERVIEW_STATISTICS_FILES_CLEANUP_CONFIRM'
        ),
    ],
    [
        'COM_EVENTGALLERY_OVERVIEW_STATISTICS_CARTS',
        $eventgallery_statistics['carts'],
        $eventgallery_cleanup('carts', $this->t('COM_EVENTGALLERY_OVERVIEW_STATISTICS_CARTS_CLEANUP'), 'COM_EVENTGALLERY_OVERVIEW_STATISTICS_CARTS_CLEANUP_TITLE', 'COM_EVENTGALLERY_OVERVIEW_STATISTICS_CARTS_CLEANUP_CONFIRM'),
    ],
    ['COM_EVENTGALLERY_OVERVIEW_STATISTICS_ORDERS', $eventgallery_statistics['orders'], null],
    ['COM_EVENTGALLERY_OVERVIEW_STATISTICS_DOWNLOADS', $eventgallery_statistics['downloads'], null],
    ['COM_EVENTGALLERY_OVERVIEW_STATISTICS_IMAGEHITS', $eventgallery_statistics['imageHits'], null],
];

?>

<div class="card h-100">
    <h2 class="card-header">
        <span class="icon-chart" aria-hidden="true"></span>
        <?php echo esc_html($this->t('COM_EVENTGALLERY_OVERVIEW_STATISTICS')); ?>
    </h2>
    <ul class="list-group list-group-flush" id="eg-overview-statistics">
        <?php foreach ($eventgallery_rows as [$eventgallery_label, $eventgallery_value, $eventgallery_below]): ?>
            <li class="list-group-item d-flex justify-content-between align-items-start">
                <div>
                    <?php echo esc_html($this->t($eventgallery_label)); ?>
                    <?php if ($eventgallery_below !== null && isset($eventgallery_below['url'])): ?>
                        <div><a class="eg-overview-cleanup" title="<?php echo esc_attr($this->t($eventgallery_below['title'])); ?>" data-eg-confirm="<?php echo esc_attr($this->t($eventgallery_below['confirm'])); ?>" href="<?php echo esc_url($eventgallery_below['url']); ?>"><?php echo esc_html($eventgallery_below['label']); ?></a></div>
                    <?php elseif ($eventgallery_below !== null): ?>
                        <form method="post" action="<?php echo esc_url($this->url('index.php')); ?>">
                            <input type="hidden" name="option" value="com_eventgallery">
                            <input type="hidden" name="task" value="<?php echo esc_attr($eventgallery_below['task']); ?>">
                            <?php IF ($this->offers('formtoken')) { $this->show('form/token'); } ?>
                            <button type="submit" class="eg-overview-cleanup" title="<?php echo esc_attr($this->t($eventgallery_below['title'])); ?>" data-eg-confirm="<?php echo esc_attr($this->t($eventgallery_below['confirm'])); ?>"><?php echo esc_html($eventgallery_below['label']); ?></button>
                        </form>
                    <?php endif; ?>
                </div>
                <span class="fw-bold" data-eg-statistic><?php echo esc_html($eventgallery_value); ?></span>
            </li>
        <?php endforeach; ?>
        <li class="list-group-item d-flex justify-content-between align-items-start">
            <div><?php echo esc_html($this->t('COM_EVENTGALLERY_OVERVIEW_NUMBER_OF_MISSING_THUMBNAILS')); ?></div>
            <span class="fw-bold" data-eg-statistic data-eg-missing-thumbnails-count id="numberofmissingthumbnails"><?php echo esc_html($this->t('COM_EVENTGALLERY_OVERVIEW_NUMBER_OF_MISSING_THUMBNAILS_LOADING')); ?></span>
        </li>
    </ul>
    <div class="card-footer small text-muted">
        <?php echo esc_html($this->t('COM_EVENTGALLERY_OVERVIEW_VERSION')); ?>
        <span data-eg-statistic id="eg-overview-version"><?php echo esc_html($this->version); ?></span>
    </div>
</div>
