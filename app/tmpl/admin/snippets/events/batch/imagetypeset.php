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
 * Keep the format sets, the default set, or a published set.
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 */
$eventgallery_defaultSet = EventBatchOptions::defaultFormatSet();
?>
<label id="batch-imagetypeset-lbl" for="batch-imagetypeset" class="form-label"><?php echo esc_html($this->t('COM_EVENTGALLERY_BATCH_IMAGETYPESET_LABEL')); ?></label>
<select name="batch[imagetypeset]" id="batch-imagetypeset" class="form-select">
    <option value=""><?php echo esc_html($this->t('COM_EVENTGALLERY_BATCH_IMAGETYPESET_KEEP')); ?></option>
    <?php if ($eventgallery_defaultSet !== null): /* 0 as in the event form: no set of its own, the events follow the default set */ ?>
        <option value="0"><?php echo esc_html($this->t('COM_EVENTGALLERY_EVENT_FORMATSET_DEFAULT_OPTION', $eventgallery_defaultSet)); ?></option>
    <?php endif; ?>
    <?php foreach (EventBatchOptions::formatSets() as $eventgallery_option): ?>
        <option value="<?php echo esc_attr($eventgallery_option['value']); ?>"><?php echo esc_html($eventgallery_option['text']); ?></option>
    <?php endforeach; ?>
</select>
