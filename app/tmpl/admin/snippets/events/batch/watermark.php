<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Administrator\Library\Event\EventBatchOptions;

defined('ABSPATH') || exit;
/**
 * Keep the watermarks, the default watermark, or a watermark.
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 */
?>
<label id="batch-watermark-lbl" for="batch-watermark" class="form-label"><?php echo esc_html($this->t('COM_EVENTGALLERY_BATCH_WATERMARK_LABEL')); ?></label>
<select name="batch[watermark]" id="batch-watermark" class="form-select">
    <option value=""><?php echo esc_html($this->t('COM_EVENTGALLERY_BATCH_WATERMARK_KEEP')); ?></option>
    <?php // as in the event form: -1 leaves the events without a watermark of their own, so they get the default one ?>
    <option value="-1"><?php echo esc_html(EventBatchOptions::defaultWatermark()); ?></option>
    <?php foreach (EventBatchOptions::watermarks() as $eventgallery_option): ?>
        <option value="<?php echo esc_attr($eventgallery_option['value']); ?>"><?php echo esc_html($eventgallery_option['text']); ?></option>
    <?php endforeach; ?>
</select>
