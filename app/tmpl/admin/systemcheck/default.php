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
 * The system check: one line which says whether anything needs attention, the tiles (the tiles of
 * the order page), the database checks next to the installed parts, the checks of the site, and
 * the technical details for support, collapsed. A failing database check leads to where the
 * platform applies what is missing (Joomla's System > Maintenance > Database); the fixes are in
 * the toolbar. "Copy for support" copies the hidden text at the end (media/backend/js/CopyText.js),
 * the line under the toolbar says what it holds. Styles: media/backend/css/systemcheck.css.
 *
 * One template over the report each platform fills (Library\SystemCheck\SystemReport): a part the
 * report does not have stays out - Joomla has the database checks and the installed parts, the
 * WordPress plugin the rows of its checks. See documentation_internal/concepts/system-check.md.
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\SystemCheck\SystemReport $this->report
 */

$eventgallery_report = $this->report;
$eventgallery_database = $eventgallery_report->database;
$eventgallery_counts = $eventgallery_database['counts'] ?? [];
$eventgallery_total = array_sum($eventgallery_counts);
$eventgallery_statusBadge = [
    'ok' => ['bg-success', 'COM_EVENTGALLERY_SYSTEMCHECK_STATUS_OK'],
    'error' => ['bg-danger', 'COM_EVENTGALLERY_SYSTEMCHECK_STATUS_ERROR'],
    'skipped' => ['bg-secondary', 'COM_EVENTGALLERY_SYSTEMCHECK_STATUS_SKIPPED'],
    'unchecked' => ['bg-warning text-dark', 'COM_EVENTGALLERY_SYSTEMCHECK_STATUS_UNCHECKED'],
];
$eventgallery_problemRows = array_values(array_filter($eventgallery_database['rows'] ?? [], static fn($eventgallery_row) => $eventgallery_row->status === 'error' || $eventgallery_row->status === 'unchecked'));
$eventgallery_partsOpen = array_slice($eventgallery_report->parts, 0, $eventgallery_report->partsOpen);
$eventgallery_partsMore = array_slice($eventgallery_report->parts, $eventgallery_report->partsOpen);
$eventgallery_disabled = count(array_filter($eventgallery_report->parts, static fn($eventgallery_part) => !$eventgallery_part->enabled));

?>
<form action="<?php echo esc_url($this->url('index.php?option=com_eventgallery&view=systemcheck')); ?>" method="post" name="adminForm" id="adminForm">
<div id="j-main-container" class="j-main-container eg-systemcheck">

    <?php // under the toolbar, next to "Copy for support", which names it in aria-describedby ?>
    <p class="eg-list-intro" id="eg-systemcheck-copy-note"><?php echo esc_html($this->t('COM_EVENTGALLERY_SYSTEMCHECK_COPY_NOTE')); ?></p>

    <?php if (empty($eventgallery_report->problems)): ?>
        <div class="alert alert-success eg-systemcheck__verdict" data-eg-systemcheck-verdict="fine">
            <span class="icon-check" aria-hidden="true"></span>
            <div>
                <strong><?php echo esc_html($this->t('COM_EVENTGALLERY_SYSTEMCHECK_FINE')); ?></strong>
                <?php echo esc_html($eventgallery_report->fineDetail); ?>
            </div>
        </div>
    <?php else: ?>
        <div class="alert alert-warning eg-systemcheck__verdict" data-eg-systemcheck-verdict="attention">
            <span class="icon-warning" aria-hidden="true"></span>
            <div>
                <strong><?php echo esc_html($this->plural('COM_EVENTGALLERY_SYSTEMCHECK_ATTENTION', count($eventgallery_report->problems))); ?></strong>
                <ul class="eg-systemcheck__problems">
                    <?php foreach ($eventgallery_report->problems as $eventgallery_problem): ?>
                        <li><?php echo esc_html($eventgallery_problem); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    <?php endif; ?>

    <div class="eg-order-overview eg-systemcheck__tiles">
<?php foreach ($eventgallery_report->tiles as $eventgallery_tile): ?>
        <div class="eg-order-overview__tile" data-eg-systemcheck-tile="<?php echo esc_attr($eventgallery_tile['id']); ?>">
            <span class="eg-order-overview__label"><?php echo esc_html($eventgallery_tile['label']); ?></span>
            <span class="eg-order-overview__value eg-order-overview__value--large"><?php echo esc_html($eventgallery_tile['value']); ?></span>
<?php if (isset($eventgallery_tile['detail'])): ?>
            <span class="eg-order-overview__detail"><?php echo esc_html($eventgallery_tile['detail']); ?></span>
<?php elseif (!empty($eventgallery_tile['apart'])): ?>
            <span class="eg-order-overview__detail">
                <?php if (isset($eventgallery_tile['status'])): ?>
                    <span class="badge <?php echo esc_attr($eventgallery_tile['status']['class']); ?>"><?php echo esc_html($eventgallery_tile['status']['text']); ?></span>
                <?php endif; ?>
                <?php if (($eventgallery_tile['note'] ?? '') !== ''): ?>
                    <?php echo esc_html($eventgallery_tile['note']); ?>
                <?php endif; ?>
            </span>
<?php else: ?>
            <span class="eg-order-overview__detail">
                <?php if (isset($eventgallery_tile['status'])): ?>
                    <span class="badge <?php echo esc_attr($eventgallery_tile['status']['class']); ?>"><?php echo esc_html($eventgallery_tile['status']['text']); ?></span>
                    <?php echo esc_html($eventgallery_tile['note'] ?? ''); ?>
                <?php endif; ?>
            </span>
<?php endif; ?>
        </div>
<?php endforeach; ?>
    </div>

<?php if ($eventgallery_database !== null || $eventgallery_report->parts !== []): ?>
    <div class="eg-systemcheck__pair">
<?php if ($eventgallery_database !== null): ?>
        <section class="card eg-stats-card" id="eg-systemcheck-database" aria-labelledby="eg-systemcheck-database-heading">
            <div class="card-header eg-form-card__header">
                <h2 id="eg-systemcheck-database-heading"><?php echo esc_html($this->t('COM_EVENTGALLERY_SYSTEMCHECK_DATABASE')); ?></h2>
                <span class="eg-stats-card__note"><?php echo esc_html($this->plural('COM_EVENTGALLERY_SYSTEMCHECK_N_CHECKS', $eventgallery_total)); ?></span>
                <span class="eg-systemcheck__badges">
                    <?php foreach ($eventgallery_counts as $eventgallery_status => $eventgallery_count): ?>
                        <?php if ($eventgallery_count > 0): ?>
                            <span class="badge <?php echo esc_attr($eventgallery_statusBadge[$eventgallery_status][0]); ?>" data-eg-systemcheck-count="<?php echo esc_attr($eventgallery_status); ?>"><?php echo esc_html($eventgallery_count . ' ' . $this->t($eventgallery_statusBadge[$eventgallery_status][1])); ?></span>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </span>
            </div>

            <?php if ($eventgallery_database['schemaVersion'] === null): ?>
                <div class="eg-systemcheck__norow">
                    <strong><?php echo esc_html($this->t('COM_EVENTGALLERY_SYSTEMCHECK_NO_VERSION')); ?></strong>
                    <p><?php echo esc_html($this->t('COM_EVENTGALLERY_SYSTEMCHECK_NO_VERSION_HELP', $eventgallery_database['target'])); ?></p>
                </div>
            <?php endif; ?>

            <?php if (!empty($eventgallery_problemRows)): ?>
                <table class="table eg-stats-table" id="eg-systemcheck-problems">
                    <caption class="visually-hidden"><?php echo esc_html($this->t('COM_EVENTGALLERY_SYSTEMCHECK_PROBLEMS_CAPTION')); ?></caption>
                    <tbody>
                    <?php foreach ($eventgallery_problemRows as $eventgallery_row): ?>
                        <tr>
                            <th scope="row" class="eg-list-name">
                                <span><?php echo esc_html($eventgallery_row->message); ?></span>
                                <span class="eg-list-muted"><?php echo esc_html($this->t('COM_EVENTGALLERY_SYSTEMCHECK_FROM_FILE', $eventgallery_row->file)); ?></span>
                            </th>
                            <td><span class="badge <?php echo esc_attr($eventgallery_statusBadge[$eventgallery_row->status][0]); ?>"><?php echo esc_html($this->t($eventgallery_statusBadge[$eventgallery_row->status][1])); ?></span></td>
                            <td class="text-end">
                                <?php if ($eventgallery_database['schemaVersion'] !== null): ?>
                                    <a href="<?php echo esc_url($eventgallery_database['link']); ?>"><?php echo esc_html($this->t('COM_EVENTGALLERY_SYSTEMCHECK_FIX_IN_JOOMLA')); ?></a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>

            <p class="eg-systemcheck__summary" data-eg-systemcheck-summary>
                <?php echo esc_html($eventgallery_total > 0 ? $this->t('COM_EVENTGALLERY_SYSTEMCHECK_DB_SUMMARY', $eventgallery_counts['ok'], $eventgallery_counts['skipped']) : $this->t('COM_EVENTGALLERY_SYSTEMCHECK_DB_NO_FILES')); ?>
            </p>
        </section>
<?php endif; ?>

<?php if ($eventgallery_report->parts !== []): ?>
        <section class="card eg-stats-card" id="eg-systemcheck-parts" aria-labelledby="eg-systemcheck-parts-heading">
            <div class="card-header eg-form-card__header">
                <h2 id="eg-systemcheck-parts-heading"><?php echo esc_html($this->t('COM_EVENTGALLERY_SYSTEMCHECK_EVENTGALLERY_INSTALLED_ELEMENTS')); ?></h2>
                <span class="eg-stats-card__note"><?php echo esc_html($this->plural('COM_EVENTGALLERY_SYSTEMCHECK_N_EXTENSIONS', count($eventgallery_report->parts))); ?></span>
                <span class="eg-systemcheck__badges">
                    <?php if ($eventgallery_disabled === 0): ?>
                        <span class="badge bg-success"><?php echo esc_html($this->t('COM_EVENTGALLERY_SYSTEMCHECK_ALL_ENABLED')); ?></span>
                    <?php else: ?>
                        <span class="badge bg-secondary"><?php echo esc_html($this->plural('COM_EVENTGALLERY_SYSTEMCHECK_N_DISABLED', $eventgallery_disabled)); ?></span>
                    <?php endif; ?>
                </span>
            </div>
            <table class="table eg-stats-table" id="eg-systemcheck-extensions">
                <caption class="visually-hidden"><?php echo esc_html($this->t('COM_EVENTGALLERY_SYSTEMCHECK_EXTENSIONS_CAPTION')); ?></caption>
                <tbody>
                <?php $this->show('systemcheck/parts', ['parts' => $eventgallery_partsOpen]); ?>
                </tbody>
            </table>
            <?php if (!empty($eventgallery_partsMore)): ?>
                <details class="eg-disclosure eg-stats-card__more">
                    <summary><?php echo esc_html($this->plural('COM_EVENTGALLERY_SYSTEMCHECK_SHOW_MORE', count($eventgallery_partsMore))); ?></summary>
                    <table class="table eg-stats-table">
                        <caption class="visually-hidden"><?php echo esc_html($this->t('COM_EVENTGALLERY_SYSTEMCHECK_EXTENSIONS_CAPTION')); ?></caption>
                        <tbody>
                        <?php $this->show('systemcheck/parts', ['parts' => $eventgallery_partsMore]); ?>
                        </tbody>
                    </table>
                </details>
            <?php endif; ?>
        </section>
<?php endif; ?>
    </div>
<?php endif; ?>
<?php if ($eventgallery_report->rows !== []): ?>
    <section class="card eg-stats-card eg-systemcheck__checks" id="eg-systemcheck-checks" aria-labelledby="eg-systemcheck-checks-heading">
        <div class="card-header eg-form-card__header">
            <h2 id="eg-systemcheck-checks-heading"><?php echo esc_html($this->t('COM_EVENTGALLERY_SYSTEMCHECK_CHECKS')); ?></h2>
            <span class="eg-stats-card__note"><?php echo esc_html($this->plural('COM_EVENTGALLERY_SYSTEMCHECK_N_CHECKS', count($eventgallery_report->rows))); ?></span>
        </div>
        <table class="table eg-stats-table" id="eg-systemcheck-rows">
            <caption class="visually-hidden"><?php echo esc_html($this->t('COM_EVENTGALLERY_SYSTEMCHECK_CHECKS_CAPTION')); ?></caption>
            <thead>
                <tr>
                    <th scope="col"><?php echo esc_html($this->t('COM_EVENTGALLERY_SYSTEMCHECK_CHECK')); ?></th>
                    <th scope="col"><?php echo esc_html($this->t('COM_EVENTGALLERY_SYSTEMCHECK_FOUND')); ?></th>
                    <th scope="col"><?php echo esc_html($this->t('COM_EVENTGALLERY_SYSTEMCHECK_RESULT')); ?></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($eventgallery_report->rows as $eventgallery_row): ?>
                <tr data-eg-check="<?php echo esc_attr($eventgallery_row['ok'] ? 'ok' : 'failed'); ?>" data-eg-systemcheck-row="<?php echo esc_attr($eventgallery_row['id']); ?>">
                    <th scope="row" class="eg-list-name"><?php echo esc_html($eventgallery_row['label']); ?></th>
                    <td><?php echo esc_html($eventgallery_row['value']); ?></td>
                    <td><span class="badge <?php echo esc_attr($eventgallery_row['ok'] ? 'bg-success' : 'bg-danger'); ?>"><?php echo esc_html($this->t($eventgallery_row['ok'] ? 'COM_EVENTGALLERY_SYSTEMCHECK_STATUS_OK' : 'COM_EVENTGALLERY_SYSTEMCHECK_MISSING')); ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </section>
<?php endif; ?>

    <details class="card eg-disclosure eg-systemcheck__details" data-eg-systemcheck-details>
        <summary class="card-header">
            <strong><?php echo esc_html($this->t('COM_EVENTGALLERY_SYSTEMCHECK_DETAILS')); ?></strong>
            <span class="eg-stats-card__note"><?php echo esc_html($this->t('COM_EVENTGALLERY_SYSTEMCHECK_DETAILS_NOTE')); ?></span>
        </summary>
        <div class="card-body eg-systemcheck__blocks">
            <div>
                <h3 id="eg-systemcheck-options"><?php echo esc_html($this->t('COM_EVENTGALLERY_SYSTEMCHECK_EVENTGALLERY_OPTIONS')); ?>
                    <span class="eg-stats-card__note"><?php echo esc_html($this->t('COM_EVENTGALLERY_SYSTEMCHECK_OPTIONS_NOTE')); ?></span></h3>
                <pre class="eg-systemcheck__pre" tabindex="0" role="region" aria-labelledby="eg-systemcheck-options" data-eg-systemcheck-options><?php echo esc_html($eventgallery_report->optionsText); ?></pre>
            </div>
            <div>
                <h3 id="eg-systemcheck-versions"><?php echo esc_html($this->t('COM_EVENTGALLERY_SYSTEMCHECK_VERSIONS')); ?></h3>
                <pre class="eg-systemcheck__pre" tabindex="0" role="region" aria-labelledby="eg-systemcheck-versions"><?php echo esc_html($eventgallery_report->versionsText); ?></pre>
            </div>
            <?php if (empty($eventgallery_report->logs)): ?>
                <p class="eg-systemcheck__wide"><?php echo esc_html($this->t('COM_EVENTGALLERY_SYSTEMCHECK_NO_LOG')); ?></p>
            <?php endif; ?>
            <?php foreach ($eventgallery_report->logs as $eventgallery_log => $eventgallery_lines): $eventgallery_logId = 'eg-systemcheck-log-' . preg_replace('/[^a-z0-9]+/i', '-', (string) $eventgallery_log); ?>
                <div class="eg-systemcheck__wide">
                    <h3 id="<?php echo esc_attr($eventgallery_logId); ?>"><?php echo esc_html($this->t('COM_EVENTGALLERY_SYSTEMCHECK_LOG', $eventgallery_log)); ?>
                        <span class="eg-stats-card__note"><?php echo esc_html($this->plural('COM_EVENTGALLERY_SYSTEMCHECK_LOG_NOTE', $eventgallery_report->logLines)); ?></span></h3>
                    <pre class="eg-systemcheck__pre" tabindex="0" role="region" aria-labelledby="<?php echo esc_attr($eventgallery_logId); ?>"><?php echo esc_html(implode("\n", $eventgallery_lines)); ?></pre>
                </div>
            <?php endforeach; ?>
        </div>
    </details>

    <pre class="visually-hidden" id="eg-systemcheck-support" aria-hidden="true"><?php echo esc_html($eventgallery_report->supportText); ?></pre>

    <input type="hidden" name="task" value="">
    <?php IF ($this->offers('formtoken')) { $this->show('form/token'); } ?>
</div>
</form>
