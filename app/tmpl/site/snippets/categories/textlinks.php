<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */


use Svenbluege\Component\Eventgallery\Site\Library\Common\View;

defined('ABSPATH') || exit;
/**
 * The text layout of the categories: the name and the description of the category and its
 * subcategories as chips (the maintainer's answer 53, "Chips mit Anzahl"): a nav named by the
 * small eyebrow heading "Subcategories" (the option *Show the section headlines*, which switches "Galleries" above the events as well; without it
 * the nav carries the name itself), a list of links side by side which wraps, each the name and,
 * with the option *Show Events per Category*, the number of its galleries in a muted badge - the
 * number for the eye, "12 galleries" for a screen reader (the `count` of a subcategory, which the
 * page counted recursive as the option says). Until 7.0.0 a list of underlined links below an
 * h2, "Name (12)".
 *
 * A subcategory without an event the visitor may see is left out, as the tiles leave it out
 * (until 7.0.0 the text layout linked it and the tiles hid it). The description is printed as a
 * block only when there is one: it is HTML of the editor, which may hold paragraphs of its own.
 * The heading of the category is categories/heading, which a platform may leave to its theme.
 *
 * What it reads of the page (Library\Page\CategoriesPage): `title` and `description` of the
 * category, and per subcategory `id`, `title`, `count` and `event`.
 *
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration|View $this
 */
$eventgallery_subCategories = array_filter($this->subCategories ?? [], function ($eventgallery_subCategory) {
    return $eventgallery_subCategory->event !== null;
});
// the description as a page shows it: the platform prepares it (the text filter port; on Joomla
// the content plugins run over it, content.prepare with the context of a category)
$eventgallery_description = trim($this->prepared((string) ($this->description ?? ''), 'com_eventgallery.category'));
$eventgallery_withHeadline = $this->config->getCategories()->doShowSubcategoryHeadline();
?>

<?php IF (isset($this->subCategories)): ?>
    <?php $this->show('categories/heading'); ?>

    <?php IF ($eventgallery_description !== ''): ?><div class="eventgallery-category-content"><?php echo wp_kses_post($eventgallery_description); ?></div><?php ENDIF ?>

    <?php IF (count($eventgallery_subCategories)>0): ?>
    <nav class="eg-subcategories eg-subcategories--chips"<?php IF ($eventgallery_withHeadline): ?> aria-labelledby="eventgallery-subcategories-title"<?php ELSE: ?> aria-label="<?php echo esc_attr($this->t('COM_EVENTGALLERY_EVENTS_SUBCATEGORIES')); ?>"<?php ENDIF ?>>
        <?php IF ($eventgallery_withHeadline): ?><h2 class="eg-eyebrow eg-subcategories__title" id="eventgallery-subcategories-title"><?php echo esc_html($this->t('COM_EVENTGALLERY_EVENTS_SUBCATEGORIES')); ?></h2><?php ENDIF ?>
        <ul class="eg-subcategories__chips eventgallery-subcategories-list">
            <?php foreach($eventgallery_subCategories as $eventgallery_subCategory): ?>
                <?php $eventgallery_count = $eventgallery_subCategory->count; ?>
                <li><a class="eg-chip eg-chip--link" href="<?php echo esc_url($this->url('index.php?option=com_eventgallery&view=categories&catid=' . $eventgallery_subCategory->id . '&Itemid=' . $this->currentItemid)); ?>"><span class="eg-chip__label"><?php echo esc_html($eventgallery_subCategory->title); ?></span><?php IF ($eventgallery_count !== null): ?> <span class="eg-badge eg-badge--neutral eg-chip__count"><span aria-hidden="true"><?php echo esc_html($eventgallery_count); ?></span><span class="eg-sr-only"><?php echo esc_html($this->plural('COM_EVENTGALLERY_CATEGORY_GALLERY_COUNT', $eventgallery_count)); ?></span></span><?php ENDIF ?></a></li>
            <?php ENDFOREACH ?>
        </ul>
    </nav>
    <?php ENDIF; ?>
<?php ENDIF; ?>
