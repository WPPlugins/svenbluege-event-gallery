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
 * The answer to a successful save of the quick status change: the messages of the save as data
 * (the script hands them to the backend host, which shows them where the platform shows its
 * messages) and the status cell of the order list (the snippet order/statuses).
 *
 * On the view context of the backend, on Joomla and in the WordPress plugin. The view hands over
 * the order as it is stored now ($item) and the messages ($messages: type => sentences).
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 */
?>
<div data-eg-order-quickedit-messages="<?php echo esc_attr(json_encode((object)$this->messages)); ?>"></div>
<div data-eg-order-quickedit-status>
    <?php $this->show('order/statuses', ['order' => $this->item]); ?>
</div>
