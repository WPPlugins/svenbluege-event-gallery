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
 * A buyer without an order: an eg-empty.
 */
?>

<div class="eg-empty eventgallery-orders-empty">
    <?php $this->showIcon('list', 'eg-icon--xl eg-empty__icon'); ?>
    <p class="eg-empty__text"><?php echo esc_html($this->t('COM_EVENTGALLERY_ORDERS_EMPTY')); ?></p>
</div>
