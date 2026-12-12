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
 * The corner controls of a thumbnail: the cart (the cart button and the cart connector), the
 * download button and the share button, each a snippet which asks the access policy whether
 * the visitor may use it. A control the platform does not have yet is not shown at all
 * ($this->offers(), View\ViewContextInterface): the WordPress plugin gets its cart, its
 * downloads and its share dialog slice by slice, and carries the snippet of a control when it
 * has what stands behind it. On Joomla every control is offered.
 *
 * @var \Svenbluege\Component\Eventgallery\Site\Library\View\ViewContextInterface $this
 */
if ($this->offers('cart')) {
    $this->show('event/inc/icon_add2cart');
}
if ($this->offers('download')) {
    $this->show('event/inc/icon_download');
}
if ($this->offers('sharing')) {
    $this->show('event/inc/icon_socialsharing');
}
