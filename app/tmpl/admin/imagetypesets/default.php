<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Administrator\Library\Format\FormatListData;
use Svenbluege\Component\Eventgallery\Site\Library\ImageTypeSet;

defined('ABSPATH') || exit;

/**
 * The format sets: the default set first, then in the order of the arrows - the order of the set
 * select in the event form. A row shows the formats of the set per tab of the format dialog, its
 * fallback format, where it is used, published, the default star and the arrows. See
 * documentation_internal/concepts/format-screens.md.
 *
 * On the view context of the backend: every value through its context, the check boxes and the
 * state toggle printed by the platform, the arrows and the token as snippets
 * (concepts/output-contract.md). The star posts imagetypesets.default through the list script of
 * the platform (js-grid-item-action), as the arrows do.
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\View\Imagetypesets\HtmlView $this
 */

// a tab line names the first formats of the tab, then how many more
$eventgallery_namesPerTab = 3;
$eventgallery_movableCount = count($this->movable);
$eventgallery_i = 0;

?>

<form action="<?php echo esc_url($this->url('index.php?option=com_eventgallery&view=imagetypesets')); ?>"
      method="post" name="adminForm" id="adminForm">

    <div id="j-main-container" class="j-main-container">
        <p class="eg-list-intro"><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPESETS_INTRO')); ?></p>

        <?php if ($this->shopOff): ?>
            <div class="alert alert-warning eg-list-alert" role="alert" data-eg-shop-off>
                <span class="icon-exclamation-triangle" aria-hidden="true"></span>
                <span>
                    <strong><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPESETS_SHOP_OFF_TITLE')); ?></strong>
                    <?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPESETS_SHOP_OFF_TEXT')); ?>
                    <?php if ($this->optionsUrl !== null): ?>
                        <a href="<?php echo esc_url($this->optionsUrl); ?>"><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPESETS_SHOP_OFF_LINK')); ?></a>
                    <?php endif; ?>
                </span>
            </div>
        <?php endif; ?>

        <?php if (empty($this->items)) : ?>
            <div class="alert alert-info eg-list-empty" data-eg-empty>
                <span class="icon-info-circle" aria-hidden="true"></span><span class="visually-hidden"><?php echo esc_html($this->t('INFO')); ?></span>
                <?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPESETS_EMPTY')); ?>
                <a href="<?php echo esc_url($this->url('index.php?option=com_eventgallery&view=imagetypes')); ?>"><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPESETS_EMPTY_FORMATS')); ?></a>
                ·
                <a href="<?php echo esc_url($this->url('index.php?option=com_eventgallery&task=imagetypeset.add')); ?>"><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPESETS_EMPTY_CREATE')); ?></a>
            </div>
        <?php else : ?>

        <?php if (!$this->hasDefault): ?>
            <div class="alert alert-info eg-list-alert" data-eg-no-default>
                <span class="icon-star" aria-hidden="true"></span>
                <span>
                    <strong><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPESETS_NO_DEFAULT_TITLE')); ?></strong>
                    <?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPESETS_NO_DEFAULT_TEXT')); ?>
                </span>
            </div>
        <?php endif; ?>

        <table class="table eg-list-table eg-formatsets" id="formatSetList">
            <caption class="visually-hidden"><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPESETS_TABLE_CAPTION')); ?></caption>
            <thead>
                <tr>
                    <td class="w-1 text-center">
                        <?php $this->showCheckAll(); ?>
                    </td>
                    <th scope="col"><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPESET')); ?></th>
                    <th scope="col" class="d-none d-md-table-cell"><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPES')); ?></th>
                    <th scope="col" class="d-none d-lg-table-cell"><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPESETS_HEADING_USED_BY')); ?></th>
                    <th scope="col" class="w-1 text-center"><span class="eg-list-heading"><?php echo esc_html($this->t('JPUBLISHED')); ?></span><span class="icon-publish eg-list-heading-icon" aria-hidden="true"></span></th>
                    <th scope="col" class="w-1 text-center"><span class="eg-list-heading"><?php echo esc_html($this->t('JDEFAULT')); ?></span><span class="icon-star eg-list-heading-icon" aria-hidden="true"></span></th>
                    <th scope="col" class="w-1 text-center d-none d-md-table-cell"><?php echo esc_html($this->t('JGRID_HEADING_ORDERING')); ?></th>
                    <th scope="col" class="w-1 d-none d-lg-table-cell"><?php echo esc_html($this->t('JGRID_HEADING_ID')); ?></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($this->items as $eventgallery_item) :
                /** @var ImageTypeSet $item */
                $eventgallery_id = (int)$eventgallery_item->getId();
                $eventgallery_name = (string)$eventgallery_item->getName();
                $eventgallery_summary = $this->summaries[$eventgallery_id];
                $eventgallery_usage = $this->usage[$eventgallery_id] ?? ['events' => 0, 'images' => 0];
                $eventgallery_fallback = $eventgallery_summary['fallback'];
                $eventgallery_position = array_search($eventgallery_id, $this->movable, true);

                // "12 events · 2 images": what names the set as its own
                $eventgallery_usedParts = [];
                if ($eventgallery_usage['events'] > 0) {
                    $eventgallery_usedParts[] = $this->plural('COM_EVENTGALLERY_IMAGETYPESETS_USED_EVENTS', $eventgallery_usage['events']);
                }
                if ($eventgallery_usage['images'] > 0) {
                    $eventgallery_usedParts[] = $this->plural('COM_EVENTGALLERY_IMAGETYPESETS_USED_IMAGES', $eventgallery_usage['images']);
                }
                $eventgallery_usedBy = implode(' · ', $eventgallery_usedParts);

                // the phone line of the Formats column: "13 formats · 3 tabs · fallback: X"
                $eventgallery_summaryParts = [$this->plural('COM_EVENTGALLERY_IMAGETYPESETS_SUMMARY_FORMATS', $eventgallery_summary['count'])];
                if ($eventgallery_summary['count'] > 0) {
                    $eventgallery_summaryParts[] = $this->plural('COM_EVENTGALLERY_IMAGETYPESETS_SUMMARY_TABS', count($eventgallery_summary['tabs']));
                }
                if ($eventgallery_fallback !== null) {
                    $eventgallery_summaryParts[] = $this->t('COM_EVENTGALLERY_IMAGETYPESETS_SUMMARY_FALLBACK', FormatListData::formatName($eventgallery_fallback));
                }
                ?>
                <tr class="row<?php echo esc_attr($eventgallery_i % 2); ?>" data-eg-formatset="<?php echo esc_attr($eventgallery_id); ?>"
                    data-eg-default="<?php echo esc_attr($eventgallery_item->isDefault() ? 1 : 0); ?>" data-eg-published="<?php echo esc_attr($eventgallery_item->isPublished() ? 1 : 0); ?>">
                    <td class="text-center">
                        <?php $this->showCheckbox($eventgallery_i, $eventgallery_id, $eventgallery_name); ?>
                    </td>
                    <th scope="row" class="eg-list-name">
                        <a class="eg-list-name__link" href="<?php echo esc_url($this->url('index.php?option=com_eventgallery&task=imagetypeset.edit&id=' . $eventgallery_id)); ?>"><?php echo esc_html($eventgallery_name); ?></a>
                        <?php if ($eventgallery_item->isDefault() || !$eventgallery_item->isPublished()): ?>
                            <span class="eg-list-badges">
                                <?php if ($eventgallery_item->isDefault()): ?>
                                    <span class="badge bg-secondary" data-eg-badge="default"><?php echo esc_html($this->t('JDEFAULT')); ?></span>
                                <?php endif; ?>
                                <?php if (!$eventgallery_item->isPublished()): ?>
                                    <span class="badge eg-badge-warning" data-eg-badge="unpublished"><?php echo esc_html($this->t('JUNPUBLISHED')); ?></span>
                                <?php endif; ?>
                            </span>
                        <?php endif; ?>
                        <?php if (trim((string)$eventgallery_item->getNote()) !== ''): ?>
                            <span class="eg-list-muted"><?php echo esc_html($eventgallery_item->getNote()); ?></span>
                        <?php endif; ?>
                        <?php // the Formats column comes from md, Used by from lg; below, the name cell carries both ?>
                        <span class="eg-list-muted d-md-none"><?php echo esc_html(implode(' · ', $eventgallery_summaryParts)); ?></span>
                        <span class="eg-list-muted d-lg-none">
                            <?php if ($eventgallery_usedBy !== ''): ?>
                                <?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPESETS_USED_BY', $eventgallery_usedBy)); ?>
                            <?php elseif (!$eventgallery_item->isDefault()): ?>
                                <?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPESETS_NOT_USED')); ?>
                            <?php endif; ?>
                            <?php if ($eventgallery_item->isDefault()): ?>
                                <?php echo esc_html(($eventgallery_usedBy !== '' ? ' · ' : '') . $this->t('COM_EVENTGALLERY_IMAGETYPESETS_DEFAULT_FOR_ALL')); ?>
                            <?php endif; ?>
                        </span>
                    </th>
                    <td class="d-none d-md-table-cell eg-formatset-formats" data-eg-formats>
                        <?php if ($eventgallery_summary['count'] === 0): ?>
                            <span class="eg-list-warning"><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPESETS_NO_FORMATS')); ?></span>
                        <?php else: ?>
                            <?php foreach ($eventgallery_summary['tabs'] as $eventgallery_tab):
                                $eventgallery_distinct = FormatListData::distinctNames($eventgallery_tab['formats']);
                                $eventgallery_names = array_map(fn($eventgallery_format) => $eventgallery_distinct[(int)$eventgallery_format->getId()], array_slice($eventgallery_tab['formats'], 0, $eventgallery_namesPerTab));
                                $eventgallery_more = count($eventgallery_tab['formats']) - $eventgallery_namesPerTab;
                                if ($eventgallery_more > 0) {
                                    $eventgallery_names[] = $this->t('COM_EVENTGALLERY_IMAGETYPESETS_MORE', $eventgallery_more);
                                }
                                ?>
                                <span class="eg-formatset-tab" data-eg-tab>
                                    <strong><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPESETS_TAB', FormatListData::groupName($eventgallery_tab['group']), count($eventgallery_tab['formats']))); ?></strong>
                                    <?php echo esc_html(implode(', ', $eventgallery_names)); ?>
                                </span>
                            <?php endforeach; ?>
                            <?php if ($eventgallery_fallback !== null): ?>
                                <span data-eg-fallback>
                                    <?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPESETS_FALLBACK', FormatListData::formatName($eventgallery_fallback))); ?>
                                    <?php if ($eventgallery_summary['unpublished'] > 0): ?>
                                        <span class="eg-list-muted-inline"><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPESETS_UNPUBLISHED_COUNT', $eventgallery_summary['unpublished'])); ?></span>
                                    <?php endif; ?>
                                </span>
                            <?php endif; ?>
                            <?php if ($eventgallery_fallback !== null && !$eventgallery_fallback->isPublished()): ?>
                                <span class="eg-list-warning" data-eg-fallback-unpublished><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPESETS_FALLBACK_UNPUBLISHED')); ?></span>
                            <?php endif; ?>
                            <?php if ($eventgallery_summary['withoutTab'] > 0): ?>
                                <span class="eg-list-warning"><?php echo esc_html($this->plural('COM_EVENTGALLERY_IMAGETYPESETS_WITHOUT_TAB', $eventgallery_summary['withoutTab'])); ?></span>
                            <?php endif; ?>
                        <?php endif; ?>
                    </td>
                    <td class="d-none d-lg-table-cell eg-formatset-usage" data-eg-used-by>
                        <?php if ($eventgallery_usedBy !== ''): ?>
                            <span><?php echo esc_html($eventgallery_usedBy); ?></span>
                        <?php elseif (!$eventgallery_item->isDefault()): ?>
                            <span class="eg-list-muted"><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPESETS_NOT_USED')); ?></span>
                        <?php endif; ?>
                        <?php if ($eventgallery_item->isDefault()): ?>
                            <span class="eg-list-muted"><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPESETS_DEFAULT_FOR_ALL')); ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="text-center">
                        <?php $this->showPublished($eventgallery_item->isPublished(), $eventgallery_i, 'imagetypesets.', $this->canChange, $eventgallery_name); ?>
                    </td>
                    <td class="text-center">
                        <?php if ($eventgallery_item->isDefault()): ?>
                            <span class="icon-star eg-list-default" aria-hidden="true" title="<?php echo esc_attr($this->t('COM_EVENTGALLERY_IMAGETYPESETS_IS_DEFAULT')); ?>"></span>
                            <span class="visually-hidden"><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPESETS_IS_DEFAULT')); ?></span>
                        <?php elseif ($this->canChange):
                            $eventgallery_makeDefault = $this->t('COM_EVENTGALLERY_IMAGETYPESETS_MAKE_DEFAULT', $eventgallery_name); ?>
                            <button type="button" class="btn btn-sm eg-list-action js-grid-item-action"
                                    data-item-id="cb<?php echo esc_attr($eventgallery_i); ?>" data-item-task="imagetypesets.default" data-eg-make-default
                                    title="<?php echo esc_attr($eventgallery_makeDefault); ?>"><span class="icon-star" aria-hidden="true"></span><span class="visually-hidden"><?php echo esc_html($eventgallery_makeDefault); ?></span></button>
                        <?php endif; ?>
                    </td>
                    <td class="text-center text-nowrap d-none d-md-table-cell">
                        <?php // the default set is always first; the arrows move the others among themselves ?>
                        <?php if ($this->canChange):
                            $this->show('list/arrows', [
                                'i' => $eventgallery_i,
                                'name' => $eventgallery_name,
                                'up' => $eventgallery_position !== false && $eventgallery_position > 0 ? 'imagetypesets.orderup' : '',
                                'down' => $eventgallery_position !== false && $eventgallery_position < $eventgallery_movableCount - 1 ? 'imagetypesets.orderdown' : '',
                            ]);
                        endif; ?>
                    </td>
                    <td class="d-none d-lg-table-cell eg-list-id"><?php echo esc_html($eventgallery_id); ?></td>
                </tr>
            <?php $eventgallery_i++; endforeach; ?>
            </tbody>
        </table>
        <p class="eg-list-footnote"><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPESETS_ORDER_NOTE')); ?></p>
        <?php endif; ?>
    </div>

    <?php IF ($this->offers('formtoken')) { $this->show('form/token'); } ?>
    <input type="hidden" name="task" value="" />
    <input type="hidden" name="boxchecked" value="0" />

</form>
