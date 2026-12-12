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
 * The page of a logged-in user outside the user groups of the event: the mini cart, the
 * page of the one snippet event/inc/noaccess (a heading, the sentence, the way back and the
 * way to another account) and the footer. The view answers 403 and prints nothing of the
 * event around it. The mini cart is a control a platform may not have ($this->offers()).
 */
?>

<?php IF ($this->offers('cart')) { $this->show('cart'); } ?>

<?php $this->show('event/inc/noaccess'); ?>

<?php $this->show('footer_disclaimer'); ?>
