<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Administrator\Library\Format\FormatListData;
use Svenbluege\Component\Eventgallery\Site\Library\ImageType;
use Svenbluege\Component\Eventgallery\Site\Library\ScalePrice;

defined('ABSPATH') || exit;

/**
 * The formats, one block per format group: the groups sorted by display name, the formats of a
 * group too, and last an amber block for the formats without a group - buyers cannot reach them.
 * A row shows the format as the buyer reads it with the internal name, its size, its price rules,
 * the sets it is in and whether it is published. See documentation_internal/concepts/format-screens.md.
 *
 * On the view context of the backend: every value through its context, the check boxes and the
 * state toggle printed by the platform, the token as a snippet (concepts/output-contract.md). A
 * link to the screen of a group or a set only where the platform has that screen
 * (offers('imagetypegroups'), offers('imagetypesets')), else the names alone. A link which is
 * only an instruction (the groups of the empty list, the set list of a format in no set) is left
 * out there, with its separator.
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\View\Imagetypes\HtmlView $this
 */

$eventgallery_columns = 7;
$eventgallery_i = 0;

$eventgallery_priceTypes = [
    ImageType::SCALEPRICE_TYPE_DISCOUNT => 'COM_EVENTGALLERY_IMAGETYPE_SCALEPRICETYPE_DISCOUNT_LABEL',
    ImageType::SCALEPRICE_TYPE_PACKAGE => 'COM_EVENTGALLERY_IMAGETYPE_SCALEPRICETYPE_PACKAGE_LABEL',
    ImageType::SCALEPRICE_TYPE_SINGLEPACKAGE => 'COM_EVENTGALLERY_IMAGETYPE_SCALEPRICETYPE_SINGLEPACKAGE_LABEL',
];

?>

<form action="<?php echo esc_url($this->url('index.php?option=com_eventgallery&view=imagetypes')); ?>"
      method="post" name="adminForm" id="adminForm">

    <div id="j-main-container" class="j-main-container">
        <p class="eg-list-intro"><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPES_INTRO')); ?></p>

        <details class="card eg-disclosure eg-list-help" data-eg-remember-open="eventgallery.formats.help">
            <summary class="card-header"><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPES_HELP_TITLE')); ?></summary>
            <div class="card-body">
                <p><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPES_HELP_FORMAT')); ?></p>
                <p><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPES_HELP_GROUP')); ?></p>
                <p><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPES_HELP_SET')); ?></p>
                <p class="mb-0">
                    <a href="<?php echo esc_url($this->t('COM_EVENTGALLERY_HELP_URL') . '/imagetypes'); ?>" target="_blank" rel="noopener"><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPES_HELP_MANUAL')); ?>
                        <span class="visually-hidden"><?php echo esc_html($this->t('JBROWSERTARGET_NEW')); ?></span></a>
                </p>
            </div>
        </details>

        <?php if (empty($this->items)) : ?>
            <div class="alert alert-info eg-list-empty" data-eg-empty>
                <span class="icon-info-circle" aria-hidden="true"></span><span class="visually-hidden"><?php echo esc_html($this->t('INFO')); ?></span>
                <?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPES_EMPTY')); ?>
                <?php if ($this->offers('imagetypegroups')): ?><a href="<?php echo esc_url($this->url('index.php?option=com_eventgallery&view=imagetypegroups')); ?>"><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPES_EMPTY_GROUPS')); ?></a>
                ·
<?php endif; ?>
                <a href="<?php echo esc_url($this->url('index.php?option=com_eventgallery&task=imagetype.add')); ?>"><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPES_EMPTY_CREATE')); ?></a>
            </div>
        <?php else : ?>
        <table class="table eg-list-table eg-formatlist" id="formatList">
            <caption class="visually-hidden"><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPES_TABLE_CAPTION')); ?></caption>
            <thead>
                <tr>
                    <td class="w-1 text-center">
                        <?php $this->showCheckAll(); ?>
                    </td>
                    <th scope="col"><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPE')); ?></th>
                    <th scope="col" class="d-none d-md-table-cell"><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPES_HEADING_SIZE')); ?></th>
                    <th scope="col" class="d-none d-md-table-cell text-end"><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPE_PRICE')); ?></th>
                    <th scope="col" class="d-none d-lg-table-cell"><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPES_HEADING_IN_SETS')); ?></th>
                    <th scope="col" class="w-1 text-center"><span class="eg-list-heading"><?php echo esc_html($this->t('JPUBLISHED')); ?></span><span class="icon-publish eg-list-heading-icon" aria-hidden="true"></span></th>
                    <th scope="col" class="w-1 d-none d-lg-table-cell"><?php echo esc_html($this->t('JGRID_HEADING_ID')); ?></th>
                </tr>
            </thead>

            <?php foreach ($this->groups as $eventgallery_block):
                $eventgallery_group = $eventgallery_block['group'];
                $eventgallery_count = count($eventgallery_block['formats']);
                ?>
            <tbody<?php if ($eventgallery_group === null): ?> class="eg-formatlist-orphans"<?php endif; ?> data-eg-formatgroup="<?php echo esc_attr($eventgallery_group === null ? 'none' : (int)$eventgallery_group->getId()); ?>">
                <?php if ($eventgallery_group !== null):
                    $eventgallery_groupName = FormatListData::groupName($eventgallery_group); ?>
                <tr class="eg-formats-group">
                    <th scope="rowgroup" colspan="<?php echo esc_attr($eventgallery_columns); ?>">
                        <span class="eg-formats-group__title">
                            <?php if ($this->offers('imagetypegroups')): ?><a href="<?php echo esc_url($this->url('index.php?option=com_eventgallery&task=imagetypegroup.edit&id=' . (int)$eventgallery_group->getId())); ?>" data-eg-group-name><?php echo esc_html($eventgallery_groupName); ?></a><?php else: ?><span data-eg-group-name><?php echo esc_html($eventgallery_groupName); ?></span><?php endif; ?>

                            <?php if ((string)$eventgallery_group->getName() !== $eventgallery_groupName): ?>
                                <code class="eg-list-code"><?php echo esc_html($eventgallery_group->getName()); ?></code>
                            <?php endif; ?>
                            <span class="eg-formats-group__count">· <?php echo esc_html($this->plural('COM_EVENTGALLERY_IMAGETYPES_GROUP_COUNT', $eventgallery_count)); ?></span>
                        </span>
                        <a class="eg-formats-group__new" href="<?php echo esc_url($this->url('index.php?option=com_eventgallery&task=imagetype.add&imagetypegroupid=' . (int)$eventgallery_group->getId())); ?>" data-eg-new-in-group>
                            <span class="icon-plus" aria-hidden="true"></span>
                            <?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPES_NEW_IN_GROUP')); ?><span class="visually-hidden"> (<?php echo esc_html($eventgallery_groupName); ?>)</span>
                        </a>
                    </th>
                </tr>
                <?php if ($eventgallery_count === 0): ?>
                <tr>
                    <td colspan="<?php echo esc_attr($eventgallery_columns); ?>" class="eg-list-muted eg-formats-group__empty"><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPES_GROUP_EMPTY')); ?></td>
                </tr>
                <?php endif; ?>
                <?php else: ?>
                <tr class="eg-formats-group eg-formats-group--orphans">
                    <th scope="rowgroup" colspan="<?php echo esc_attr($eventgallery_columns); ?>">
                        <span class="icon-exclamation-triangle" aria-hidden="true"></span>
                        <span>
                            <strong><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPES_NO_GROUP')); ?></strong>
                            <span class="eg-formats-group__count">· <?php echo esc_html($this->plural('COM_EVENTGALLERY_IMAGETYPES_GROUP_COUNT', $eventgallery_count)); ?></span>
                            <span class="eg-formats-group__hint"><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPES_NO_GROUP_HINT')); ?></span>
                        </span>
                    </th>
                </tr>
                <?php endif; ?>

                <?php foreach ($eventgallery_block['formats'] as $eventgallery_format):
                    /** @var ImageType $format */
                    $eventgallery_id = (int)$eventgallery_format->getId();
                    $eventgallery_name = FormatListData::formatName($eventgallery_format);
                    $eventgallery_label = FormatListData::formatLabel($eventgallery_format);
                    $eventgallery_sets = $this->setsPerFormat[$eventgallery_id] ?? [];
                    $eventgallery_isFallbackSomewhere = count(array_filter($eventgallery_sets, fn($eventgallery_set) => $eventgallery_set['fallback'])) > 0;
                    $eventgallery_watermark = $eventgallery_format->isDigital() ? $eventgallery_format->getWatermark() : null;

                    // the price rules below the price: quantity prices (the type, then the steps, a step
                    // never broken), free images, the cap
                    $eventgallery_priceNotes = [];
                    /** @var ScalePrice[] $scalePrices */
                    $eventgallery_scalePrices = array_values($eventgallery_format->getScalePrices());
                    $eventgallery_type = $eventgallery_priceTypes[(string)$eventgallery_format->getScalePriceType()] ?? $eventgallery_priceTypes[ImageType::SCALEPRICE_TYPE_DISCOUNT];
                    if ((int)$eventgallery_format->getFreeQuantity() > 0) {
                        $eventgallery_priceNotes[] = $this->plural('COM_EVENTGALLERY_IMAGETYPES_PRICE_FREE', (int)$eventgallery_format->getFreeQuantity());
                    }
                    if ((float)$eventgallery_format->getFlatPrice()->getAmount() > 0) {
                        $eventgallery_priceNotes[] = $this->t('COM_EVENTGALLERY_IMAGETYPES_PRICE_MAX', (string)$eventgallery_format->getFlatPrice());
                    }
                    $eventgallery_vat = FormatListData::vatText($eventgallery_format);
                    ?>
                <tr class="row<?php echo esc_attr($eventgallery_i % 2); ?>" data-eg-format="<?php echo esc_attr($eventgallery_id); ?>" data-eg-format-name="<?php echo esc_attr($eventgallery_format->getName()); ?>"
                    data-eg-published="<?php echo esc_attr($eventgallery_format->isPublished() ? 1 : 0); ?>">
                    <td class="text-center">
                        <?php $this->showCheckbox($eventgallery_i, $eventgallery_id, $eventgallery_label); ?>
                    </td>
                    <th scope="row" class="eg-list-name">
                        <span class="eg-list-name__line">
                            <a class="eg-list-name__link" href="<?php echo esc_url($this->url('index.php?option=com_eventgallery&task=imagetype.edit&id=' . $eventgallery_id)); ?>"><?php echo esc_html($eventgallery_name); ?></a>
                            <?php if ($eventgallery_format->isDigital()): ?>
                                <span class="badge bg-success" data-eg-badge="digital"><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPES_BADGE_DIGITAL')); ?></span>
                            <?php endif; ?>
                            <?php if ($eventgallery_format->supportsVideo() && !$eventgallery_format->supportsImage()): ?>
                                <span class="badge bg-secondary" data-eg-badge="videos"><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPES_BADGE_VIDEOS')); ?></span>
                            <?php elseif ($eventgallery_format->supportsVideo()): ?>
                                <span class="badge bg-secondary" data-eg-badge="images-and-videos"><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPES_BADGE_IMAGES_AND_VIDEOS')); ?></span>
                            <?php endif; ?>
                            <?php if ($eventgallery_watermark !== null): ?>
                                <span class="badge bg-secondary" data-eg-badge="watermark"><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPES_BADGE_WATERMARK', $eventgallery_watermark->getName())); ?></span>
                            <?php endif; ?>
                            <?php if (count($eventgallery_sets) === 0): ?>
                                <span class="badge eg-badge-warning" data-eg-badge="no-set"><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPES_BADGE_NO_SET')); ?></span>
                            <?php endif; ?>
                        </span>
                        <?php if ((string)$eventgallery_format->getName() !== $eventgallery_name): ?>
                            <code class="eg-list-code"><?php echo esc_html($eventgallery_format->getName()); ?></code>
                        <?php endif; ?>
                        <?php // Size and Price come from md, In sets from lg; below, the name cell carries the core values ?>
                        <span class="eg-list-muted d-md-none"><?php echo esc_html(implode(' · ', array_filter([(string)$eventgallery_format->getPrice(), $eventgallery_vat, FormatListData::sizeText($eventgallery_format)], 'strlen'))); ?></span>
                        <?php if (count($eventgallery_scalePrices) > 0): ?>
                            <span class="eg-list-muted d-md-none"><?php echo esc_html($this->t($eventgallery_type)); ?>: <?php foreach ($eventgallery_scalePrices as $eventgallery_n => $eventgallery_step): ?><?php if ($eventgallery_n > 0): ?> · <?php endif; ?><span class="text-nowrap"><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPES_PRICE_STEP', (int)$eventgallery_step->getQuantity(), $eventgallery_step->getPrice()->getFormattedAmount())); ?></span><?php endforeach; ?></span>
                        <?php endif; ?>
                        <?php foreach ($eventgallery_priceNotes as $eventgallery_note): ?>
                            <span class="eg-list-muted d-md-none"><?php echo esc_html($eventgallery_note); ?></span>
                        <?php endforeach; ?>
                        <?php if (count($eventgallery_sets) > 0): ?>
                            <span class="eg-list-muted d-lg-none"><?php echo esc_html($this->plural('COM_EVENTGALLERY_IMAGETYPES_IN_N_SETS', count($eventgallery_sets))); ?></span>
                        <?php endif; ?>
                    </th>
                    <td class="d-none d-md-table-cell eg-formatlist-size"><?php echo esc_html(FormatListData::sizeText($eventgallery_format)); ?></td>
                    <td class="d-none d-md-table-cell text-end eg-list-price eg-formatlist-price" data-eg-price>
                        <span class="eg-list-price__amount"><?php echo esc_html((string)$eventgallery_format->getPrice()); ?></span>
                        <?php if ($eventgallery_vat !== ''): ?>
                            <span class="eg-list-muted"><?php echo esc_html($eventgallery_vat); ?></span>
                        <?php endif; ?>
                        <?php if (count($eventgallery_scalePrices) > 0): ?>
                            <span class="eg-list-muted" data-eg-quantity-prices><?php echo esc_html($this->t($eventgallery_type)); ?>: <?php foreach ($eventgallery_scalePrices as $eventgallery_n => $eventgallery_step): ?><?php if ($eventgallery_n > 0): ?> · <?php endif; ?><span class="text-nowrap"><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPES_PRICE_STEP', (int)$eventgallery_step->getQuantity(), $eventgallery_step->getPrice()->getFormattedAmount())); ?></span><?php endforeach; ?></span>
                        <?php endif; ?>
                        <?php foreach ($eventgallery_priceNotes as $eventgallery_note): ?>
                            <span class="eg-list-muted"><?php echo esc_html($eventgallery_note); ?></span>
                        <?php endforeach; ?>
                    </td>
                    <td class="d-none d-lg-table-cell eg-formatlist-sets" data-eg-in-sets>
                        <?php if (count($eventgallery_sets) > 0): ?>
                            <span>
                            <?php foreach ($eventgallery_sets as $eventgallery_position => $eventgallery_set): ?>
                                <span class="text-nowrap"><?php if ($this->offers('imagetypesets')): ?><a href="<?php echo esc_url($this->url('index.php?option=com_eventgallery&task=imagetypeset.edit&id=' . (int)$eventgallery_set['id'])); ?>"><?php echo esc_html($eventgallery_set['name']); ?></a><?php else: ?><?php echo esc_html($eventgallery_set['name']); ?><?php endif; ?><?php if ($eventgallery_set['fallback']): ?><span class="icon-star eg-formats-fallback-star" aria-hidden="true" title="<?php echo esc_attr($this->t('COM_EVENTGALLERY_IMAGETYPES_IS_FALLBACK')); ?>" data-eg-fallback-star></span><span class="visually-hidden"> (<?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPES_IS_FALLBACK')); ?>)</span><?php endif; ?><?php if ($eventgallery_position < count($eventgallery_sets) - 1): ?>,<?php endif; ?></span>
                            <?php endforeach; ?>
                            </span>
                            <?php if ($eventgallery_isFallbackSomewhere && !$eventgallery_format->isPublished()): ?>
                                <span class="eg-list-warning"><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPES_FALLBACK_UNPUBLISHED')); ?></span>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="eg-list-warning"><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPES_NO_SET')); ?></span>
                            <?php if ($this->offers('imagetypesets')): ?><a href="<?php echo esc_url($this->url('index.php?option=com_eventgallery&view=imagetypesets')); ?>"><?php echo esc_html($this->t('COM_EVENTGALLERY_IMAGETYPESETS')); ?></a><?php endif; ?>

                        <?php endif; ?>
                    </td>
                    <td class="text-center">
                        <?php $this->showPublished($eventgallery_format->isPublished(), $eventgallery_i, 'imagetypes.', $this->canChange, $eventgallery_label); ?>
                    </td>
                    <td class="d-none d-lg-table-cell eg-list-id"><?php echo esc_html($eventgallery_id); ?></td>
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
