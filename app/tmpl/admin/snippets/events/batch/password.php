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
 * A new password for the selected events, or "Remove the password" (batch[password_remove],
 * Event\EventBatch::password()); media/backend/js/EventList.js switches the input off while the
 * box is ticked.
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 */
?>
<div class="eg-events-batch__group">
    <label id="batch-password-lbl" for="batch-password" class="form-label"><?php echo esc_html($this->t('COM_EVENTGALLERY_BATCH_PASSWORD_LABEL')); ?></label>
    <input type="text" class="form-control" id="batch-password" name="batch[password]" autocomplete="off" aria-describedby="batch-password-desc" />
    <div class="form-text" id="batch-password-desc"><?php echo esc_html($this->t('COM_EVENTGALLERY_BATCH_PASSWORD_DESC')); ?></div>
    <div class="form-check mt-2">
        <input class="form-check-input" type="checkbox" id="batch-password-remove" name="batch[password_remove]" value="1" data-eg-batch-password-remove aria-controls="batch-password" />
        <label class="form-check-label" for="batch-password-remove"><?php echo esc_html($this->t('COM_EVENTGALLERY_BATCH_PASSWORD_REMOVE')); ?></label>
    </div>
</div>
