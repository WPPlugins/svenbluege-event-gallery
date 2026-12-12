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
 * The summary of the review: the data of the buyer, the addresses and the payment with
 * their edit links in an eg-card, the line items and the totals.
 *
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration $this
 */
$this->edit = true;
$this->isReview = true;
?>
<div class="eg-card eg-review-section">
    <div class="eg-card__header"><h2 class="eg-heading"><?php echo esc_html($this->t('COM_EVENTGALLERY_CHECKOUT_USERDATA_LABEL'));?></h2></div>
    <div class="eg-card__body">
        <?php $this->show('order/basic'); ?>
        <?php $this->show('order/address_payment_information'); ?>
        <?php $this->show('order/methodinformation'); ?>
    </div>
</div>
<?php /*they use different thumbnails than the order lineitems. */ $this->show('checkout/lineitems'); ?>
<?php $this->show('order/total'); ?>
