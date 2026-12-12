<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Administrator\Library\Watermark\WatermarkListData;
use Svenbluege\Component\Eventgallery\Site\Library\Watermark;

defined('ABSPATH') || exit;

/**
 * The watermarks, in their order: a preview on the landscape sample, the name as the link to the
 * form with where the watermark sits and how big it is, published, the default star - "no default"
 * is a valid state, so the star of the default is a button which removes it - and the arrows from
 * md. The building blocks are those of every small list (lists.css). See
 * documentation_internal/concepts/watermarks.md, "The list".
 *
 * On the view context of the backend: every value through its context, the check boxes and the
 * state toggle printed by the platform, the arrows and the token as snippets
 * (concepts/output-contract.md).
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\View\Watermarks\HtmlView $this
 */

$eventgallery_count = count($this->items);

?>

<form action="<?php echo esc_url($this->url('index.php?option=com_eventgallery&view=watermarks')); ?>"
      method="post" name="adminForm" id="adminForm">

    <div id="j-main-container" class="j-main-container">
        <p class="eg-list-intro"><?php echo esc_html($this->t('COM_EVENTGALLERY_WATERMARKS_INTRO')); ?></p>

        <details class="card eg-disclosure eg-list-help" data-eg-remember-open="eventgallery.watermarks.help">
            <summary class="card-header"><?php echo esc_html($this->t('COM_EVENTGALLERY_WATERMARKS_HELP_TITLE')); ?></summary>
            <div class="card-body">
                <?php foreach ([1, 2, 3] as $eventgallery_paragraph): ?>
                    <p><?php echo esc_html($this->t('COM_EVENTGALLERY_WATERMARKS_HELP_' . $eventgallery_paragraph)); ?></p>
                <?php endforeach; ?>
                <p class="mb-0">
                    <a href="<?php echo esc_url($this->t('COM_EVENTGALLERY_HELP_URL') . '/manage-watermarks'); ?>" target="_blank" rel="noopener"><?php echo esc_html($this->t('COM_EVENTGALLERY_WATERMARKS_HELP_MANUAL')); ?>
                        <span class="visually-hidden"><?php echo esc_html($this->t('JBROWSERTARGET_NEW')); ?></span></a>
                </p>
            </div>
        </details>

        <?php if ($eventgallery_count === 0) : ?>
            <div class="alert alert-info eg-list-empty" data-eg-empty>
                <span class="icon-info-circle" aria-hidden="true"></span><span class="visually-hidden"><?php echo esc_html($this->t('INFO')); ?></span>
                <?php echo esc_html($this->t('COM_EVENTGALLERY_WATERMARKS_EMPTY')); ?>
                <a href="<?php echo esc_url($this->url('index.php?option=com_eventgallery&task=watermark.add')); ?>"><?php echo esc_html($this->t('COM_EVENTGALLERY_WATERMARKS_EMPTY_CREATE')); ?></a>
            </div>
        <?php else : ?>

        <table class="table eg-list-table eg-watermarks" id="watermarkList">
            <caption class="visually-hidden"><?php echo esc_html($this->t('COM_EVENTGALLERY_WATERMARKS_TABLE_CAPTION')); ?></caption>
            <thead>
                <tr>
                    <td class="w-1 text-center">
                        <?php $this->showCheckAll(); ?>
                    </td>
                    <th scope="col" class="w-1 d-none d-md-table-cell"><span class="visually-hidden"><?php echo esc_html($this->t('COM_EVENTGALLERY_WATERMARKS_HEADING_PREVIEW')); ?></span></th>
                    <th scope="col"><?php echo esc_html($this->t('COM_EVENTGALLERY_WATERMARK')); ?></th>
                    <th scope="col" class="w-1 text-center"><span class="eg-list-heading"><?php echo esc_html($this->t('JPUBLISHED')); ?></span><span class="icon-publish eg-list-heading-icon" aria-hidden="true"></span></th>
                    <th scope="col" class="w-1 text-center"><span class="eg-list-heading"><?php echo esc_html($this->t('JDEFAULT')); ?></span><span class="icon-star eg-list-heading-icon" aria-hidden="true"></span></th>
                    <th scope="col" class="w-1 text-center d-none d-md-table-cell"><?php echo esc_html($this->t('JGRID_HEADING_ORDERING')); ?></th>
                    <th scope="col" class="w-1 d-none d-lg-table-cell"><?php echo esc_html($this->t('JGRID_HEADING_ID')); ?></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach (array_values($this->items) as $eventgallery_i => $eventgallery_watermark) :
                /** @var Watermark $watermark */
                $eventgallery_id = (int)$eventgallery_watermark->getId();
                $eventgallery_name = (string)$eventgallery_watermark->getName();
                $eventgallery_description = trim((string)$eventgallery_watermark->getDescription());
                ?>
                <tr class="row<?php echo esc_attr($eventgallery_i % 2); ?>"
                    data-eg-default="<?php echo esc_attr($eventgallery_watermark->isDefault() ? 1 : 0); ?>" data-eg-published="<?php echo esc_attr($eventgallery_watermark->isPublished() ? 1 : 0); ?>">
                    <td class="text-center">
                        <?php $this->showCheckbox($eventgallery_i, $eventgallery_id, $eventgallery_name); ?>
                    </td>
                    <td class="d-none d-md-table-cell">
                        <img class="eg-list-thumb" src="<?php echo esc_url(WatermarkListData::previewUrl($eventgallery_watermark)); ?>" alt="" width="64" height="48" loading="lazy" data-eg-watermark-preview>
                    </td>
                    <th scope="row" class="eg-list-name">
                        <a class="eg-list-name__link" href="<?php echo esc_url($this->url('index.php?option=com_eventgallery&task=watermark.edit&id=' . $eventgallery_id)); ?>"><?php echo esc_html($eventgallery_name); ?></a>
                        <?php if ($eventgallery_watermark->isDefault() || !$eventgallery_watermark->isPublished()): ?>
                            <span class="eg-list-badges">
                                <?php if ($eventgallery_watermark->isDefault()): ?>
                                    <span class="badge bg-secondary" data-eg-badge="default"><?php echo esc_html($this->t('JDEFAULT')); ?></span>
                                <?php endif; ?>
                                <?php if (!$eventgallery_watermark->isPublished()): ?>
                                    <span class="badge eg-badge-warning" data-eg-badge="unpublished"><?php echo esc_html($this->t('JUNPUBLISHED')); ?></span>
                                <?php endif; ?>
                            </span>
                        <?php endif; ?>
                        <span class="eg-list-muted" data-eg-watermark-summary><?php echo esc_html(WatermarkListData::summary($eventgallery_watermark)); ?></span>
                        <?php if ($eventgallery_description !== ''): ?>
                            <span class="eg-list-muted d-none d-md-block"><?php echo esc_html($eventgallery_description); ?></span>
                        <?php endif; ?>
                        <?php if ($eventgallery_watermark->isDefault() && !$eventgallery_watermark->isPublished()): ?>
                            <span class="eg-list-warning"><?php echo esc_html($this->t('COM_EVENTGALLERY_WATERMARKS_DEFAULT_UNPUBLISHED')); ?></span>
                        <?php endif; ?>
                    </th>
                    <td class="text-center">
                        <?php $this->showPublished($eventgallery_watermark->isPublished(), $eventgallery_i, 'watermarks.', $this->canChange, $eventgallery_name); ?>
                    </td>
                    <td class="text-center">
                        <?php if ($eventgallery_watermark->isDefault() && !$this->canChange): ?>
                            <span class="icon-star eg-list-default" aria-hidden="true" title="<?php echo esc_attr($this->t('COM_EVENTGALLERY_WATERMARKS_IS_DEFAULT')); ?>"></span>
                            <span class="visually-hidden"><?php echo esc_html($this->t('COM_EVENTGALLERY_WATERMARKS_IS_DEFAULT')); ?></span>
                        <?php elseif ($eventgallery_watermark->isDefault()):
                            $eventgallery_removeDefault = $this->t('COM_EVENTGALLERY_WATERMARKS_REMOVE_DEFAULT', $eventgallery_name); ?>
                            <button type="button" class="btn btn-sm eg-list-action eg-list-action--current js-grid-item-action"
                                    data-item-id="cb<?php echo esc_attr($eventgallery_i); ?>" data-item-task="watermarks.undefault"
                                    title="<?php echo esc_attr($eventgallery_removeDefault); ?>"><span class="icon-star" aria-hidden="true"></span><span class="visually-hidden"><?php echo esc_html($eventgallery_removeDefault); ?></span></button>
                        <?php elseif ($this->canChange):
                            $eventgallery_makeDefault = $this->t('COM_EVENTGALLERY_WATERMARKS_MAKE_DEFAULT', $eventgallery_name); ?>
                            <button type="button" class="btn btn-sm eg-list-action js-grid-item-action"
                                    data-item-id="cb<?php echo esc_attr($eventgallery_i); ?>" data-item-task="watermarks.default" data-eg-make-default
                                    title="<?php echo esc_attr($eventgallery_makeDefault); ?>"><span class="icon-star" aria-hidden="true"></span><span class="visually-hidden"><?php echo esc_html($eventgallery_makeDefault); ?></span></button>
                        <?php endif; ?>
                    </td>
                    <td class="text-center text-nowrap d-none d-md-table-cell">
                        <?php if ($this->canChange):
                            $this->show('list/arrows', [
                                'i' => $eventgallery_i,
                                'name' => $eventgallery_name,
                                'up' => $eventgallery_i > 0 ? 'watermarks.orderup' : '',
                                'down' => $eventgallery_i < $eventgallery_count - 1 ? 'watermarks.orderdown' : '',
                            ]);
                        endif; ?>
                    </td>
                    <td class="d-none d-lg-table-cell eg-list-id"><?php echo esc_html($eventgallery_id); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>

    <?php IF ($this->offers('formtoken')) { $this->show('form/token'); } ?>
    <input type="hidden" name="task" value="" />
    <input type="hidden" name="boxchecked" value="0" />

</form>
