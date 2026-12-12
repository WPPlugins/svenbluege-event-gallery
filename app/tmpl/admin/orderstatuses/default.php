<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Administrator\Library\Order\OrderStatusScreenData;
use Svenbluege\Component\Eventgallery\Site\Library\OrderStatus;

defined('ABSPATH') || exit;

/**
 * The order statuses, one group per type: order, payment, shipping. Each row shows the status as
 * the order screens show it - a dot in its colour and the display name - with the internal name,
 * a System badge for the statuses Event Gallery sets itself, the colour, the description, the
 * default and arrows which move it within its type. See
 * documentation_internal/concepts/order-screens.md.
 *
 * On the view context of the backend: every value through its context, the check boxes printed by
 * the platform, the arrows and the token as snippets (concepts/output-contract.md). The star posts
 * orderstatuses.default through the list script of the platform (js-grid-item-action), as the
 * arrows do.
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\View\Orderstatuses\HtmlView $this
 */

$eventgallery_columns = 6;
$eventgallery_i = 0;
// the internal name is printed where the sentence has its placeholder, in <code>
$eventgallery_internal = preg_split('~%(?:1\$)?s~', $this->t('COM_EVENTGALLERY_ORDERSTATUSES_INTERNAL_NAME'), 2);

?>

<form action="<?php echo esc_url($this->url('index.php?option=com_eventgallery&view=orderstatuses')); ?>"
      method="post" name="adminForm" id="adminForm">

    <div id="j-main-container" class="j-main-container">
        <p class="eg-orderstatuses-intro"><?php echo esc_html($this->t('COM_EVENTGALLERY_ORDERSTATUSES_INTRO')); ?></p>

        <?php if (empty($this->items)) : ?>
            <div class="alert alert-info">
                <span class="icon-info-circle" aria-hidden="true"></span><span class="visually-hidden"><?php echo esc_html($this->t('INFO')); ?></span>
                <?php echo esc_html($this->t('JGLOBAL_NO_MATCHING_RESULTS')); ?>
            </div>
        <?php else : ?>
        <table class="table eg-orderstatuses" id="orderstatusList">
            <caption class="visually-hidden"><?php echo esc_html($this->t('COM_EVENTGALLERY_ORDERSTATUSES_TABLE_CAPTION')); ?></caption>
            <thead>
                <tr>
                    <td class="w-1 text-center">
                        <?php $this->showCheckAll(); ?>
                    </td>
                    <th scope="col"><?php echo esc_html($this->t('COM_EVENTGALLERY_ORDERSTATUSES_HEADING_STATUS')); ?></th>
                    <th scope="col" class="d-none d-md-table-cell"><?php echo esc_html($this->t('COM_EVENTGALLERY_ORDERSTATUSES_HEADING_COLOR')); ?></th>
                    <th scope="col" class="d-none d-lg-table-cell"><?php echo esc_html($this->t('COM_EVENTGALLERY_ORDERSTATUSES_HEADING_DESCRIPTION')); ?></th>
                    <th scope="col" class="w-1 text-center"><?php echo esc_html($this->t('JDEFAULT')); ?></th>
                    <th scope="col" class="w-1 text-center d-none d-md-table-cell"><?php echo esc_html($this->t('JGRID_HEADING_ORDERING')); ?></th>
                </tr>
            </thead>

            <?php foreach ($this->groups as $eventgallery_type => $eventgallery_statuses) :
                if (empty($eventgallery_statuses)) {
                    continue;
                }
                $eventgallery_count = count($eventgallery_statuses);
                ?>
            <tbody>
                <tr class="eg-orderstatuses-group">
                    <th scope="rowgroup" colspan="<?php echo esc_attr($eventgallery_columns); ?>"><?php echo esc_html($this->t(OrderStatusScreenData::GROUPS[$eventgallery_type])); ?></th>
                </tr>

                <?php foreach ($eventgallery_statuses as $eventgallery_position => $eventgallery_item) :
                    /** @var OrderStatus $item */
                    $eventgallery_name = $eventgallery_item->getDisplayName();
                    $eventgallery_ownColor = $eventgallery_item->getHightlightColor();
                    $eventgallery_color = $eventgallery_item->getMarkerColor();
                    $eventgallery_description = $this->withoutTags($eventgallery_item->getDescription());
                    // the model sets a default only for the order statuses a site owner may change
                    $eventgallery_canBeDefault = (int)$eventgallery_item->getType() === OrderStatus::TYPE_ORDER && !$eventgallery_item->isSystemManaged();
                    ?>
                <tr class="row<?php echo esc_attr($eventgallery_i % 2); ?>" data-eg-orderstatus="<?php echo esc_attr((int)$eventgallery_item->getId()); ?>">
                    <td class="text-center">
                        <?php $this->showCheckbox($eventgallery_i, $eventgallery_item->getId(), $eventgallery_name); ?>
                    </td>
                    <th scope="row" class="eg-orderstatus">
                        <a class="eg-orderstatus__name" href="<?php echo esc_url($this->url('index.php?option=com_eventgallery&task=orderstatus.edit&id=' . (int)$eventgallery_item->getId())); ?>">
                            <span class="eg-status-dot"<?php if ($eventgallery_color !== ''): ?> style="--eg-order-status-color: <?php echo esc_attr($eventgallery_color); ?>"<?php endif; ?> aria-hidden="true"></span><?php echo esc_html($eventgallery_name); ?>
                        </a>
                        <span class="eg-orderstatus__internal"><?php echo esc_html($eventgallery_internal[0]); ?><?php if (isset($eventgallery_internal[1])): ?><code><?php echo esc_html($eventgallery_item->getName()); ?></code><?php echo esc_html($eventgallery_internal[1]); ?><?php endif; ?></span>
                        <?php if ($eventgallery_item->isSystemManaged()): ?>
                            <span class="badge bg-secondary eg-orderstatus__system" title="<?php echo esc_attr($this->t('COM_EVENTGALLERY_ORDERSTATUSES_SYSTEM_DESC')); ?>">
                                <span class="icon-lock" aria-hidden="true"></span>
                                <?php echo esc_html($this->t('COM_EVENTGALLERY_ORDERSTATUSES_SYSTEM')); ?>
                            </span>
                        <?php endif; ?>
                        <?php // the description has a column of its own from lg ?>
                        <span class="eg-orderstatus__description d-lg-none"><?php echo esc_html($eventgallery_description); ?></span>
                    </th>
                    <td class="d-none d-md-table-cell">
                        <span class="eg-orderstatus-color">
                            <span class="eg-orderstatus-color__swatch<?php if ($eventgallery_color === ''): ?> eg-orderstatus-color__swatch--none<?php endif; ?>"<?php if ($eventgallery_color !== ''): ?> style="--eg-order-status-color: <?php echo esc_attr($eventgallery_color); ?>"<?php endif; ?> aria-hidden="true"></span>
                            <?php if ($eventgallery_color !== '' && $eventgallery_color === trim($eventgallery_ownColor)): ?>
                                <code><?php echo esc_html($eventgallery_color); ?></code>
                            <?php elseif ($eventgallery_color !== ''): ?>
                                <span class="eg-orderstatus-color__note"><?php echo esc_html($this->t('COM_EVENTGALLERY_ORDERSTATUSES_COLOR_SUGGESTED')); ?></span>
                            <?php else: ?>
                                <span class="eg-orderstatus-color__note"><?php echo esc_html($this->t('COM_EVENTGALLERY_ORDERSTATUSES_COLOR_NONE')); ?></span>
                            <?php endif; ?>
                        </span>
                    </td>
                    <td class="d-none d-lg-table-cell eg-orderstatus-description">
                        <?php echo esc_html($eventgallery_description); ?>
                    </td>
                    <td class="text-center">
                        <?php if ($eventgallery_item->isDefault()): ?>
                            <span class="icon-star eg-list-default" aria-hidden="true" title="<?php echo esc_attr($this->t('COM_EVENTGALLERY_ORDERSTATUSES_IS_DEFAULT')); ?>"></span>
                            <span class="visually-hidden"><?php echo esc_html($this->t('COM_EVENTGALLERY_ORDERSTATUSES_IS_DEFAULT')); ?></span>
                        <?php elseif ($eventgallery_canBeDefault && $this->canChange):
                            $eventgallery_makeDefault = $this->t('COM_EVENTGALLERY_ORDERSTATUSES_MAKE_DEFAULT', $eventgallery_name); ?>
                            <button type="button" class="btn btn-sm eg-list-action js-grid-item-action"
                                    data-item-id="cb<?php echo esc_attr($eventgallery_i); ?>" data-item-task="orderstatuses.default" data-eg-make-default
                                    title="<?php echo esc_attr($eventgallery_makeDefault); ?>"><span class="icon-star" aria-hidden="true"></span><span class="visually-hidden"><?php echo esc_html($eventgallery_makeDefault); ?></span></button>
                        <?php endif; ?>
                    </td>
                    <td class="text-center text-nowrap d-none d-md-table-cell">
                        <?php if ($this->canChange):
                            $this->show('list/arrows', [
                                'i' => $eventgallery_i,
                                'name' => $eventgallery_name,
                                'up' => $eventgallery_position > 0 ? 'orderstatuses.orderup' : '',
                                'down' => $eventgallery_position < $eventgallery_count - 1 ? 'orderstatuses.orderdown' : '',
                            ]);
                        endif; ?>
                    </td>
                </tr>
                <?php $eventgallery_i++; endforeach; ?>
            </tbody>
            <?php endforeach; ?>
        </table>
        <?php endif; ?>
    </div>

    <?php IF ($this->offers('formtoken')) { $this->show('form/token'); } ?>
    <input type="hidden" name="task" value="" />
    <input type="hidden" name="boxchecked" value="0" />

</form>
