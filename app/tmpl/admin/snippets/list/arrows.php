<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('ABSPATH') || exit;

/**
 * The arrows of a row which move it one place up or down: quiet icon buttons (.eg-list-action of
 * lists.css) which post the task of the list through the list script of the platform, named after
 * the item ("Move Logo up"). An arrow without a task - at an end of the list - is an empty slot of
 * the same size, so the arrows of all rows stay in line.
 *
 *   $this->show('list/arrows', [
 *       'i'    => $i,                                        // the row: data-item-id="cb<i>"
 *       'name' => $name,                                     // the item, as it is
 *       'up'   => $i > 0 ? 'watermarks.orderup' : '',        // the task, '' at the top
 *       'down' => $i < $count - 1 ? 'watermarks.orderdown' : '',
 *   ]);
 *
 * See documentation_internal/concepts/backend-design.md, "Small lists".
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 * @var array $values
 */

$eventgallery_i = (int)$values['i'];
$eventgallery_name = (string)$values['name'];
$eventgallery_keys = ['up' => 'COM_EVENTGALLERY_LIST_MOVE_UP', 'down' => 'COM_EVENTGALLERY_LIST_MOVE_DOWN'];

foreach ($eventgallery_keys as $eventgallery_direction => $eventgallery_key):
    $eventgallery_task = (string)($values[$eventgallery_direction] ?? '');
    if ($eventgallery_task === ''): ?>
<span class="eg-list-action eg-list-action--placeholder"></span>
    <?php continue;
    endif;
    $eventgallery_label = $this->t($eventgallery_key, $eventgallery_name); ?>
<button type="button" class="btn btn-sm eg-list-action js-grid-item-action" data-eg-move="<?php echo esc_attr($eventgallery_direction); ?>"
        data-item-id="cb<?php echo esc_attr($eventgallery_i); ?>" data-item-task="<?php echo esc_attr($eventgallery_task); ?>"
        title="<?php echo esc_attr($eventgallery_label); ?>"><span class="icon-chevron-<?php echo esc_attr($eventgallery_direction); ?>" aria-hidden="true"></span><span class="visually-hidden"><?php echo esc_html($eventgallery_label); ?></span></button>
<?php endforeach;
