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
 * The events page: the mini cart, the head of the menu item, the events in the layout of the
 * menu item and, when the list has no event, the empty state (events/inc/empty).
 *
 * The page prints no value itself: it shows its parts (concepts/output-contract.md). The mini
 * cart is a control a platform may not have yet, so the page asks before it shows it
 * ($this->offers('cart'); Joomla has it).
 *
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration $this
 */

?>

<?php IF ($this->offers('cart')) { $this->show('cart'); } ?>

<?php $this->show('menuitem/head'); ?>

<?php IF (count($this->entries) > 0): ?>
    <?php $this->show('events/' . $this->config->getEventsList()->getEventsLayout()); ?>
<?php ELSE: ?>
    <?php $this->emptyBackLink = null; $this->show('events/inc/empty'); ?>
<?php ENDIF ?>

<?php $this->show('footer_disclaimer'); ?>
