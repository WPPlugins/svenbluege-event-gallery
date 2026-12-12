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
 * The tracking page: the heading of the page, then two eg-cards side by side when there is room
 * (track-order.less), the form which asks for the order number and the email, and the sign-in
 * for a registered buyer. Until 7.0.0 the page had no heading of its own. The two cards are the
 * snippets trackorder/trackingform and trackorder/signinform - or, where the platform signs in
 * on a page of its own and has no login form to print (the control `loginform`), the card with
 * the links to it, trackorder/signinlinks.
 *
 * @var \Svenbluege\Component\Eventgallery\Site\View\Trackorder\HtmlView $this
 */
?>
<div class="eg-page-head">
    <h1 class="eg-title page-title"><?php echo esc_html($this->t('COM_EVENTGALLERY_TRACKORDER_PATH')) ?></h1>
</div>

<div class="eventgallery-track-my-order">
    <div class="eg-trackorder__form">
      <?php $this->show('trackorder/trackingform'); ?>
    </div>

    <div class="eg-trackorder__signin">
        <?php IF ($this->offers('loginform')) { $this->show('trackorder/signinform'); } ELSE { $this->show('trackorder/signinlinks'); } ?>
    </div>
</div>
