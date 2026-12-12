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
 * One subcategory of the tiles of the categories (the maintainer's answer 54, "Kleine Quadrate"):
 * one link with the cover of the event which stands for the category, cropped to a square as in
 * 6.x (an eg-tile, so a file which does not load shows the error state of a tile), and below it
 * the name and, with the option *Show Events per Category*, "12 galleries" - below the picture,
 * not on it like the data of an event, and centred as in 6.x (answer 28). The image is decorative
 * (alt="", set by categories/tiles): the words below it name the link. Under the pointer and the
 * keyboard focus the picture grows a little; no gradient lies on it. A subcategory without an
 * event the visitor may see prints nothing. It reads `id`, `title`, `count` and `event` of the
 * subcategory (Library\Page\CategoriesPage).
 *
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration $this
 */
$eventgallery_event = $this->subCategory->event;
if ($eventgallery_event == null) {
    return;
}
$eventgallery_link = $this->url('index.php?option=com_eventgallery&view=categories&catid=' . $this->subCategory->id . '&Itemid=' . $this->currentItemid);
$eventgallery_count = $this->subCategory->count;
?>
<li class="eg-subcategory">
    <a class="eg-subcategory__link" href="<?php echo esc_url($eventgallery_link); ?>">
        <span class="eg-tile eg-subcategory__cover"><span class="eg-tile__media"><?php $this->coverEvent = $eventgallery_event; $this->coverFile = $eventgallery_event->getFiles(0, 1, 1)[0] ?? null; $this->show('event/inc/event_cover'); ?></span></span>
        <span class="eg-subcategory__name"><?php echo esc_html($this->subCategory->title); ?></span>
        <?php IF ($eventgallery_count !== null): ?><span class="eg-subcategory__count"><?php echo esc_html($this->plural('COM_EVENTGALLERY_CATEGORY_GALLERY_COUNT', $eventgallery_count)); ?></span><?php ENDIF ?>
    </a>
</li>
