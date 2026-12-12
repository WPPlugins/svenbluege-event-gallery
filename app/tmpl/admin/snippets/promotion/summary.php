<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Administrator\Library\Promotion\PromotionListData;

defined('ABSPATH') || exit;

/**
 * The Summary of the form of a saved promotion: what the list says about it, as saved - the
 * discounts, the conditions under their heading, the codes, the validity with its badge and the
 * redemptions (Promotion\PromotionListData). The card of the Summary prints it below its intro.
 * See documentation_internal/concepts/promotions.md, "The form".
 *
 *   'after' => ['promotion/summary', ['promotion' => $this->saved]],
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 * @var array $values
 */

/** @var \Svenbluege\Component\Eventgallery\Site\Library\Promotion\Promotion $promotion */
$eventgallery_promotion = $values['promotion'];
$eventgallery_discounts = PromotionListData::discounts($eventgallery_promotion);
$eventgallery_conditions = PromotionListData::conditions($eventgallery_promotion);
$eventgallery_codes = PromotionListData::codes($eventgallery_promotion);
$eventgallery_validity = PromotionListData::validity($eventgallery_promotion);
$eventgallery_badge = PromotionListData::validityBadge($eventgallery_validity['state']);

?>
                <div class="eg-promotion-summary" data-eg-promotion-summary>
                    <?php foreach ($eventgallery_discounts as $eventgallery_line): ?>
                        <p class="eg-promotion-summary__discount"><?php echo esc_html($eventgallery_line); ?></p>
                    <?php endforeach; ?>
                    <?php if ($eventgallery_conditions['lines'] !== []): ?>
                        <p class="eg-form-hint mb-0"><?php echo esc_html(PromotionListData::conditionsHeading($eventgallery_conditions)); ?></p>
                        <ul class="eg-promotion-summary__conditions">
                            <?php foreach ($eventgallery_conditions['lines'] as $eventgallery_line): ?>
                                <li><?php echo esc_html($eventgallery_line); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                    <dl class="eg-form-record">
                        <dt><?php echo esc_html($this->t('COM_EVENTGALLERY_PROMOTIONS_HEADING_CODES')); ?></dt>
                        <dd data-eg-summary="codes"><?php echo esc_html($eventgallery_codes['automatic']
                                ? $this->t('COM_EVENTGALLERY_PROMOTIONS_AUTOMATIC')
                                : $this->plural('COM_EVENTGALLERY_PROMOTION_SUMMARY_CODES', count($eventgallery_promotion->getCodes()))); ?></dd>
                        <dt><?php echo esc_html($this->t('COM_EVENTGALLERY_PROMOTION_VALIDITY')); ?></dt>
                        <dd data-eg-summary="validity" data-eg-validity="<?php echo esc_attr($eventgallery_validity['state']); ?>">
                            <?php echo esc_html($eventgallery_validity['text']); ?>
                            <?php if ($eventgallery_badge !== null): ?><span class="badge <?php echo esc_attr($eventgallery_badge['class']); ?>" data-eg-badge="<?php echo esc_attr($eventgallery_badge['state']); ?>"><?php echo esc_html($this->t($eventgallery_badge['key'])); ?></span><?php endif; ?>
                        </dd>
                        <dt><?php echo esc_html($this->t('COM_EVENTGALLERY_PROMOTION_REDEMPTIONS')); ?></dt>
                        <dd data-eg-summary="redemptions"><?php echo esc_html(PromotionListData::redemptions($eventgallery_promotion)); ?></dd>
                    </dl>
                </div>
                