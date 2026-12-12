<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Site\Library\Container;

defined('ABSPATH') || exit;

/**
 * The record lines at the end of a card in the right column of an edit form: when the record was
 * created and changed and by whom, the events which use it, and its ID - read-only, not fields.
 * Nothing for a record which is not saved yet (id below 1), so a page shows it without a check.
 *
 *   'after' => ['form/record', [
 *       'id'         => $id,                    // the saved record, 0 for a new one
 *       'created'    => null,                   // a date as stored, or null
 *       'modified'   => null,                   // a date as stored, or null
 *       'modifiedBy' => null,                   // who saved it last, or null
 *       'events'     => null,                   // the number of events which use it, or null for none of this
 *       'eventsUrl'  => '',                     // the event list filtered by the record
 *       'hook'       => 'data-eg-event-record', // the test hook of the event or the image form, or ''
 *   ]],
 *
 * The dates come from the dates port in the format DATE_FORMAT_LC5 of the language. See
 * documentation_internal/concepts/backend-design.md, "Forms".
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 * @var array $values
 */

$eventgallery_id = (int)($values['id'] ?? 0);
if ($eventgallery_id < 1) {
    return;
}

$eventgallery_created = $values['created'] ?? null;
$eventgallery_modified = $values['modified'] ?? null;
$eventgallery_modifiedBy = $values['modifiedBy'] ?? null;
$eventgallery_events = $values['events'] ?? null;
$eventgallery_hook = (string)($values['hook'] ?? '');
// the name is printed where the sentence has its placeholder, as text
$eventgallery_by = preg_split('~%(?:1\$)?s~', $this->t('COM_EVENTGALLERY_EVENT_RECORD_BY'), 2);

?>
<dl class="eg-form-record"<?php if ($eventgallery_hook === 'data-eg-event-record'): ?> data-eg-event-record<?php endif; ?><?php if ($eventgallery_hook === 'data-eg-file-record'): ?> data-eg-file-record<?php endif; ?>>
    <?php if ($eventgallery_created !== null): ?>
        <dt><?php echo esc_html($this->t('COM_EVENTGALLERY_EVENT_RECORD_CREATED')); ?></dt>
        <dd data-eg-record="created"><?php echo esc_html(Container::dates()->format((string)$eventgallery_created, 'DATE_FORMAT_LC5')); ?></dd>
    <?php endif; ?>
    <?php if ($eventgallery_modified !== null): ?>
        <dt><?php echo esc_html($this->t('COM_EVENTGALLERY_EVENT_RECORD_MODIFIED')); ?></dt>
        <dd data-eg-record="modified">
            <?php echo esc_html(Container::dates()->format((string)$eventgallery_modified, 'DATE_FORMAT_LC5')); ?>
            <?php if ($eventgallery_modifiedBy !== null): ?>
                <span class="eg-form-record__by" data-eg-record="modified-by"><?php echo esc_html($eventgallery_by[0]); ?><?php if (isset($eventgallery_by[1])): ?><?php echo esc_html((string)$eventgallery_modifiedBy); ?><?php echo esc_html($eventgallery_by[1]); ?><?php endif; ?></span>
            <?php endif; ?>
        </dd>
    <?php endif; ?>
    <?php if ($eventgallery_events !== null): ?>
        <dt><?php echo esc_html($this->t('COM_EVENTGALLERY_ACCOUNTS_HEADING_USED_BY')); ?></dt>
        <dd data-eg-record="used-by">
            <?php if ((int)$eventgallery_events > 0): ?>
                <a href="<?php echo esc_url((string)($values['eventsUrl'] ?? '')); ?>"><?php echo esc_html($this->plural('COM_EVENTGALLERY_ACCOUNTS_N_EVENTS', (int)$eventgallery_events)); ?></a>
            <?php else: ?>
                <?php echo esc_html($this->t('COM_EVENTGALLERY_ACCOUNTS_NO_EVENTS')); ?>
            <?php endif; ?>
        </dd>
    <?php endif; ?>
    <dt><?php echo esc_html($this->t('JGLOBAL_FIELD_ID_LABEL')); ?></dt>
    <dd data-eg-record="id"><?php echo esc_html($eventgallery_id); ?></dd>
</dl>
