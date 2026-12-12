<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Administrator\Library\Promotion\PromotionListData;

defined('ABSPATH') || exit;

/**
 * The promotions: the name as the row header - the link to the form, the display name, badges for
 * exclusive, the priority, the validity now and a budget which is used up -, the codes or "Applies
 * automatically", the discount and the conditions in words, the validity, the redemptions,
 * published and the ID. Below md the name cell carries codes, discount, validity and redemptions
 * as notes. The building blocks are those of every small list (lists.css). The data-qa-* hooks are
 * the ones of the Playwright page object. See documentation_internal/concepts/promotions.md,
 * "The list".
 *
 * On the view context of the backend, on Joomla and in the WordPress plugin: every value through
 * its context, the check boxes, the state toggle, the search tools and the footer printed by the
 * platform, the codes and the discount of a row as snippets (promotions/codes, promotions/discount),
 * the token as a snippet (concepts/output-contract.md). The view names isFiltered and canChange.
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 */

$eventgallery_count = count($this->items);

?>

<form action="<?php echo esc_url($this->url('index.php?option=com_eventgallery&view=promotions')); ?>"
      method="post" name="adminForm" id="adminForm">

    <div id="j-main-container" class="j-main-container">
        <p class="eg-list-intro"><?php echo esc_html($this->t('COM_EVENTGALLERY_PROMOTIONS_INTRO')); ?></p>

        <?php if ($eventgallery_count > 0 || $this->isFiltered): ?>
            <?php $this->showSearchTools(); ?>
        <?php endif; ?>

        <?php if ($eventgallery_count === 0 && $this->isFiltered): ?>
            <div class="alert alert-info">
                <span class="icon-info-circle" aria-hidden="true"></span><span class="visually-hidden"><?php echo esc_html($this->t('INFO')); ?></span>
                <?php echo esc_html($this->t('JGLOBAL_NO_MATCHING_RESULTS')); ?>
            </div>
        <?php elseif ($eventgallery_count === 0): ?>
            <div class="alert alert-info eg-list-empty" data-eg-empty>
                <span class="icon-info-circle" aria-hidden="true"></span><span class="visually-hidden"><?php echo esc_html($this->t('INFO')); ?></span>
                <?php echo esc_html($this->t('COM_EVENTGALLERY_PROMOTIONS_EMPTY')); ?>
                <a href="<?php echo esc_url($this->url('index.php?option=com_eventgallery&task=promotion.add')); ?>"><?php echo esc_html($this->t('COM_EVENTGALLERY_PROMOTIONS_EMPTY_CREATE')); ?></a>
            </div>
        <?php else : ?>

        <table class="table eg-list-table eg-promotions" id="promotionList">
            <caption class="visually-hidden"><?php echo esc_html($this->t('COM_EVENTGALLERY_PROMOTIONS_TABLE_CAPTION')); ?></caption>
            <thead>
                <tr>
                    <td class="w-1 text-center">
                        <?php $this->showCheckAll(); ?>
                    </td>
                    <th scope="col"><?php echo esc_html($this->t('COM_EVENTGALLERY_PROMOTION')); ?></th>
                    <th scope="col" class="d-none d-md-table-cell"><?php echo esc_html($this->t('COM_EVENTGALLERY_PROMOTIONS_HEADING_CODES')); ?></th>
                    <th scope="col" class="d-none d-md-table-cell"><?php echo esc_html($this->t('COM_EVENTGALLERY_PROMOTIONS_HEADING_DISCOUNT')); ?></th>
                    <th scope="col" class="d-none d-lg-table-cell"><?php echo esc_html($this->t('COM_EVENTGALLERY_PROMOTION_VALIDITY')); ?></th>
                    <th scope="col" class="d-none d-lg-table-cell"><?php echo esc_html($this->t('COM_EVENTGALLERY_PROMOTION_REDEMPTIONS')); ?></th>
                    <th scope="col" class="w-1 text-center"><span class="eg-list-heading"><?php echo esc_html($this->t('JPUBLISHED')); ?></span><span class="icon-publish eg-list-heading-icon" aria-hidden="true"></span></th>
                    <th scope="col" class="w-1 d-none d-lg-table-cell"><?php echo esc_html($this->t('JGRID_HEADING_ID')); ?></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach (array_values($this->items) as $eventgallery_i => $eventgallery_promotion) :
                /** @var \Svenbluege\Component\Eventgallery\Site\Library\Promotion\Promotion $promotion */
                $eventgallery_id = (int)$eventgallery_promotion->getId();
                $eventgallery_name = (string)$eventgallery_promotion->getName();
                $eventgallery_displayName = trim($this->withoutTags((string)$eventgallery_promotion->getDisplayName()));
                $eventgallery_codes = PromotionListData::codes($eventgallery_promotion);
                $eventgallery_discounts = PromotionListData::discounts($eventgallery_promotion);
                $eventgallery_conditions = PromotionListData::conditions($eventgallery_promotion);
                $eventgallery_validity = PromotionListData::validity($eventgallery_promotion);
                $eventgallery_redemptions = PromotionListData::redemptions($eventgallery_promotion);
                $eventgallery_usedUp = !$eventgallery_promotion->hasRedemptionsLeft();
                $eventgallery_badge = PromotionListData::validityBadge($eventgallery_validity['state']);
                ?>
                <tr class="row<?php echo esc_attr($eventgallery_i % 2); ?>"
                    data-qa-promotionname="<?php echo esc_attr($eventgallery_name); ?>"
                    data-qa-published="<?php echo esc_attr($eventgallery_promotion->isPublished() ? 1 : 0); ?>"
                    data-qa-automatic="<?php echo esc_attr($eventgallery_codes['automatic'] ? 1 : 0); ?>"
                    data-eg-validity="<?php echo esc_attr($eventgallery_validity['state']); ?>">
                    <td class="text-center">
                        <?php $this->showCheckbox($eventgallery_i, $eventgallery_id, $eventgallery_name); ?>
                    </td>
                    <th scope="row" class="eg-list-name">
                        <a class="eg-list-name__link" href="<?php echo esc_url($this->url('index.php?option=com_eventgallery&task=promotion.edit&id=' . $eventgallery_id)); ?>"><?php echo esc_html($eventgallery_name); ?></a>
                        <?php if ($eventgallery_displayName !== '' && $eventgallery_displayName !== $eventgallery_name): ?>
                            <span class="eg-list-muted"><?php echo esc_html($eventgallery_displayName); ?></span>
                        <?php endif; ?>
                        <?php if ($eventgallery_promotion->isExclusive() || $eventgallery_promotion->getPriority() !== 0 || $eventgallery_validity['state'] !== PromotionListData::VALIDITY_ACTIVE || $eventgallery_usedUp): ?>
                            <span class="eg-list-badges">
                                <?php if ($eventgallery_badge !== null): ?><span class="badge <?php echo esc_attr($eventgallery_badge['class']); ?>" data-eg-badge="<?php echo esc_attr($eventgallery_badge['state']); ?>"><?php echo esc_html($this->t($eventgallery_badge['key'])); ?></span><?php endif; ?>
                                <?php if ($eventgallery_usedUp): ?>
                                    <span class="badge eg-badge-warning" data-eg-badge="used-up"><?php echo esc_html($this->t('COM_EVENTGALLERY_PROMOTIONS_BADGE_USED_UP')); ?></span>
                                <?php endif; ?>
                                <?php if ($eventgallery_promotion->isExclusive()): ?>
                                    <span class="badge eg-badge-neutral" data-eg-badge="exclusive"><?php echo esc_html($this->t('COM_EVENTGALLERY_PROMOTION_EXCLUSIVE')); ?></span>
                                <?php endif; ?>
                                <?php if ($eventgallery_promotion->getPriority() !== 0): ?>
                                    <span class="badge eg-badge-neutral" data-eg-badge="priority"><?php echo esc_html($this->t('COM_EVENTGALLERY_PROMOTIONS_BADGE_PRIORITY', $eventgallery_promotion->getPriority())); ?></span>
                                <?php endif; ?>
                            </span>
                        <?php endif; ?>
                        <span class="eg-promotions__phone d-md-none">
                            <?php $this->show('promotions/codes', ['codes' => $eventgallery_codes]); ?>
                            <span class="eg-list-muted"><?php echo esc_html(implode(' · ', array_merge($eventgallery_discounts, [$eventgallery_validity['text'], $eventgallery_redemptions]))); ?></span>
                        </span>
                        <span class="eg-list-muted d-none d-md-block d-lg-none">
                            <?php echo esc_html($eventgallery_validity['text'] . ' · ' . $eventgallery_redemptions); ?>
                        </span>
                    </th>
                    <td class="d-none d-md-table-cell"><?php $this->show('promotions/codes', ['codes' => $eventgallery_codes]); ?></td>
                    <td class="d-none d-md-table-cell"><?php $this->show('promotions/discount', ['discounts' => $eventgallery_discounts, 'conditions' => $eventgallery_conditions]); ?></td>
                    <td class="d-none d-lg-table-cell"><?php echo esc_html($eventgallery_validity['text']); ?></td>
                    <td class="d-none d-lg-table-cell eg-list-price"><?php echo esc_html($eventgallery_redemptions); ?></td>
                    <td class="text-center" data-eg-published-cell>
                        <?php $this->showPublished($eventgallery_promotion->isPublished(), $eventgallery_i, 'promotions.', (bool)$this->canChange, $eventgallery_name); ?>
                    </td>
                    <td class="d-none d-lg-table-cell eg-list-id"><?php echo esc_html($eventgallery_id); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <?php $this->showListFooter(); ?>
        <?php endif; ?>
    </div>

    <?php IF ($this->offers('formtoken')) { $this->show('form/token'); } ?>
    <input type="hidden" name="task" value="" />
    <input type="hidden" name="boxchecked" value="0" />

</form>
