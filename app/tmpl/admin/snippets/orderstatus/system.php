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
 * The line of a system status in the header of the card Basics of the form of an order status:
 * the System badge and why its type and internal name are fixed. See
 * documentation_internal/concepts/order-screens.md, "The form of an order status".
 *
 * The line has no white space around it: the page printed it as a string of the template, so the
 * page is the same bytes (OrderStatusScreensRenderingTest).
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\View\Orderstatus\HtmlView $this
 */
?>
<p class="eg-form-card__intro" data-eg-orderstatus-system><span class="badge bg-secondary"><span class="icon-lock" aria-hidden="true"></span> <?php echo esc_html($this->t('COM_EVENTGALLERY_ORDERSTATUSES_SYSTEM')); ?></span> <?php echo esc_html($this->t('COM_EVENTGALLERY_ORDERSTATUSES_SYSTEM_DESC')); ?></p><?php
