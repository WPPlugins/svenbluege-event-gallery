<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Site\Library\LineitemContainer;

defined('ABSPATH') || exit;

/**
 * The summary of an order (the confirmation, the order page, the tracking): the data of
 * the buyer, the addresses and the payment in an eg-card, the line items and the totals.
 *
 * @var LineitemContainer $lineitemcontainer
 */
$eventgallery_lineitemcontainer = $this->lineitemcontainer;

?>
<div class="eg-card eg-review-section">
    <div class="eg-card__header"><h2 class="eg-heading"><?php echo esc_html($this->t('COM_EVENTGALLERY_CHECKOUT_USERDATA_LABEL')) ?></h2></div>
    <div class="eg-card__body">
        <?php $this->show('order/basic'); ?>
        <?php $this->show('order/address_payment_information'); ?>
        <?php $this->show('order/methodinformation'); ?>
    </div>
</div>

<?php $this->show('order/lineitems'); ?>

<?php $this->show('order/total'); ?>
