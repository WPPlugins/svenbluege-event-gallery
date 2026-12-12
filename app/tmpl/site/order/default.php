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
 * One order of the buyer: the way back to the list, the heading with the number of the order, the
 * status card and the summary. Until 7.0.0 the page had no heading of its own and the way back
 * stood above and below.
 */
?>
<div class="eventgallery-order">
    <div class="eventgallery-order__nav">
        <a class="eg-btn eg-btn--quiet back-to-list" href="<?php echo esc_url($this->url('index.php?option=com_eventgallery&view=orders')) ?>"><?php $this->showIcon('arrow-left', 'eg-icon--rtl-flip'); ?> <?php echo esc_html($this->t('COM_EVENTGALLERY_ORDER_BACK')) ?></a>
    </div>
    <div class="eg-page-head">
        <h1 class="eg-title page-title"><?php echo esc_html($this->t('COM_EVENTGALLERY_ORDER_HEADLINE', $this->item->getDocumentNumber())) ?></h1>
    </div>
    <div class="eventgallery-checkout">
        <?php $this->lineitemcontainer = $this->item; $this->show('order/status'); ?>
        <?php $this->lineitemcontainer = $this->item; $this->show('order/summary'); ?>
    </div>
</div>
