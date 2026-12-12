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
 * The line items of an order: the list of checkout/lineitems with the thumbnails of the order
 * mails, which a mail program and a buyer without a session can load. The name of this snippet
 * stays for overrides.
 *
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration $this
 */
$this->lineitemThumb = 'order';

$this->show('checkout/lineitems');

$this->lineitemThumb = 'cart';
