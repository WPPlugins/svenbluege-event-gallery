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
 * The codes of a row of the promotion list: the first codes and "n more codes", or "Applies
 * automatically" (Promotion\PromotionListData::codes()). The list prints it twice: in the column
 * and, below md, under the name. See documentation_internal/concepts/promotions.md, "The list".
 *
 *   $this->show('promotions/codes', ['codes' => PromotionListData::codes($promotion)]);
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 * @var array $values
 */

$eventgallery_codes = (array)($values['codes'] ?? []);

?>
                    <?php if (!empty($eventgallery_codes['automatic'])): ?>
                        <span class="eg-list-muted"><?php echo esc_html($this->t('COM_EVENTGALLERY_PROMOTIONS_AUTOMATIC')); ?></span>
                    <?php else: ?>
                        <span class="eg-promotions__codes">
                            <?php foreach ((array)($eventgallery_codes['shown'] ?? []) as $eventgallery_code): ?>
                                <code><?php echo esc_html($eventgallery_code); ?></code>
                            <?php endforeach; ?>
                        </span>
                        <?php if ((int)($eventgallery_codes['more'] ?? 0) > 0): ?>
                            <span class="eg-list-muted"><?php echo esc_html($this->plural('COM_EVENTGALLERY_PROMOTIONS_MORE_CODES', (int)$eventgallery_codes['more'])); ?></span>
                        <?php endif; ?>
                    <?php endif; ?>
                