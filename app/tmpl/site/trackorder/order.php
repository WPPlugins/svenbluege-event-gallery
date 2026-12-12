<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('ABSPATH') || exit;

?>

<?php
/**
 * The order the tracking form found: the heading with its number, the status card and the
 * summary, as on the order page of a signed-in buyer. Until 7.0.0 the page had no heading.
 */
?>
<div class="eg-page-head">
    <h1 class="eg-title page-title"><?php echo esc_html($this->t('COM_EVENTGALLERY_ORDER_HEADLINE', $this->item->getDocumentNumber())) ?></h1>
</div>
<div class="eventgallery-checkout">
    <?php $this->lineitemcontainer = $this->item; $this->show('order/status'); ?>
    <?php $this->lineitemcontainer = $this->item; $this->show('order/summary'); ?>
</div>
