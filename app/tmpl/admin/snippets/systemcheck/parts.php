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
 * Rows of the installed parts of the system check (systemcheck/default): the name, the element,
 * whether the part is switched off, its type and folder, its version.
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 * @var array $values parts: the parts, each with name, element, type, folder, version and enabled
 */

?>
<?php foreach ($values['parts'] as $eventgallery_part): ?>
        <tr data-eg-systemcheck-extension="<?php echo esc_attr($eventgallery_part->element); ?>">
            <th scope="row" class="eg-list-name">
                <span class="eg-list-name__link"><?php echo esc_html($eventgallery_part->name); ?></span>
                <code class="eg-list-muted"><?php echo esc_html($eventgallery_part->element); ?></code>
                <?php if (!$eventgallery_part->enabled): ?>
                    <span class="badge bg-secondary"><?php echo esc_html($this->t('COM_EVENTGALLERY_SYSTEMCHECK_DISABLED')); ?></span>
                <?php endif; ?>
            </th>
            <td class="d-none d-md-table-cell"><span class="eg-list-muted"><?php echo esc_html($eventgallery_part->type . ($eventgallery_part->folder !== '' ? ' · ' . $eventgallery_part->folder : '')); ?></span></td>
            <td class="text-end text-nowrap"><?php echo esc_html($eventgallery_part->version); ?></td>
        </tr>
    <?php endforeach; ?>
