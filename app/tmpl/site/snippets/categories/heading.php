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
 * The heading of a category on the page of the categories: its title as the heading of the
 * first level, above its text and its subcategories; the root has none. Both layouts of the
 * categories show it (categories/textlinks, categories/tiles). A platform whose theme prints the
 * title of the page as its heading leaves this snippet out, so that the page has one H1: the
 * WordPress plugin hands the title of the category to the theme instead
 * (Frontend\PageView::THE_THEMES).
 *
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration $this
 * @var string $this->title the title of the category, '' for the root
 */
?>
<?php IF (($this->title ?? '') !== ''): ?><h1 class="eventgallery-category-headline"><?php echo esc_html($this->title); ?></h1><?php ENDIF ?>
