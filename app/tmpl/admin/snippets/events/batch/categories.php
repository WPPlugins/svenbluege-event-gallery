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

// The batch dialog of the event list moves the events into the chosen category; it never copies
// them (a copy of an event would need a folder of its own), so the move is a fixed field. The
// options are written as Joomla's select writer writes them, one per line.
/** @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this */
?>
<label id="batch-category-lbl" for="batch-category-id" class="form-label"><?php echo esc_html($this->t('JCATEGORY')); ?></label>
<select name="batch[category_id]" class="form-select" id="batch-category-id">
    <option value=""><?php echo esc_html($this->t('COM_EVENTGALLERY_BATCH_CATEGORY_KEEP')); ?></option>
    <?php foreach (EventBatchOptions::categories() as $eventgallery_option): ?><option value="<?php echo esc_attr($eventgallery_option['value']); ?>"><?php echo esc_html($eventgallery_option['text']); ?></option>
<?php endforeach; ?></select>
<input type="hidden" name="batch[move_copy]" value="m">
