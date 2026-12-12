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
 * An event page: the mini cart, the upload button, the back button, the body of the page in
 * the layout the caller names, and the disclaimer. The six event layouts (tmpl/event/*.php,
 * which the menu items choose) set $this->bodySnippet and render this; until 7.0.0 each of
 * them listed the same snippets, among them snippets/social.php, which printed nothing.
 * The mini cart and the upload button are controls a platform may not have: the page asks
 * before it shows them ($this->offers()), and such a platform carries neither snippet. The
 * back button prints the address the page hands it ($this->backLink).
 *
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration $this
 * @var string $this->bodySnippet the snippet of the body: event/imagelist, grid, tiles, square or ajaxpaging
 */

if ($this->offers('cart')) {
    $this->show('cart');
}

if ($this->offers('upload')) {
    $this->show('event/uploadbutton');
}

$this->show('event/backbutton');

$this->show($this->bodySnippet ?? 'event/imagelist');

$this->show('footer_disclaimer');
