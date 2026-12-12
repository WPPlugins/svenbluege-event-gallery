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
 * The card "Shop pages": the pages of the shop which the site lacks, and the button which makes
 * them. Only WordPress fills the list (Admin\OverviewScreens); Joomla has menu items and shows
 * no card. The button posts the task of the overview with the token.
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 * @var string[] $this->shopPages the missing pages: cart, checkout, orders
 */

$eventgallery_titles = [
    'cart' => 'COM_EVENTGALLERY_OVERVIEW_SHOPPAGES_CART',
    'checkout' => 'COM_EVENTGALLERY_OVERVIEW_SHOPPAGES_CHECKOUT',
    'orders' => 'COM_EVENTGALLERY_OVERVIEW_SHOPPAGES_ORDERS',
];

?>
<div class="card h-100" id="eg-overview-shoppages">
    <h2 class="card-header">
        <span class="icon-cart" aria-hidden="true"></span>
        <?php echo esc_html($this->t('COM_EVENTGALLERY_OVERVIEW_SHOPPAGES')); ?>
    </h2>
    <div class="card-body">
        <p class="small text-muted"><?php echo esc_html($this->t('COM_EVENTGALLERY_OVERVIEW_SHOPPAGES_DESC')); ?></p>
        <ul>
            <?php foreach ($this->shopPages as $eventgallery_kind): ?>
                <li data-eg-shoppage="<?php echo esc_attr($eventgallery_kind); ?>"><?php echo esc_html($this->t($eventgallery_titles[$eventgallery_kind])); ?></li>
            <?php endforeach; ?>
        </ul>
        <form method="post" action="<?php echo esc_url($this->url('index.php')); ?>">
            <input type="hidden" name="option" value="com_eventgallery">
            <input type="hidden" name="task" value="eventgallery.createpages">
            <?php IF ($this->offers('formtoken')) { $this->show('form/token'); } ?>
            <button type="submit" class="btn btn-primary"><?php echo esc_html($this->t('COM_EVENTGALLERY_OVERVIEW_SHOPPAGES_CREATE')); ?></button>
        </form>
    </div>
</div>
