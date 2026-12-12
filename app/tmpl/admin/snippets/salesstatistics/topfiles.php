<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Administrator\Library\Event\EventListData;
use Svenbluege\Component\Eventgallery\Administrator\Library\File\FileListData;
use Svenbluege\Component\Eventgallery\Administrator\Library\Salesstatistics\SalesStatistics;

defined('ABSPATH') || exit;

/**
 * The best sellers of the period by quantity: rank, thumbnail, the image as the link to its form
 * and its event, sold and revenue. The first five show, the others open below.
 *
 *   $this->show('salesstatistics/topfiles', ['files' => $files]);   // SalesStatistics::topFiles()
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 * @var array $values
 */

$eventgallery_rows = array_values($values['files']);
$eventgallery_open = array_slice($eventgallery_rows, 0, SalesStatistics::TOP_FILES_OPEN);
$eventgallery_more = array_slice($eventgallery_rows, SalesStatistics::TOP_FILES_OPEN);

$eventgallery_renderRows = function (array $eventgallery_rows, int $eventgallery_offset) {
    foreach ($eventgallery_rows as $eventgallery_i => $eventgallery_row):
        $eventgallery_name = SalesStatistics::imageName($eventgallery_row);
        $eventgallery_thumb = FileListData::thumbnail((string)$eventgallery_row->folder, (string)$eventgallery_row->file, SalesStatistics::THUMB_WIDTH);
        $eventgallery_eventTitle = EventListData::titleOf((string)$eventgallery_row->folder);
        ?>
        <tr>
            <td class="eg-stats-table__rank"><?php echo esc_html($eventgallery_offset + $eventgallery_i + 1); ?></td>
            <th scope="row" class="eg-list-name">
                <div class="eg-reports__image">
                    <?php if ($eventgallery_thumb !== ''): ?>
                        <img class="eg-list-thumb eg-stats__thumb" src="<?php echo esc_url($eventgallery_thumb); ?>" alt="" width="48" height="36" loading="lazy">
                    <?php else: ?>
                        <span class="eg-list-thumb eg-stats__thumb" aria-hidden="true"></span>
                    <?php endif; ?>
                    <span class="eg-reports__about">
                        <?php if ($eventgallery_row->fileid !== null): ?>
                            <a class="eg-list-code eg-stats__file" href="<?php echo esc_url($this->url('index.php?option=com_eventgallery&task=file.edit&id=' . (int)$eventgallery_row->fileid . '&return=' . urlencode(base64_encode('index.php?option=com_eventgallery&view=salesstatistics')))); ?>"><?php echo esc_html($eventgallery_name); ?></a>
                        <?php else: ?>
                            <span class="eg-list-code eg-stats__file"><?php echo esc_html($eventgallery_name); ?></span>
                        <?php endif; ?>
                        <span class="eg-list-muted"><?php echo esc_html($eventgallery_eventTitle); ?></span>
                    </span>
                </div>
            </th>
            <td class="text-end"><?php echo esc_html((int)$eventgallery_row->quantitySold); ?></td>
            <td class="text-end text-nowrap"><?php echo esc_html(SalesStatistics::money($eventgallery_row->totalRevenue)); ?></td>
        </tr>
    <?php endforeach;
};

$eventgallery_head = function () { ?>
    <thead>
    <tr>
        <th scope="col" class="eg-stats-table__rank"><span class="visually-hidden"><?php echo esc_html($this->t('COM_EVENTGALLERY_SALESSTATISTICS_RANK')); ?></span></th>
        <th scope="col"><?php echo esc_html($this->t('COM_EVENTGALLERY_SALESSTATISTICS_IMAGE')); ?></th>
        <th scope="col" class="text-end"><?php echo esc_html($this->t('COM_EVENTGALLERY_SALESSTATISTICS_SOLD')); ?></th>
        <th scope="col" class="text-end"><?php echo esc_html($this->t('COM_EVENTGALLERY_SALESSTATISTICS_REVENUE')); ?></th>
    </tr>
    </thead>
<?php };

?>
<section class="card eg-stats-card" aria-labelledby="eg-stats-top">
    <div class="card-header eg-form-card__header">
        <h2 id="eg-stats-top"><?php echo esc_html($this->t('COM_EVENTGALLERY_SALESSTATISTICS_TOP_FILES', SalesStatistics::TOP_FILES)); ?></h2>
        <span class="eg-stats-card__note"><?php echo esc_html($this->t('COM_EVENTGALLERY_SALESSTATISTICS_TOP_NOTE')); ?></span>
    </div>
    <?php if (empty($eventgallery_rows)): ?>
        <p class="eg-stats-card__empty"><?php echo esc_html($this->t('COM_EVENTGALLERY_SALESSTATISTICS_NO_SALES')); ?></p>
    <?php else: ?>
        <table class="table eg-stats-table" id="eg-stats-top-table">
            <?php $eventgallery_head(); ?>
            <tbody>
            <?php $eventgallery_renderRows($eventgallery_open, 0); ?>
            </tbody>
        </table>
        <?php if (!empty($eventgallery_more)): ?>
            <details class="eg-disclosure eg-stats-card__more">
                <summary><?php echo esc_html($this->t('COM_EVENTGALLERY_SALESSTATISTICS_SHOW_MORE', SalesStatistics::TOP_FILES_OPEN + 1, SalesStatistics::TOP_FILES_OPEN + count($eventgallery_more))); ?></summary>
                <table class="table eg-stats-table">
                    <?php $eventgallery_head(); ?>
                    <tbody>
                    <?php $eventgallery_renderRows($eventgallery_more, SalesStatistics::TOP_FILES_OPEN); ?>
                    </tbody>
                </table>
            </details>
        <?php endif; ?>
    <?php endif; ?>
</section>
