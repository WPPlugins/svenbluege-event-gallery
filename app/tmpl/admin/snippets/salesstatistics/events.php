<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Administrator\Library\Salesstatistics\SalesStatistics;
use Svenbluege\Component\Eventgallery\Site\Library\Container;

defined('ABSPATH') || exit;

/**
 * The events with sales in the period - a page of the list, sorted by the headings Event, Date
 * and Revenue (the date and the revenue descending at the first click) and paged below, both
 * printed by the platform. The title opens the event form, the number of images the image list of
 * the event, "Sold images" the dialog with the images of the event sold in the period. Below md
 * the date, the orders and the items move under the title. The date of an event is shown as it
 * is stored, without a time zone.
 *
 *   $this->show('salesstatistics/events', ['items' => $items]);   // SalesStatistics::events()
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 * @var array $values
 */

$eventgallery_items = $values['items'];

?>
<section class="card eg-stats-card" aria-labelledby="eg-stats-events">
    <div class="card-header eg-form-card__header">
        <h2 id="eg-stats-events"><?php echo esc_html($this->t('COM_EVENTGALLERY_SALESSTATISTICS_SALES_PER_FOLDER')); ?></h2>
        <span class="eg-stats-card__note"><?php echo esc_html($this->t('COM_EVENTGALLERY_SALESSTATISTICS_PAID_NOTE')); ?></span>
    </div>
    <?php if (empty($eventgallery_items)): ?>
        <p class="eg-stats-card__empty"><?php echo esc_html($this->t('COM_EVENTGALLERY_SALESSTATISTICS_NO_SALES')); ?></p>
    <?php else: ?>
        <table class="table eg-stats-table" id="eg-stats-events-table">
            <thead>
            <tr>
                <th scope="col"><?php $this->showSortHeading('COM_EVENTGALLERY_SALESSTATISTICS_FOLDER', 'name'); ?></th>
                <th scope="col" class="d-none d-md-table-cell"><?php $this->showSortHeading('COM_EVENTGALLERY_SALESSTATISTICS_DATE', 'date', 'DESC'); ?></th>
                <th scope="col" class="d-none d-md-table-cell text-end"><?php echo esc_html($this->t('COM_EVENTGALLERY_SALESSTATISTICS_ORDERS')); ?></th>
                <th scope="col" class="d-none d-md-table-cell text-end"><?php echo esc_html($this->t('COM_EVENTGALLERY_SALESSTATISTICS_ITEMS_HEADING')); ?></th>
                <th scope="col" class="text-end"><?php $this->showSortHeading('COM_EVENTGALLERY_SALESSTATISTICS_REVENUE', 'revenue', 'DESC'); ?></th>
                <th scope="col"><span class="visually-hidden"><?php echo esc_html($this->t('COM_EVENTGALLERY_SALESSTATISTICS_SOLD_IMAGES')); ?></span></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($eventgallery_items as $eventgallery_row):
                $eventgallery_event = !empty($eventgallery_row->folderid) ? SalesStatistics::eventOf((string)$eventgallery_row->folder) : null;
                $eventgallery_date = !empty($eventgallery_row->folderdate) ? Container::dates()->formatAsItIs((string)$eventgallery_row->folderdate, 'DATE_FORMAT_LC4') : '';
                $eventgallery_numbers = $this->t('COM_EVENTGALLERY_SALESSTATISTICS_EVENT_NUMBERS', (int)$eventgallery_row->orderCount, (int)$eventgallery_row->quantitySold);
                ?>
                <tr>
                    <th scope="row" class="eg-list-name">
                        <?php if ($eventgallery_event !== null): ?>
                            <a class="eg-list-name__link" href="<?php echo esc_url($this->url('index.php?option=com_eventgallery&task=event.edit&id=' . (int)$eventgallery_row->folderid)); ?>"
                               title="<?php echo esc_attr($this->t('COM_EVENTGALLERY_SALESSTATISTICS_EDIT_EVENT', $eventgallery_row->title)); ?>"><?php echo esc_html($eventgallery_row->title); ?></a>
                            <a class="eg-list-muted" href="<?php echo esc_url($this->url('index.php?option=com_eventgallery&view=files&folderid=' . (int)$eventgallery_row->folderid)); ?>"
                               title="<?php echo esc_attr($this->t('COM_EVENTGALLERY_SALESSTATISTICS_EVENT_IMAGES_TITLE', $eventgallery_row->title)); ?>"><?php echo esc_html($this->plural('COM_EVENTGALLERY_SALESSTATISTICS_EVENT_IMAGES', (int)$eventgallery_event->getFileCount(false))); ?></a>
                        <?php else: ?>
                            <span class="eg-list-name__link"><?php echo esc_html($eventgallery_row->title); ?></span>
                            <span class="badge bg-secondary"><?php echo esc_html($this->t('COM_EVENTGALLERY_SALESSTATISTICS_EVENT_GONE')); ?></span>
                        <?php endif; ?>
                        <span class="eg-list-muted d-md-none"><?php echo esc_html(implode(' · ', array_filter([$eventgallery_date, $eventgallery_numbers]))); ?></span>
                    </th>
                    <td class="d-none d-md-table-cell text-nowrap"><?php echo esc_html($eventgallery_date); ?></td>
                    <td class="d-none d-md-table-cell text-end"><?php echo esc_html((int)$eventgallery_row->orderCount); ?></td>
                    <td class="d-none d-md-table-cell text-end"><?php echo esc_html((int)$eventgallery_row->quantitySold); ?></td>
                    <td class="text-end text-nowrap"><?php echo esc_html(SalesStatistics::money((float)$eventgallery_row->totalRevenue)); ?></td>
                    <td class="text-end">
                        <?php $eventgallery_label = $this->t('COM_EVENTGALLERY_SALESSTATISTICS_SOLD_IMAGES_OF', $eventgallery_row->title); ?>
                        <button type="button" class="btn btn-sm btn-outline-secondary eg-stats__open" data-eg-stats-open="<?php echo esc_attr((string)$eventgallery_row->folder); ?>"
                                data-eg-stats-title="<?php echo esc_attr($eventgallery_row->title); ?>" aria-haspopup="dialog"
                                aria-label="<?php echo esc_attr($eventgallery_label); ?>" title="<?php echo esc_attr($eventgallery_label); ?>">
                            <span class="icon-images" aria-hidden="true"></span>
                        </button>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <div class="eg-stats-card__footer">
            <?php $this->showListFooter(); ?>
        </div>
    <?php endif; ?>
</section>
