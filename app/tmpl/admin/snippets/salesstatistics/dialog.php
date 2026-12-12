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
 * The dialog "Sold images" of an event: a native dialog which media/backend/js/SalesStatistics.js
 * fills with the answer of the platform (SalesStatistics::dialogAnswer()) - thumbnail, image (the
 * link to its form), orders, sold, revenue - as text, never as markup. Below md, as in the table
 * of the events, Orders and Sold are a line under the image (data-eg-stats-numbers), so the name
 * and the revenue fit a phone. Escape and the close buttons close it, and the focus goes back to
 * the button which opened it.
 *
 *   $this->show('salesstatistics/dialog');
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 */

?>
<dialog class="eg-dialog eg-stats-dialog" id="eg-stats-dialog" aria-labelledby="eg-stats-dialog-heading" data-eg-stats-dialog
        data-eg-stats-loading="<?php echo esc_attr($this->t('COM_EVENTGALLERY_SALESSTATISTICS_DIALOG_LOADING')); ?>"
        data-eg-stats-error="<?php echo esc_attr($this->t('COM_EVENTGALLERY_SALESSTATISTICS_ERROR_LOADING')); ?>"
        data-eg-stats-empty="<?php echo esc_attr($this->t('COM_EVENTGALLERY_SALESSTATISTICS_DIALOG_EMPTY')); ?>"
        data-eg-stats-numbers="<?php echo esc_attr($this->t('COM_EVENTGALLERY_SALESSTATISTICS_DIALOG_NUMBERS')); ?>">
    <div class="eg-dialog__header">
        <h2 id="eg-stats-dialog-heading" data-eg-stats-dialog-title></h2>
        <span class="eg-stats-card__note"><?php echo esc_html($this->t('COM_EVENTGALLERY_SALESSTATISTICS_DIALOG_NOTE')); ?></span>
        <button type="button" class="btn-close" data-eg-stats-dialog-close aria-label="<?php echo esc_attr($this->t('JCLOSE')); ?>"></button>
    </div>
    <div class="eg-dialog__body">
        <p class="eg-stats-dialog__status" role="status" data-eg-stats-dialog-status></p>
        <table class="table eg-stats-table" data-eg-stats-dialog-table hidden>
            <thead>
            <tr>
                <th scope="col"><?php echo esc_html($this->t('COM_EVENTGALLERY_SALESSTATISTICS_IMAGE')); ?></th>
                <th scope="col" class="d-none d-md-table-cell text-end"><?php echo esc_html($this->t('COM_EVENTGALLERY_SALESSTATISTICS_ORDERS')); ?></th>
                <th scope="col" class="d-none d-md-table-cell text-end"><?php echo esc_html($this->t('COM_EVENTGALLERY_SALESSTATISTICS_SOLD')); ?></th>
                <th scope="col" class="text-end"><?php echo esc_html($this->t('COM_EVENTGALLERY_SALESSTATISTICS_REVENUE')); ?></th>
            </tr>
            </thead>
            <tbody data-eg-stats-dialog-rows></tbody>
        </table>
    </div>
    <div class="eg-dialog__footer">
        <button type="button" class="btn btn-outline-secondary" data-eg-stats-dialog-close><?php echo esc_html($this->t('JCLOSE')); ?></button>
    </div>
</dialog>
