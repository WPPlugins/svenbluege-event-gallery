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
 * An address of the order page (order/default.php): the billing or the shipping address, the
 * state and the country by their names. Not the snippet order/address of the site, which shows an
 * address to the buyer.
 *
 *   $this->show('order/postal', ['address' => $page['billing']]);   // Order\OrderPageData::of()
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 * @var array $values
 */
$eventgallery_address = $values['address'];
?>
<address class="mb-0">
<?php if ($eventgallery_address['company'] !== ''):?>
    <?php echo esc_html($eventgallery_address['company']); ?><br/>
<?php endif; ?>
<?php echo esc_html($eventgallery_address['firstName']); ?> <?php echo esc_html($eventgallery_address['lastName']); ?> <br/>
<?php echo esc_html($eventgallery_address['address1']); ?><br/>
<?php if ($eventgallery_address['address2'] !== ''):?>
    <?php echo esc_html($eventgallery_address['address2']); ?><br/>
<?php endif; ?>
<?php if ($eventgallery_address['address3'] !== ''):?>
    <?php echo esc_html($eventgallery_address['address3']); ?><br/>
<?php endif; ?>
<?php echo esc_html($eventgallery_address['zip']); ?> <?php echo esc_html($eventgallery_address['city']); ?>
<?php if ($eventgallery_address['state'] !== ''):?>
    <br/><?php echo esc_html($eventgallery_address['state']); ?>
<?php endif; ?>
<?php if ($eventgallery_address['country'] !== ''):?>
    <br/><?php echo esc_html($eventgallery_address['country']); ?>
<?php endif; ?>
</address>
