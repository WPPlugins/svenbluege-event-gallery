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

<div class="eventgallery-emptycart">
    <h2><?php echo esc_html($this->t('COM_EVENTGALLERY_CART')) ?></h2>
    <?php echo esc_html($this->t('COM_EVENTGALLERY_CART_DISABLED')) ?>
</div>

<?php $this->show('footer_disclaimer'); ?>
