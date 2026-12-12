<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Administrator\Library\Format\FormatListData;
use Svenbluege\Component\Eventgallery\Site\Library\ImageTypeGroup;

defined('ABSPATH') || exit;

/**
 * The format groups, sorted by display name: the name buyers read on the tab, the internal name,
 * the description and the formats of the group. A group has no published state and no ordering -
 * the order of the tabs comes from each format set. See documentation_internal/concepts/format-screens.md.
 *
 * On the view context of the backend: every value through its context, the check boxes printed by
 * the platform, the token as a snippet (concepts/output-contract.md).
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\View\Imagetypegroups\HtmlView $this
 */

// the Formats column names the first formats of a group, then how many more
$eventgallery_namesShown = 4;
$eventgallery_i = 0;

?>

<form action="<?php echo esc_url($this->url('index.php?option=com_eventgallery&view=imagetypegroups')); ?>"
      method="post" name="adminForm" id="adminForm">

    <div id="j-main-container" class="j-main-container">
        <p class="eg-list-intro"><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPEGROUPS_INTRO')); ?></p>

        <?php if (empty($this->items)) : ?>
            <div class="alert alert-info eg-list-empty" data-eg-empty>
                <span class="icon-info-circle" aria-hidden="true"></span><span class="visually-hidden"><?php echo esc_html($this->t('INFO')); ?></span>
                <?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPEGROUPS_EMPTY')); ?>
                <a href="<?php echo esc_url($this->url('index.php?option=com_eventgallery&task=imagetypegroup.add')); ?>"><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPEGROUPS_EMPTY_CREATE')); ?></a>
            </div>
        <?php else : ?>
        <table class="table eg-list-table eg-formatgroups" id="formatGroupList">
            <caption class="visually-hidden"><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPEGROUPS_TABLE_CAPTION')); ?></caption>
            <thead>
                <tr>
                    <td class="w-1 text-center">
                        <?php $this->showCheckAll(); ?>
                    </td>
                    <th scope="col"><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPEGROUP')); ?></th>
                    <th scope="col" class="d-none d-lg-table-cell"><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPEGROUP_DESCRIPTION')); ?></th>
                    <th scope="col" class="d-none d-md-table-cell"><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPES')); ?></th>
                    <th scope="col" class="w-1 d-none d-lg-table-cell"><?php echo esc_html($this->t('JGRID_HEADING_ID')); ?></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($this->items as $eventgallery_item) :
                /** @var ImageTypeGroup $item */
                $eventgallery_id = (int)$eventgallery_item->getId();
                $eventgallery_name = FormatListData::groupName($eventgallery_item);
                $eventgallery_label = (string)$eventgallery_item->getName() !== $eventgallery_name && (string)$eventgallery_item->getName() !== '' ? $eventgallery_name . ' (' . $eventgallery_item->getName() . ')' : $eventgallery_name;
                $eventgallery_description = trim($this->withoutTags($eventgallery_item->getDescription()));
                $eventgallery_formats = $this->formatsPerGroup[$eventgallery_id] ?? [];
                $eventgallery_count = count($eventgallery_formats);
                // a group without formats leads on to its first format, as the group page does
                $eventgallery_newFormat = $this->url('index.php?option=com_eventgallery&task=imagetype.add&imagetypegroupid=' . $eventgallery_id);
                ?>
                <tr class="row<?php echo esc_attr($eventgallery_i % 2); ?>" data-eg-formatgroup="<?php echo esc_attr($eventgallery_id); ?>">
                    <td class="text-center">
                        <?php $this->showCheckbox($eventgallery_i, $eventgallery_id, $eventgallery_label); ?>
                    </td>
                    <th scope="row" class="eg-list-name">
                        <a class="eg-list-name__link" href="<?php echo esc_url($this->url('index.php?option=com_eventgallery&task=imagetypegroup.edit&id=' . $eventgallery_id)); ?>"><?php echo esc_html($eventgallery_name); ?></a>
                        <?php if ((string)$eventgallery_item->getName() !== $eventgallery_name): ?>
                            <code class="eg-list-code"><?php echo esc_html($eventgallery_item->getName()); ?></code>
                        <?php endif; ?>
                        <?php // the description has a column of its own from lg, the formats from md ?>
                        <?php if ($eventgallery_description !== ''): ?>
                            <span class="eg-list-muted d-lg-none"><?php echo esc_html($eventgallery_description); ?></span>
                        <?php endif; ?>
                        <span class="eg-list-muted d-md-none"><?php if ($eventgallery_count > 0): ?><?php echo esc_html($this->plural('COM_EVENTGALLERY_IMAGETYPES_GROUP_COUNT', $eventgallery_count)); ?><?php else: ?><a href="<?php echo esc_url($eventgallery_newFormat); ?>" data-eg-new-in-group><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPEGROUP_NEW_FORMAT')); ?></a><?php endif; ?></span>
                    </th>
                    <td class="d-none d-lg-table-cell eg-formatgroups-description">
                        <?php if ($eventgallery_description !== ''): ?>
                            <?php echo esc_html($eventgallery_description); ?>
                        <?php else: ?>
                            <span class="eg-list-muted"><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPEGROUPS_NO_DESCRIPTION')); ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="d-none d-md-table-cell eg-formatgroups-formats" data-eg-formats>
                        <?php if ($eventgallery_count === 0): ?>
                            <a href="<?php echo esc_url($eventgallery_newFormat); ?>" data-eg-new-in-group><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPEGROUP_NEW_FORMAT')); ?></a><?php // no line break: the list printed the link as a string ?>
                        <?php else:
                            // the first formats as links, then "+n" to the format list
                            $eventgallery_names = FormatListData::distinctNames($eventgallery_formats);
                            ?>
                            <?php echo esc_html($this->plural('COM_EVENTGALLERY_IMAGETYPES_GROUP_COUNT', $eventgallery_count)); ?>: <?php foreach (array_slice($eventgallery_formats, 0, $eventgallery_namesShown) as $eventgallery_n => $eventgallery_format): ?><?php if ($eventgallery_n > 0): ?>, <?php endif; ?><a href="<?php echo esc_url($this->url('index.php?option=com_eventgallery&task=imagetype.edit&id=' . (int)$eventgallery_format->getId())); ?>"><?php echo esc_html($eventgallery_names[(int)$eventgallery_format->getId()]); ?></a><?php endforeach; ?><?php if ($eventgallery_count > $eventgallery_namesShown): ?>, <a href="<?php echo esc_url($this->url('index.php?option=com_eventgallery&view=imagetypes')); ?>"><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPESETS_MORE', $eventgallery_count - $eventgallery_namesShown)); ?><span class="visually-hidden"> <?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPEGROUPS_MORE_IN', $eventgallery_name)); ?></span></a><?php endif; ?>
                        <?php endif; ?>
                    </td>
                    <td class="d-none d-lg-table-cell eg-list-id"><?php echo esc_html($eventgallery_id); ?></td>
                </tr>
            <?php $eventgallery_i++; endforeach; ?>
            </tbody>
        </table>
        <p class="eg-list-footnote"><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPEGROUPS_DELETE_NOTE')); ?></p>
        <?php endif; ?>
    </div>

    <?php IF ($this->offers('formtoken')) { $this->show('form/token'); } ?>
    <input type="hidden" name="task" value="" />
    <input type="hidden" name="boxchecked" value="0" />

</form>
