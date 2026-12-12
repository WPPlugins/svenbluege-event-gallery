<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Administrator\Library\Salesstatistics\SalesStatistics;

defined('ABSPATH') || exit;

/**
 * The formats sold in the period, by revenue: the display name buyers see as the link to the
 * format, the internal name and the format group below it, the badge Digital. A format deleted
 * since keeps its row as "Deleted format (id n)", so the totals stay complete.
 *
 *   $this->show('salesstatistics/formats', ['formats' => $formats]);   // SalesStatistics::salesByFormat()
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 * @var array $values
 */

$eventgallery_formats = $values['formats'];

?>
<section class="card eg-stats-card" aria-labelledby="eg-stats-formats">
    <div class="card-header eg-form-card__header">
        <h2 id="eg-stats-formats"><?php echo esc_html($this->t('COM_EVENTGALLERY_SALESSTATISTICS_SALES_BY_TYPE')); ?></h2>
        <span class="eg-stats-card__note"><?php echo esc_html($this->t('COM_EVENTGALLERY_SALESSTATISTICS_PAID_NOTE')); ?></span>
    </div>
    <?php if (empty($eventgallery_formats)): ?>
        <p class="eg-stats-card__empty"><?php echo esc_html($this->t('COM_EVENTGALLERY_SALESSTATISTICS_NO_SALES')); ?></p>
    <?php else: ?>
        <table class="table eg-stats-table" id="eg-stats-formats-table">
            <thead>
            <tr>
                <th scope="col"><?php echo esc_html($this->t('COM_EVENTGALLERY_SALESSTATISTICS_IMAGE_TYPE')); ?></th>
                <th scope="col" class="text-end"><?php echo esc_html($this->t('COM_EVENTGALLERY_SALESSTATISTICS_SOLD')); ?></th>
                <th scope="col" class="text-end"><?php echo esc_html($this->t('COM_EVENTGALLERY_SALESSTATISTICS_REVENUE')); ?></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($eventgallery_formats as $eventgallery_format):
                $eventgallery_exists = $eventgallery_format->formatid !== null;
                $eventgallery_sub = $eventgallery_format->groupName !== ''
                    ? $this->t('COM_EVENTGALLERY_SALESSTATISTICS_FORMAT_SUB', $eventgallery_format->internalName, $eventgallery_format->groupName)
                    : (string)$eventgallery_format->internalName;
                ?>
                <tr>
                    <th scope="row" class="eg-list-name">
                        <?php if ($eventgallery_exists): ?>
                            <a class="eg-list-name__link" href="<?php echo esc_url($this->url('index.php?option=com_eventgallery&task=imagetype.edit&id=' . (int)$eventgallery_format->formatid)); ?>"><?php echo esc_html($eventgallery_format->name); ?></a>
                            <?php if ((int)$eventgallery_format->isdigital === 1): ?>
                                <span class="badge bg-info"><?php echo esc_html($this->t('COM_EVENTGALLERY_SALESSTATISTICS_DIGITAL')); ?></span>
                            <?php endif; ?>
                            <?php if ($eventgallery_sub !== '' && $eventgallery_sub !== $eventgallery_format->name): ?>
                                <span class="eg-list-muted"><?php echo esc_html($eventgallery_sub); ?></span>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="eg-list-name__link"><?php echo esc_html($this->t('COM_EVENTGALLERY_SALESSTATISTICS_FORMAT_GONE', (int)$eventgallery_format->imagetypeid)); ?></span>
                            <span class="eg-list-muted"><?php echo esc_html($this->t('COM_EVENTGALLERY_SALESSTATISTICS_FORMAT_GONE_NOTE')); ?></span>
                        <?php endif; ?>
                    </th>
                    <td class="text-end"><?php echo esc_html((int)$eventgallery_format->quantitySold); ?></td>
                    <td class="text-end text-nowrap"><?php echo esc_html(SalesStatistics::money($eventgallery_format->totalRevenue)); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
