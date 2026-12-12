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
 * The batch dialog of the event list: what a site owner chooses here is written to the selected
 * events, everything else keeps its value. Event\EventBatch reads the fields batch[...];
 * media/backend/js/EventList.js switches the user group select and the password input on and off.
 * The Process button is the platform's (showTaskButton()): it posts the task with the form of the
 * list. See documentation_internal/concepts/event-screens.md, "The batch dialog".
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 */
?>

            <div class="eg-modal-body eg-events-batch" data-eg-events-batch>
                <p class="eg-events-batch__intro"><?php echo esc_html($this->t('COM_EVENTGALLERY_BATCH_TIP')); ?></p>
                <div class="row g-3">
                    <div class="col-md-6 eg-events-batch__field">
                        <?php $this->show('events/batch/categories'); ?>
                    </div>
                    <div class="col-md-6 eg-events-batch__field">
                        <?php $this->show('events/batch/tags'); ?>
                    </div>
                    <div class="col-md-6 eg-events-batch__field">
                        <?php $this->show('events/batch/imagetypeset'); ?>
                    </div>
                    <div class="col-md-6 eg-events-batch__field">
                        <?php $this->show('events/batch/watermark'); ?>
                    </div>
                    <div class="col-md-6 eg-events-batch__field">
                        <?php $this->show('events/batch/usergroup'); ?>
                    </div>
                    <div class="col-md-6 eg-events-batch__field">
                        <?php $this->show('events/batch/password'); ?>
                    </div>
                </div>
            </div>
            <div class="btn-toolbar p-3">
                <?php // the dialog brings its own close button, so the cancel button of the modal is gone ?>
                <?php $this->showTaskButton('event.batch', 'JGLOBAL_BATCH_PROCESS', 'ms-auto'); ?>

            </div>
