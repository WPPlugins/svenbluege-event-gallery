<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Site\Library\Helper\ThumbnailOptions;

defined('ABSPATH') || exit;
/**
 * The tiles of the categories: the name and the description of the category and its
 * subcategories as small square tiles (the maintainer's answer 54, "Kleine Quadrate"): a nav
 * named by the small eyebrow heading "Subcategories" (the option *Show the section
 * headlines*, which switches "Galleries" above the events as well; without it the nav carries the name itself) and a grid of categories/tiles_item,
 * which leaves out a subcategory without an event the visitor may see. The tiles are clearly
 * smaller than the cards of the events below them - three in a row on a phone, six beside the
 * sidebar of a desktop (--eg-subcategory-min, categories.less) -, so a visitor sees two kinds of
 * things; the columns of the breakpoint editor (Breakpoint editor of the categories) are written
 * on the nav. Until 7.0.0 the subcategories were the same cover cards as the events.
 *
 * The description is printed as a block only when there is one: it is HTML of the editor, which
 * may hold paragraphs of its own. The heading of the category is categories/heading, which a
 * platform may leave to its theme. It reads `title` and `description` of the category and the
 * subcategories of the page (Library\Page\CategoriesPage).
 *
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration $this
 */


$this->showBreakpoints($this->config->getCategories()->getCategoriesBreakpointJSON(), ".eventgallery-subcategories");
// the description as a page shows it: the platform prepares it (the text filter port; on Joomla
// the content plugins run over it, content.prepare with the context of a category)
$eventgallery_description = trim($this->prepared((string) ($this->description ?? ''), 'com_eventgallery.category'));
$eventgallery_subCategories = array_filter($this->subCategories ?? [], function ($eventgallery_subCategory) {
    return $eventgallery_subCategory->event !== null;
});
$eventgallery_withHeadline = $this->config->getCategories()->doShowSubcategoryHeadline();

?>
<?php IF (isset($this->subCategories)): ?>
    <?php $this->show('categories/heading'); ?>

    <?php IF ($eventgallery_description !== ''): ?><div class="eventgallery-category-content"><?php echo wp_kses_post($eventgallery_description); ?></div><?php ENDIF ?>

    <?php IF (count($eventgallery_subCategories)>0): ?>
        <nav class="eventgallery-subcategories eg-subcategories eg-subcategories--tiles"<?php IF ($eventgallery_withHeadline): ?> aria-labelledby="eventgallery-subcategories-title"<?php ELSE: ?> aria-label="<?php echo esc_attr($this->t('COM_EVENTGALLERY_EVENTS_SUBCATEGORIES')); ?>"<?php ENDIF ?>>
            <?php IF ($eventgallery_withHeadline): ?><h2 class="eg-eyebrow eg-subcategories__title" id="eventgallery-subcategories-title"><?php echo esc_html($this->t('COM_EVENTGALLERY_EVENTS_SUBCATEGORIES')); ?></h2><?php ENDIF ?>
            <ul class="eg-subcategories__tiles">
                <?php $eventgallery_index = 0; foreach($eventgallery_subCategories as $eventgallery_subCategory): ?>
                    <?php $this->subCategory = $eventgallery_subCategory; $this->thumbnail = $this->thumbnailOptions($eventgallery_index++, ['sizes' => ThumbnailOptions::SIZES_SUBCATEGORIES, 'alt' => ''], false); $this->show('categories/tiles_item'); ?>
                <?php ENDFOREACH ?>
            </ul>
        </nav>
    <?php ENDIF; ?>
<?php ENDIF; ?>
