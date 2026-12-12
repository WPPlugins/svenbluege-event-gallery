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
 * Keep the user groups of the selected events, or replace them with the groups chosen here
 * (batch[usergroup_action] = keep | replace, Event\EventBatch::userGroups()). The select is off
 * while Keep is chosen; media/backend/js/EventList.js switches it on with Replace. The groups are
 * the groups of the platform (the groups port): Joomla's with the '- ' of their level, the Super
 * Users included; the roles of WordPress.
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 */
$eventgallery_options = EventBatchOptions::groups();
?>
<fieldset class="eg-events-batch__group">
    <legend class="form-label"><?php echo esc_html($this->t('COM_EVENTGALLERY_BATCH_USERGROUP_LABEL')); ?></legend>
    <div class="form-check">
        <input class="form-check-input" type="radio" name="batch[usergroup_action]" id="batch-usergroup-keep" value="keep" checked data-eg-batch-usergroup-action aria-controls="batch-usergroup">
        <label class="form-check-label" for="batch-usergroup-keep"><?php echo esc_html($this->t('COM_EVENTGALLERY_BATCH_USERGROUP_KEEP')); ?></label>
    </div>
    <div class="form-check">
        <input class="form-check-input" type="radio" name="batch[usergroup_action]" id="batch-usergroup-replace" value="replace" data-eg-batch-usergroup-action aria-controls="batch-usergroup">
        <label class="form-check-label" for="batch-usergroup-replace"><?php echo esc_html($this->t('COM_EVENTGALLERY_BATCH_USERGROUP_REPLACE')); ?></label>
    </div>
    <label for="batch-usergroup" class="visually-hidden"><?php echo esc_html($this->t('COM_EVENTGALLERY_BATCH_USERGROUP_SELECT')); ?></label>
    <select multiple name="batch[usergroup][]" id="batch-usergroup" class="form-select eg-events-batch__usergroups" size="5" disabled>
        <?php foreach ($eventgallery_options as $eventgallery_option): ?>
            <option value="<?php echo esc_attr($eventgallery_option['value']); ?>"><?php echo esc_html($eventgallery_option['text']); ?></option>
        <?php endforeach; ?>
    </select>
</fieldset>
