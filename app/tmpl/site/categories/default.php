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
 * The categories page: the mini cart, the head of the menu item, the category with its
 * subcategories in the layout of the menu item, the events of the category in the layout of
 * the events, and, when the category has neither events nor a subcategory with a cover, the
 * empty state (events/inc/empty) with the way up to the parent category.
 *
 * When subcategories stand above the events, the small eyebrow heading "Galleries" stands above
 * the events (the maintainer's answer 55), so the two sections read as two kinds of things; the
 * cards of the events are then one heading level below it (Helper\CardHeading, h3). Without
 * subcategories the events need no label. The option *Show the section headlines* (the key
 * show_category_subcategories_headline) switches both eyebrow headings, "Subcategories" of the
 * layouts of the categories and this one (the maintainer's answer 71); without them the cards of
 * the events are h2.
 *
 * The page shows its parts and prints one value, the heading "Galleries"
 * (concepts/output-contract.md); the mini cart is a control a platform may not have yet
 * ($this->offers('cart'); Joomla has it). The way up of the empty state - the parent category,
 * or the placement for a category on the top - is a property of the page (`emptyBackLink`,
 * `emptyBackTitle`, Library\Page\CategoriesPage), as are the category, its subcategories and its
 * events.
 *
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration $this
 */

$eventgallery_subCategoriesWithACover = array_filter($this->subCategories ?? [], function ($eventgallery_subCategory) {
    return $eventgallery_subCategory->event !== null;
});
?>


<?php IF ($this->offers('cart')) { $this->show('cart'); } ?>

<?php $this->show('menuitem/head'); ?>

<?php $this->show('categories/' . $this->config->getCategories()->getCategoriesLayout()); ?>

<?php IF (count($this->entries) > 0): ?>
    <?php $this->eventsBelowTitle = count($eventgallery_subCategoriesWithACover) > 0 && $this->config->getCategories()->doShowSubcategoryHeadline(); ?>
    <?php IF ($this->eventsBelowTitle): ?><h2 class="eg-eyebrow eg-events-title"><?php echo esc_html($this->t('COM_EVENTGALLERY_CATEGORY_GALLERIES')); ?></h2><?php ENDIF ?>
    <?php $this->show('events/' . $this->config->getEventsList()->getEventsLayout()); ?>
<?php ELSEIF (count($eventgallery_subCategoriesWithACover) === 0): ?>
    <?php
    // the way up - the parent category, or the placement for a category on the top - is a
    // property of the page (emptyBackLink, emptyBackTitle)
    $this->show('events/inc/empty');
    ?>
<?php ENDIF ?>

<?php $this->show('footer_disclaimer'); ?>
