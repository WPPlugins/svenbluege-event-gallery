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

// One tag, added to the selected events or taken from them. The options are written as Joomla's
// select writer writes them, one per line.
/** @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this */
?>
<label id="batch-tags-lbl" for="batch-tag-id" class="form-label"><?php echo esc_html($this->t('COM_EVENTGALLERY_BATCH_TAGS_LABEL')); ?></label>
<select name="batch[tags]" class="form-select" id="batch-tag-id">
    <option value=""><?php echo esc_html($this->t('JLIB_HTML_BATCH_TAG_NOCHANGE')); ?></option>
    <?php foreach (EventBatchOptions::tags() as $eventgallery_option): ?><option value="<?php echo esc_attr($eventgallery_option['value']); ?>"><?php echo esc_html($eventgallery_option['text']); ?></option>
<?php endforeach; ?></select>
<div class="mt-2" role="radiogroup" aria-labelledby="batch-tags-lbl">
    <div class="form-check form-check-inline">
        <input class="form-check-input" type="radio" name="batch[tags_action]" id="batch-tags-action-add" value="add" checked>
        <label class="form-check-label" for="batch-tags-action-add"><?php echo esc_html($this->t('COM_EVENTGALLERY_BATCH_TAGS_ACTION_ADD_LABEL')); ?></label>
    </div>
    <div class="form-check form-check-inline">
        <input class="form-check-input" type="radio" name="batch[tags_action]" id="batch-tags-action-remove" value="remove">
        <label class="form-check-label" for="batch-tags-action-remove"><?php echo esc_html($this->t('COM_EVENTGALLERY_BATCH_TAGS_ACTION_REMOVE_LABEL')); ?></label>
    </div>
</div>
