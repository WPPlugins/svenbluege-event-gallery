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
 * The discount of a row of the promotion list: a line per discount rule, "No discount" without
 * one, and the condition rules under their heading (Promotion\PromotionListData). See
 * documentation_internal/concepts/promotions.md, "The list".
 *
 *   $this->show('promotions/discount', ['discounts' => $discounts, 'conditions' => $conditions]);
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 * @var array $values
 */

$eventgallery_discounts = (array)($values['discounts'] ?? []);
$eventgallery_conditions = (array)($values['conditions'] ?? []) + ['all' => true, 'lines' => []];

?>
                    <?php foreach ($eventgallery_discounts as $eventgallery_line): ?>
                        <span class="eg-promotions__line"><?php echo esc_html($eventgallery_line); ?></span>
                    <?php endforeach; ?>
                    <?php if ($eventgallery_discounts === []): ?>
                        <span class="eg-list-warning"><?php echo esc_html($this->t('COM_EVENTGALLERY_PROMOTIONS_NO_DISCOUNT')); ?></span>
                    <?php endif; ?>
                    <?php if ($eventgallery_conditions['lines'] !== []): ?>
                        <span class="eg-list-muted"><?php echo esc_html(PromotionListData::conditionsHeading($eventgallery_conditions)); ?></span>
                    <?php endif; ?>
                    <?php foreach ($eventgallery_conditions['lines'] as $eventgallery_line): ?>
                        <span class="eg-list-muted eg-promotions__condition"><?php echo esc_html($eventgallery_line); ?></span>
                    <?php endforeach; ?>
                