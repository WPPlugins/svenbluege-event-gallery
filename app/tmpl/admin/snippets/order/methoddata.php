<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('ABSPATH') || exit;

/**
 * The data the surcharge, shipping and payment method stored with the order - the Stripe payment
 * intent or the PayPal capture id, say, with which a payment is found at the provider -, in the
 * technical details of the order page (order/default.php). One list of name and value per method;
 * a method the order has not is null and shows nothing.
 *
 *   $this->show('order/methoddata', ['methods' => $page['methods']]);   // Order\OrderPageData::of()
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 * @var array $values
 */
?>
<div class="eg-order-method-data">
    <?php foreach ($values['methods'] as $eventgallery_method): ?>
        <?php if ($eventgallery_method == null) continue; ?>
        <?php $eventgallery_data = $eventgallery_method['data']; ?>
        <div class="data">
            <h3><?php echo esc_html($this->t($eventgallery_method['label'], $eventgallery_method['name'])); ?></h3>
            <?php if (empty($eventgallery_data)): ?>
                <p class="eg-order-method-data__none"><?php echo esc_html($this->t('COM_EVENTGALLERY_ORDER_METHOD_DATA_NONE')); ?></p>
            <?php else: ?>
                <dl class="eg-order-facts">
                    <?php foreach ($eventgallery_data as [$eventgallery_name, $eventgallery_value]): ?>
                        <div>
                            <dt><?php echo esc_html($eventgallery_name); ?></dt>
                            <dd><?php echo esc_html($eventgallery_value); ?></dd>
                        </div>
                    <?php endforeach; ?>
                </dl>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>
